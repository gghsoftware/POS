<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LoyaltyTransactionController extends Controller
{
    private const REASONS = ['earn_purchase','redeem','adjustment'];

    /** GET /crm/loyalty/transactions (list with filters) */
    public function index(Request $request)
    {
        $q        = trim((string)$request->query('q', ''));
        $reason   = $request->query('reason');
        $userId   = $request->query('user_id');
        $orderId  = $request->query('order_id');
        $perPage  = max(1, min(100, (int)$request->query('per_page', 20)));

        $rows = LoyaltyTransaction::query()
            ->with([
                'account:id,user_id,points',
                'account.user:user_id,full_name,email,phone',
            ])
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.str_replace(['%','_'], ['\%','\_'], $q).'%';
                $w->whereHas('account.user', function ($x) use ($like) {
                    $x->where('full_name', 'like', $like)
                      ->orWhere('email', 'like', $like)
                      ->orWhere('phone', 'like', $like);
                });
            })
            ->when($userId, fn($w) => $w->whereHas('account', fn($a) => $a->where('user_id', $userId)))
            ->when($orderId, fn($w) => $w->where('order_id', $orderId))
            ->when($reason && in_array($reason, self::REASONS, true), fn($w) => $w->where('reason', $reason))
            ->latest('occurred_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('crm.loyalty.transactions', compact('rows'));
    }

    /** POST /crm/loyalty/{loyalty}/transactions (create) */
    public function store(Request $request, LoyaltyAccount $loyalty)
    {
        $data = $request->validate([
            'delta'      => ['required','integer'], // positive for earn, negative for redeem; you can keep it positive + reason to derive sign if preferred
            'reason'     => ['required', Rule::in(self::REASONS)],
            'order_id'   => ['nullable','integer','min:1'],
            'occurred_at'=> ['nullable','date'],
            'note'       => ['nullable','string','max:500'], // optional if you add a notes column later
        ]);

        $tx = DB::transaction(function () use ($loyalty, $data) {
            // Lock the account row for safe concurrent updates
            $account = LoyaltyAccount::where('loyalty_id', $loyalty->loyalty_id)->lockForUpdate()->firstOrFail();

            $newPoints = (int)$account->points + (int)$data['delta'];

            // business rule: prevent negative balances on redeem
            if ($newPoints < 0) {
                abort(422, 'Insufficient points for redemption.');
            }

            // Create transaction
            $tx = new LoyaltyTransaction();
            $tx->loyalty_id = $account->loyalty_id;
            $tx->order_id   = $data['order_id']   ?? null;
            $tx->delta      = (int)$data['delta'];
            $tx->reason     = $data['reason'];
            $tx->occurred_at= $data['occurred_at'] ?? now();
            $tx->save();

            // Update account points
            $account->points = $newPoints;
            $account->save();

            return $tx;
        });

        return redirect()
            ->route('crm.loyalty.show', $loyalty)
            ->with('success', 'Loyalty transaction added.');
    }

    /** (Optional) DELETE /crm/loyalty/transactions/{tx} — revert a transaction */
    public function destroy(LoyaltyTransaction $tx)
    {
        DB::transaction(function () use ($tx) {
            $account = LoyaltyAccount::where('loyalty_id', $tx->loyalty_id)->lockForUpdate()->firstOrFail();
            $reverted = (int)$account->points - (int)$tx->delta; // subtract delta to undo
            if ($reverted < 0) {
                abort(422, 'Cannot delete: would make points negative.');
            }
            $account->points = $reverted;
            $account->save();
            $tx->delete();
        });

        return back()->with('success', 'Transaction deleted and balance updated.');
    }
}
