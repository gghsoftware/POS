<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyAccount;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    /** GET /crm/loyalty (list accounts) */
    public function index(Request $request)
    {
        $q       = trim((string)$request->query('q', ''));
        $perPage = max(1, min(100, (int)$request->query('per_page', 20)));

        $rows = LoyaltyAccount::query()
            ->with(['user' => fn($q) => $q->select('user_id','full_name','email','phone','is_active')])
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.str_replace(['%','_'], ['\%','\_'], $q).'%';
                $w->whereHas('user', function ($x) use ($like) {
                    $x->where('full_name', 'like', $like)
                      ->orWhere('email', 'like', $like)
                      ->orWhere('phone', 'like', $like);
                });
            })
            ->orderByDesc('points')
            ->paginate($perPage)
            ->withQueryString();

        return view('crm.loyalty.index', compact('rows'));
    }

    /** GET /crm/loyalty/{loyalty} (view one account) */
    public function show(LoyaltyAccount $loyalty)
    {
        $loyalty->load([
            'user:user_id,full_name,email,phone,is_active',
            'transactions' => fn($q) => $q->latest('occurred_at')->limit(50),
        ]);

        return view('crm.loyalty.show', compact('loyalty'));
    }
}
