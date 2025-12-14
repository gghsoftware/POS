<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;

class CustomerController extends Controller
{
    private const ROLE_CUSTOMER = 1; // roles.role_id = 1

    /** GET /crm/customers */
    public function index(Request $request)
    {
        $q       = trim((string)$request->query('q', ''));
        $active  = $request->boolean('active', true);
        $perPage = max(1, min(100, (int)$request->query('per_page', 20)));

        $rows = User::query()
            ->where('role_id', self::ROLE_CUSTOMER)
            ->when($active, fn($w) => $w->where('is_active', true))
            ->when(!$active, fn($w) => $w->where('is_active', false))
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.str_replace(['%','_'], ['\%','\_'], $q).'%';
                $w->where(function ($x) use ($like) {
                    $x->where('full_name', 'like', $like)
                      ->orWhere('email', 'like', $like)
                      ->orWhere('phone', 'like', $like);
                });
            })
            ->withCount([
                // requires User::orders() relation (customer_id → users.user_id)
                'orders as orders_total' => fn($q) => $q->whereIn('status', ['pending','confirmed','shipped','delivered']),
                'orders as orders_delivered' => fn($q) => $q->where('status','delivered'),
            ])
            ->orderBy('full_name')
            ->paginate($perPage)
            ->withQueryString();

        return view('crm.customers.index', [
            'rows'    => $rows,
            'filters' => $request->all(),
        ]);
    }

    /** GET /crm/customers/create */
    public function create()
    {
        return view('crm.customers.create');
    }

    /** POST /crm/customers */
    public function store(Request $request)
    {
        $hasPassword = Schema::hasColumn('users', 'password');

        $rules = [
            'full_name' => ['required','string','max:160'],
            'email'     => ['nullable','email','max:160','unique:users,email'],
            'phone'     => ['nullable','string','max:32'],
            'is_active' => ['sometimes','boolean'],
        ];
        if ($hasPassword) {
            $rules['password'] = ['nullable','string','min:6'];
        }

        $data = $request->validate($rules);

        // never mass-assign a column that doesn't exist
        if (!$hasPassword) {
            unset($data['password']);
        }

        $u = new User();
        $u->fill($data);
        $u->role_id = self::ROLE_CUSTOMER;

        if (!array_key_exists('is_active', $data)) {
            $u->is_active = true;
        }

        if ($hasPassword && !empty($data['password'])) {
            $u->password = bcrypt($data['password']);
        }

        $u->save();

        // Create loyalty account if your model/table exists
        if (class_exists(\App\Models\LoyaltyAccount::class)) {
            \App\Models\LoyaltyAccount::firstOrCreate(['user_id' => $u->user_id], ['points' => 0]);
        }

        return redirect()
            ->route('crm.customers.show', $u)
            ->with('success', 'Customer created.');
    }

    /** GET /crm/customers/{user} */
    public function show(User $user)
    {
        abort_unless($user->role_id == self::ROLE_CUSTOMER, 404);

        $user->load([
            'orders' => fn($q) => $q->latest('order_date')->limit(10),
            'loyaltyAccount' => fn($q) => $q, // if model/table exists
        ]);

        // aggregates
        $orderAgg = [
            'count'      => $user->orders()->count(),
            'delivered'  => $user->orders()->where('status','delivered')->count(),
            'last_order' => optional($user->orders()->latest('order_date')->first())->order_date,
            'spent'      => (float)$user->orders()->sum('total_grand'),
        ];

        return view('crm.customers.show', compact('user','orderAgg'));
    }

    /** GET /crm/customers/{user}/edit */
    public function edit(User $user)
    {
        abort_unless($user->role_id == self::ROLE_CUSTOMER, 404);
        return view('crm.customers.edit', compact('user'));
    }

    /** PATCH /crm/customers/{user} */
    public function update(Request $request, User $user)
    {
        abort_unless($user->role_id == self::ROLE_CUSTOMER, 404);

        $hasPassword = Schema::hasColumn('users', 'password');

        $rules = [
            'full_name' => ['required','string','max:160'],
            'email'     => ['nullable','email','max:160', Rule::unique('users','email')->ignore($user->user_id, 'user_id')],
            'phone'     => ['nullable','string','max:32'],
            'is_active' => ['sometimes','boolean'],
        ];
        if ($hasPassword) {
            $rules['password'] = ['nullable','string','min:6'];
        }

        $data = $request->validate($rules);

        if (!$hasPassword) {
            unset($data['password']);
        }

        $user->fill($data);

        if ($hasPassword && !empty($data['password'])) {
            $user->password = bcrypt($data['password']);
        }

        // if is_active omitted, keep current value
        if (!array_key_exists('is_active', $data)) {
            $user->is_active = $user->is_active;
        }

        $user->save();

        return redirect()
            ->route('crm.customers.show', $user)
            ->with('success', 'Customer updated.');
    }

    /** POST /crm/customers/{user}/toggle */
    public function toggleActive(User $user)
    {
        abort_unless($user->role_id == self::ROLE_CUSTOMER, 404);

        $user->is_active = ! $user->is_active;
        $user->save();

        return back()->with('success', 'Customer '.($user->is_active ? 'activated' : 'deactivated').'.');
    }
}
