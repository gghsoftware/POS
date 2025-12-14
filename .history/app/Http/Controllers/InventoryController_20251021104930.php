<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    // Show the create form
    public function create()
    {
        // Detect product PK
        $productPk = Schema::hasColumn('products', 'product_id')
            ? 'product_id' : (Schema::hasColumn('products','id') ? 'id' : null);

        // Detect store PK (table name assumed "stores")
        $storePk = Schema::hasColumn('stores', 'store_id')
            ? 'store_id' : (Schema::hasColumn('stores','id') ? 'id' : null);

        // Fetch products with additional data
        $products = ($productPk && Schema::hasTable('products'))
            ? DB::table('products')->select('product_id', 'name', 'sku', 'category_id', 'price')->get()
            : collect();

        $stores = ($storePk && Schema::hasTable('stores'))
            ? DB::table('stores')->pluck('name', $storePk)
            : collect();

        return view('inventory.create', compact('products', 'stores'))
            ->with('pageTitle', 'Add Inventory');
    }

    // Persist the new inventory row
    public function store(Request $request)
    {
        // Detect real PKs for validation
        $productPk = Schema::hasColumn('products', 'product_id')
            ? 'product_id' : (Schema::hasColumn('products','id') ? 'id' : null);

        $storePk = Schema::hasColumn('stores', 'store_id')
            ? 'store_id' : (Schema::hasColumn('stores','id') ? 'id' : null);

        $rules = [
            'product_id' => ['required','integer'],
            'store_id'   => ['required','integer'],
            'quantity'   => ['required','numeric','min:0'],
        ];

        if ($productPk && Schema::hasTable('products')) {
            $rules['product_id'][] = Rule::exists('products', $productPk);
        }
        if ($storePk && Schema::hasTable('stores')) {
            $rules['store_id'][] = Rule::exists('stores', $storePk);
        }

        $data = $request->validate($rules);

        // Prevent duplicate (product_id, store_id)
        $dup = Inventory::query()
            ->where('product_id', $data['product_id'])
            ->where('store_id', $data['store_id'])
            ->exists();

        if ($dup) {
            return back()
                ->withErrors(['product_id' => 'This product already has inventory for the selected store.'])
                ->withInput();
        }

        Inventory::create([
            'product_id' => $data['product_id'],
            'store_id'   => $data['store_id'],
            'quantity'   => $data['quantity'],
        ]);

        return redirect()
            ->route('products.index') // or a dedicated inventory index if you add one
            ->with('success', 'Inventory record created.');
    }
}
