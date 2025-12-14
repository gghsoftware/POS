<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LoyaltyPointsController extends Controller
{
    /** GET /crm/loyalty — My Points dashboard + activity */
    public function index(Request $request)
    {
        $userId = Auth::id();
        abort_unless($userId, 403);

        // Ensure account exists
        $account = LoyaltyAccount::firstOrCreate(['user_id' => $userId]);

        $loyaltyId = $account->loyalty_id;

        // --- Metrics (computed from transactions) ---
        $available = (float) LoyaltyTransaction::where('loyalty_id', $loyaltyId)->sum('delta');
        $lifetime  = (float) LoyaltyTransaction::where('loyalty_id', $loyaltyId)->where('delta', '>', 0)->sum('delta');

        // Mirror to cached columns if present
        if (Schema::hasColumn($account->getTable(), 'available_points')) {
            $account->available_points = $available;
        }
        if (Schema::hasColumn($account->getTable(), 'lifetime_points')) {
            $account->lifetime_points = $lifetime;
        }

        // Optional fields (safe defaults)
        foreach ([
            'points_expiring_30d' => 0,
            'next_expiry_at'      => null,
            'tier_name'           => 'Member',
            'next_tier_points'    => 0,
        ] as $col => $def) {
            if (!isset($account->{$col})) $account->{$col} = $def;
        }

        // --- Filters ---
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $type    = $request->query('type');   // earn|redeem|expire|adjust
        $q       = trim((string) $request->query('q', ''));
        $from    = $request->query('from');   // YYYY-MM-DD
        $to      = $request->query('to');     // YYYY-MM-DD

        $logs = LoyaltyTransaction::query()
            ->where('loyalty_id', $loyaltyId)
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.str_replace(['%','_'], ['\%','\_'], $q).'%';
                $w->where(function ($x) use ($like, $q) {
                    $x->where('reason', 'like', $like);
                    if (is_numeric($q)) {
                        $x->orWhere('order_id', (int) $q);
                    }
                });
            })
            ->when($type === 'earn',   fn($w) => $w->where('delta', '>', 0))
            ->when($type === 'redeem', fn($w) => $w->where('delta', '<', 0))
            ->when($type === 'expire', fn($w) => $w->where('reason', 'like', '%expire%'))
            ->when($type === 'adjust', fn($w) => $w->where('reason', 'like', '%adjust%'))
            ->when($from, fn($w) => $w->whereDate('occurred_at', '>=', $from))
            ->when($to,   fn($w) => $w->whereDate('occurred_at', '<=', $to))
            ->orderByDesc('occurred_at')
            ->orderByDesc('lt_id')
            ->paginate($perPage)
            ->appends($request->query());

        // Label each row with a computed "type" and (optionally) "balance_after"
        $logs->getCollection()->transform(function (LoyaltyTransaction $t) {
            $t->type = $this->inferType($t->delta, (string) $t->reason);
            return $t;
        });

        $totalTx = (int) LoyaltyTransaction::where('loyalty_id', $loyaltyId)->count();
        if ($totalTx > 0 && $totalTx <= 500) {
            // Compute running balances for nice UX if dataset is small
            $balances = $this->computeRunningBalances($loyaltyId);
            $logs->getCollection()->transform(function (LoyaltyTransaction $t) use ($balances) {
                $t->balance_after = $balances[$t->lt_id] ?? null;
                return $t;
            });
        }

        // Fallback if account table lacks cached columns
        $account->available_points ??= $available;
        $account->lifetime_points  ??= $lifetime;

        return view('customer.points', [
            'account' => $account,
            'logs'    => $logs,
        ]);
    }

    /** POST /crm/loyalty/earn — add positive points */
    public function earn(Request $request)
    {
        $data = $request->validate([
            'points'      => ['required', 'numeric', 'min:1'],
            'order_id'    => ['nullable', 'integer'],
            'reason'      => ['nullable', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        return $this->applyDelta(
            delta: +abs($data['points']),
            reason: $data['reason'] ?? 'earn',
            orderId: $data['order_id'] ?? null,
            occurredAt: $data['occurred_at'] ?? null
        );
    }

    /** POST /crm/loyalty/redeem — subtract points (with balance check) */
    public function redeem(Request $request)
    {
        $data = $request->validate([
            'points'      => ['required', 'numeric', 'min:1'],
            'order_id'    => ['nullable', 'integer'],
            'reason'      => ['nullable', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        return $this->applyDelta(
            delta: -abs($data['points']),
            reason: $data['reason'] ?? 'redeem',
            orderId: $data['order_id'] ?? null,
            occurredAt: $data['occurred_at'] ?? null,
            allowNegativeAfter: false
        );
    }

    /** POST /crm/loyalty/adjust — admin/manual correction (± points) */
    public function adjust(Request $request)
    {
        $data = $request->validate([
            'points'      => ['required', 'numeric', 'not_in:0'],
            'order_id'    => ['nullable', 'integer'],
            'reason'      => ['nullable', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        return $this->applyDelta(
            delta: (float) $data['points'],
            reason: $data['reason'] ?? 'adjust',
            orderId: $data['order_id'] ?? null,
            occurredAt: $data['occurred_at'] ?? null,
            allowNegativeAfter: true   // allow negatives if you want adjustments to bypass balance check
        );
    }

    // ---------------------
    // Internal helpers
    // ---------------------

    protected function applyDelta(float $delta, string $reason, ?int $orderId, ?string $occurredAt, bool $allowNegativeAfter = false)
    {
        $userId = Auth::id();
        abort_unless($userId, 403);

        $tz = 'Asia/Manila';
        $occurredAt = $occurredAt ? Carbon::parse($occurredAt, $tz) : Carbon::now($tz);

        DB::transaction(function () use ($userId, $delta, $reason, $orderId, $occurredAt, $allowNegativeAfter) {
            // Lock account row to prevent race conditions
            $account = LoyaltyAccount::where('user_id', $userId)->lockForUpdate()->first();
            if (!$account) {
                $account = LoyaltyAccount::create(['user_id' => $userId]);
                $account = LoyaltyAccount::where('user_id', $userId)->lockForUpdate()->first();
            }

            $loyaltyId = $account->loyalty_id;

            // Current available: prefer cached column if exists
            $available = Schema::hasColumn($account->getTable(), 'available_points')
                ? (float) $account->available_points
                : (float) LoyaltyTransaction::where('loyalty_id', $loyaltyId)->sum('delta');

            if ($delta < 0 && !$allowNegativeAfter && ($available + $delta) < 0) {
                abort(422, 'Insufficient points to redeem.');
            }

            LoyaltyTransaction::create([
                'loyalty_id'  => $loyaltyId,
                'order_id'    => $orderId,
                'delta'       => $delta,
                'reason'      => $reason,
                'occurred_at' => $occurredAt->toDateTimeString(),
            ]);

            // Update cached columns if present
            $newAvailable = $available + $delta;

            if (Schema::hasColumn($account->getTable(), 'available_points')) {
                $account->available_points = $newAvailable;
            }
            if (Schema::hasColumn($account->getTable(), 'lifetime_points') && $delta > 0) {
                $account->lifetime_points = (float) $account->lifetime_points + $delta;
            }

            $account->save();
        });

        return back()->with('success', 'Points updated successfully.');
    }

    protected function inferType(float $delta, string $reason): string
    {
        $r = strtolower($reason);
        if ($delta > 0)  return 'earn';
        if ($delta < 0)  return str_contains($r, 'expire') ? 'expire' : 'redeem';
        return str_contains($r, 'adjust') ? 'adjust' : 'entry';
    }

    /**
     * Compute running balances per transaction (lt_id => balance_after)
     * Only used if total rows are small (<= 500) to avoid heavy queries.
     */
    protected function computeRunningBalances(int $loyaltyId): array
    {
        $rows = LoyaltyTransaction::where('loyalty_id', $loyaltyId)
            ->orderBy('occurred_at')
            ->orderBy('lt_id')
            ->get(['lt_id', 'delta']);

        $bal = 0.0;
        $map = [];
        foreach ($rows as $row) {
            $bal += (float) $row->delta;
            $map[$row->lt_id] = $bal;
        }
        return $map;
    }
}
