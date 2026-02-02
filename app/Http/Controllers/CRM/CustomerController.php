<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;

class CustomerController extends Controller
{
    /**
     * GET /crm/customers
     * Route name: crm.customers.index
     */
    public function index(Request $request)
    {
        $q       = trim((string) $request->query('q', ''));
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        $usersTable = (new User)->getTable();

        // Best-effort column detection (so it won't crash if a column is missing)
        $hasFullName = Schema::hasColumn($usersTable, 'full_name');
        $hasName     = Schema::hasColumn($usersTable, 'name');
        $nameCol     = $hasFullName ? 'full_name' : ($hasName ? 'name' : null);

        $query = User::query();

        // If you have "portal" column, we keep CRM list focused on customer-like accounts
        if (Schema::hasColumn($usersTable, 'portal')) {
            // Common setups: portal = customer/user, portal != admin
            $query->where(function ($w) use ($usersTable) {
                $w->where($usersTable . '.portal', '!=', 'admin')
                  ->orWhereNull($usersTable . '.portal');
            });
        }

        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';

            $query->where(function ($w) use ($like, $nameCol, $usersTable) {
                if ($nameCol) {
                    $w->orWhere($usersTable . '.' . $nameCol, 'like', $like);
                }
                if (Schema::hasColumn($usersTable, 'email')) {
                    $w->orWhere($usersTable . '.email', 'like', $like);
                }
                if (Schema::hasColumn($usersTable, 'phone')) {
                    $w->orWhere($usersTable . '.phone', 'like', $like);
                }
            });
        }

        // Sort: newest first (or by name if you prefer)
        $query->orderByDesc($usersTable . '.created_at');

        $rows = $query->paginate($perPage)->withQueryString();

