<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $stores = Store::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('code', 'like', "%{$q}%")
                      ->orWhere('name', 'like', "%{$q}%")
                      ->orWhere('address', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('stores.index', [
            'stores'    => $stores,
            'q'         => $q,
            'pageTitle' => 'Stores',
        ]);
    }

    // GET /stores/create
    public function create()
    {
        return view('stores.create')->with('pageTitle', 'Create Store');
    }

    // POST /stores
    public function store(Request $request)
    {
        $data = $request->validate([
            'code'    => ['required','string','max:32', Rule::unique('stores', 'code')],
            'name'    => ['required','string','max:255'],
            'address' => ['nullable','string','max:1000'],
        ]);

        Store::create($data);

        return redirect()
            ->route('products.index') // change to a stores.index if/when you add one
            ->with('success', 'Store created.');
    }

     public function destroy(Store $store)
    {
        try {
            $store->delete();

            return redirect()
                ->route('stores.index')
                ->with('success', 'Store deleted.');
        } catch (\Throwable $e) {
            // Likely foreign key constraint (orders, inventory, etc.)
            return redirect()
                ->route('stores.index')
                ->with('error', 'Cannot delete store because it is in use.');
        }
    }
}
