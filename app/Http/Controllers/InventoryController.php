<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    /**
     * List inventory rows with product + store names
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        // Detect PK for inventory table (id or inventory_id)
        $invPk = Schema::hasColumn('inventory', 'inventory_id')
            ? 'inventory_id'
            : (Schema::hasColumn('inventory', 'id') ? 'id' : 'id');

        $rows = DB::table('inventory as i')
            ->leftJoin('products as p', 'p.product_id', '=', 'i.product_id')
            ->leftJoin('stores as s', 's.store_id', '=', 'i.store_id')
            ->selectRaw("
                i.{$invPk}        as id,
                i.product_id      as product_id,
                i.store_id        as store_id,
                i.quantity        as quantity,
                p.sku             as sku,
                p.name            as product_name,
                p.batch_no        as batch_no,
                p.page            as page,
                s.name            as store_name
            ")
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['%','_'], ['\\%','\\_'], $q).'%';
                $query->where(function ($w) use ($like) {
                    $w->where('p.sku', 'like', $like)
                      ->orWhere('p.name', 'like', $like)
                      ->orWhere('p.batch_no', 'like', $like)
                      ->orWhere('p.page', 'like', $like)
                      ->orWhere('s.name', 'like', $like);
                });
            })
            ->orderByDesc("i.{$invPk}")
            ->paginate(20)
            ->withQueryString();

        return view('inventory.index', [
            'rows'      => $rows,
            'q'         => $q,
            'pageTitle' => 'Inventory',
        ]);
    }

    /**
     * Show a single inventory row (with product + store)
     */
    public function show($id)
    {
        $invPk = Schema::hasColumn('inventory', 'inventory_id')
            ? 'inventory_id'
            : (Schema::hasColumn('inventory', 'id') ? 'id' : 'id');

        $row = DB::table('inventory as i')
            ->leftJoin('products as p', 'p.product_id', '=', 'i.product_id')
            ->leftJoin('stores as s', 's.store_id', '=', 'i.store_id')
            ->selectRaw("
                i.{$invPk}        as id,
                i.product_id      as product_id,
                i.store_id        as store_id,
                i.quantity        as quantity,
                p.sku             as sku,
                p.name            as product_name,
                p.batch_no        as batch_no,
                p.page            as page,
                s.name            as store_name
            ")
            ->where("i.{$invPk}", (int)$id)
            ->first();

        abort_if(!$row, 404);

        return view('inventory.show', [
            'inv'       => $row,
            'pageTitle' => 'Inventory Detail',
        ]);
    }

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
            ->route('inventory.index')
            ->with('success', 'Inventory record created.');
    }

    /**
     * Delete an inventory row
     */
    public function destroy($id)
    {
        // We use the model here so it respects primaryKey config (id vs inventory_id)
        $inventory = Inventory::findOrFail($id);
        $inventory->delete();

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Inventory record deleted.');
    }
}