        return view('crm.customers.index', compact('rows', 'q'));
    }

    /**
     * GET /crm/customers/create
     * Route name: crm.customers.create
     */
    public function create()
    {
        return view('crm.customers.create');
    }

    /**
     * POST /crm/customers
     * Route name: crm.customers.store
     */
    public function store(Request $request)
    {
        $usersTable = (new User)->getTable();

        $nameField = Schema::hasColumn($usersTable, 'full_name') ? 'full_name' : 'name';

        $rules = [
            $nameField => ['required', 'string', 'max:255'],
        ];

        if (Schema::hasColumn($usersTable, 'email')) {
            $rules['email'] = ['required', 'string', 'email', 'max:255', Rule::unique($usersTable, 'email')];
        }

        if (Schema::hasColumn($usersTable, 'phone')) {
            $rules['phone'] = ['nullable', 'string', 'max:50'];
        }

        // Password is optional: if you want it required, change to ['required', ...]
        $rules['password'] = ['nullable', 'string', 'min:8', 'confirmed'];

        if (Schema::hasColumn($usersTable, 'is_active')) {
            $rules['is_active'] = ['nullable', 'boolean'];
        }

        $data = $request->validate($rules);

        $payload = [];

        $payload[$nameField] = $data[$nameField];

        if (isset($data['email'])) {
            $payload['email'] = strtolower(trim($data['email']));
        }

        if (array_key_exists('phone', $data)) {
            $payload['phone'] = $data['phone'];
        }

        if (Schema::hasColumn($usersTable, 'portal')) {
            $payload['portal'] = 'customer';
        }

        if (Schema::hasColumn($usersTable, 'is_active')) {
            $payload['is_active'] = (bool)($data['is_active'] ?? true);
        }

        // Password handling
        $plainPassword = $data['password'] ?? null;
        if (!$plainPassword) {
            $plainPassword = Str::random(12);
        }

        if (Schema::hasColumn($usersTable, 'password')) {
            $payload['password'] = Hash::make($plainPassword);
        } elseif (Schema::hasColumn($usersTable, 'passwordHash')) {
            $payload['passwordHash'] = Hash::make($plainPassword);
        }

        if (Schema::hasColumn($usersTable, 'mustChangePassword')) {
            $payload['mustChangePassword'] = true;
        }

        $customer = User::create($payload);

        return redirect()
            ->route('crm.customer.index')
            ->with('success', 'Customer created successfully.');
    }

    /**
     * GET /crm/customers/{customer}
     * Route name: crm.customers.show
     */
    public function show(User $customer)
    {
        // Load loyaltyAccount if relationship exists (optional)
        if (method_exists($customer, 'loyaltyAccount')) {
            $customer->load('loyaltyAccount');
        }
    
        $orderAgg = [
            'count'      => 0,
            'delivered'  => 0,
            'spent'      => 0,
            'last_order' => null,
        ];
    
        $orders = collect();
    
        // If you don't have an orders table yet, avoid crashing
        if (!Schema::hasTable('orders')) {
            return view('crm.customers.show', compact('customer', 'orderAgg', 'orders'));
        }
    
        $cols = Schema::getColumnListing('orders');
    
        // Detect likely columns
        $fkCol = collect(['user_id', 'customer_id', 'customer_user_id', 'userId', 'customerId'])
            ->first(fn($c) => in_array($c, $cols, true));
    
        $dateCol = collect(['order_date', 'ordered_at', 'created_at', 'date'])
            ->first(fn($c) => in_array($c, $cols, true));
    
        $totalCol = collect(['total_grand', 'grand_total', 'total_amount', 'total'])
            ->first(fn($c) => in_array($c, $cols, true));
    
        $statusCol = collect(['status', 'order_status'])
            ->first(fn($c) => in_array($c, $cols, true));
    
        if (!$fkCol) {
            // Can't link orders to customer without a foreign key column
            return view('crm.customers.show', compact('customer', 'orderAgg', 'orders'));
        }
    
        $customerKey = $customer->getKey();
    
        $base = DB::table('orders')->where($fkCol, $customerKey);
    
        // Aggregates
        $orderAgg['count'] = (clone $base)->count();
    
        if ($statusCol) {
            $orderAgg['delivered'] = (clone $base)
                ->whereIn($statusCol, ['delivered', 'completed'])
                ->count();
        }
    
        if ($totalCol) {
            $spentQ = (clone $base);
            if ($statusCol) {
                $spentQ->whereNotIn($statusCol, ['cancelled', 'canceled', 'void']);
            }
            $orderAgg['spent'] = (float) $spentQ->sum($totalCol);
        }
    
        if ($dateCol) {
            $maxDate = (clone $base)->max($dateCol); // string or null
            $orderAgg['last_order'] = $maxDate ? Carbon::parse($maxDate) : null;
        }
    
        // Recent orders
        $orders = (clone $base)
            ->when($dateCol, fn($q) => $q->orderByDesc($dateCol), fn($q) => $q->orderByDesc('created_at'))
            ->limit(10)
            ->get()
            ->map(function ($row) use ($dateCol) {
                if ($dateCol && !empty($row->{$dateCol})) {
                    $row->{$dateCol} = Carbon::parse($row->{$dateCol});
                }
                return $row;
            });
    
        return view('crm.customers.show', compact('customer', 'orderAgg', 'orders'));
    }

    /**
     * GET /crm/customers/{customer}/edit
     * Route name: crm.customers.edit
     */
    public function edit(User $customer)
    {
        return view('crm.customers.edit', compact('customer'));
    }

    /**
     * PUT/PATCH /crm/customers/{customer}
     * Route name: crm.customers.update
     */
    public function update(Request $request, User $customer)
    {
        $usersTable = $customer->getTable();

        $nameField = Schema::hasColumn($usersTable, 'full_name') ? 'full_name' : 'name';

        $rules = [
            $nameField => ['required', 'string', 'max:255'],
        ];

        if (Schema::hasColumn($usersTable, 'email')) {
            $rules['email'] = [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique($usersTable, 'email')->ignore($customer->getKey(), $customer->getKeyName()),
            ];
        }

        if (Schema::hasColumn($usersTable, 'phone')) {
            $rules['phone'] = ['nullable', 'string', 'max:50'];
        }

        // Optional password update
        $rules['password'] = ['nullable', 'string', 'min:8', 'confirmed'];

        if (Schema::hasColumn($usersTable, 'is_active')) {
            $rules['is_active'] = ['nullable', 'boolean'];
        }

        $data = $request->validate($rules);

        $payload = [];
        $payload[$nameField] = $data[$nameField];

        if (isset($data['email'])) {
            $payload['email'] = strtolower(trim($data['email']));
        }

        if (array_key_exists('phone', $data)) {
            $payload['phone'] = $data['phone'];
        }

        if (Schema::hasColumn($usersTable, 'is_active')) {
            $payload['is_active'] = (bool)($data['is_active'] ?? $customer->is_active ?? true);
        }

        if (!empty($data['password'])) {
            if (Schema::hasColumn($usersTable, 'password')) {
                $payload['password'] = Hash::make($data['password']);
            } elseif (Schema::hasColumn($usersTable, 'passwordHash')) {
                $payload['passwordHash'] = Hash::make($data['password']);
            }

            if (Schema::hasColumn($usersTable, 'mustChangePassword')) {
                $payload['mustChangePassword'] = false;
            }
        }

        $customer->update($payload);

        return redirect()
            ->route('crm.customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    /**
     * DELETE /crm/customers/{customer}
     * Route name: crm.customers.destroy
     */
    public function destroy(User $customer)
    {
        $customer->delete();

        return redirect()
            ->route('crm.customers.index')
            ->with('success', 'Customer deleted successfully.');
    }

    /**
     * POST /crm/customers/{customer}/toggle
     * Route name: crm.customers.toggle
     */
    public function toggleActive(User $customer)
    {
        $usersTable = $customer->getTable();

        if (!Schema::hasColumn($usersTable, 'is_active')) {
            return back()->with('error', 'This system has no is_active column.');
        }

        $customer->is_active = ! (bool) $customer->is_active;
        $customer->save();

        return back()->with('success', 'Customer status updated.');
    }
}
