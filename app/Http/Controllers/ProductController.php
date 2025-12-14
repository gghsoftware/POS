<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /** GET /products */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        // Join with the inventory table to get stock quantity
        $products = Product::query()
            ->leftJoin('inventory', 'products.product_id', '=', 'inventory.product_id')  // Adjust according to your table structure
            ->select(
                'products.product_id',
                'products.sku',
                'products.name',
                'products.batch_no',
                'products.page',
                'products.fp',
                'products.price',
                'products.markup',
                'products.status',
                'products.payment_status',
                DB::raw('SUM(inventory.quantity) as total_stock')  // Add necessary columns and the SUM of inventory
            )
            ->groupBy(
                'products.product_id',
                'products.sku',
                'products.name',
                'products.batch_no',
                'products.page',
                'products.fp',
                'products.price',
                'products.markup',
                'products.status',
                'products.payment_status'
            )  // Group by all non-aggregated columns
            ->when($q !== '', fn($query) =>
                $query->where(fn($w) => $w->where('sku', 'like', "%{$q}%")
                                          ->orWhere('name', 'like', "%{$q}%")
                                          ->orWhere('batch_no', 'like', "%{$q}%")
                                          ->orWhere('page', 'like', "%{$q}%")))
            ->latest('products.product_id')
            ->paginate(12)
            ->withQueryString();

        return view('products.index', compact('products', 'q'))
            ->with('pageTitle', 'Products');
    }

    /** GET /products/{product} */
    public function show(Product $product)
    {
        return view('products.show', compact('product'))
            ->with('pageTitle', 'Product Details');
    }

    /** GET /products/create */
    public function create()
    {
        $catPk = Schema::hasColumn('categories', 'category_id')
            ? 'category_id'
            : (Schema::hasColumn('categories', 'id') ? 'id' : null);

        $categories = ($catPk && Schema::hasTable('categories'))
            ? DB::table('categories')->pluck('name', $catPk)
            : collect();

        // ✅ Safe dynamic user detection
        $sellers = collect();
        if (Schema::hasTable('users')) {
            if (Schema::hasColumn('users', 'name')) {
                $sellers = DB::table('users')->select('user_id','name')->orderBy('name')->get();
            } elseif (Schema::hasColumn('users', 'full_name')) {
                $sellers = DB::table('users')->select('user_id','full_name as name')->orderBy('full_name')->get();
            } elseif (Schema::hasColumn('users', 'first_name') && Schema::hasColumn('users', 'last_name')) {
                $sellers = DB::table('users')
                    ->select('user_id', DB::raw("CONCAT(first_name,' ',last_name) as name"))
                    ->orderBy(DB::raw("CONCAT(first_name,' ',last_name)"))
                    ->get();
            } elseif (Schema::hasColumn('users', 'email')) {
                $sellers = DB::table('users')->select('user_id','email as name')->orderBy('email')->get();
            } else {
                $sellers = DB::table('users')->select('user_id')->get();
            }
        }

        $stores = Schema::hasTable('stores')
            ? DB::table('stores')->select('store_id','name')->orderBy('name')->get()
            : collect();

        return view('products.create', compact('categories','sellers','stores'))
            ->with('pageTitle', 'Create Product');
    }

    /** POST /products */
    public function store(Request $request)
    {
        $catPk = Schema::hasColumn('categories', 'category_id')
            ? 'category_id'
            : (Schema::hasColumn('categories', 'id') ? 'id' : null);

        $catRule = [];
        if ($catPk && Schema::hasTable('categories')) {
            $catRule[] = Rule::exists('categories', $catPk);
        }

        $data = $request->validate([
            'sku'            => ['required','string','max:64'],
            'name'           => ['required','string','max:255'],
            'category_id'    => array_merge(['nullable','integer'], $catRule),
            'fp'             => ['nullable','numeric','min:0'],
            'price'          => ['required','numeric','min:0'],
            'tax_rate'       => ['nullable','numeric','min:0'],
            'is_active'      => ['sometimes','boolean'],

            // new columns
            'page'           => ['nullable','string','max:128'],
            'seller_id'      => ['nullable','integer'],
            'batch_no'       => ['nullable','string','max:64'],
            'date_added'     => ['nullable','date'],
            'store_id'       => ['nullable','integer'],
            'status'         => ['nullable', Rule::in(['active','inactive','discontinued'])],
            'payment_status' => ['nullable', Rule::in(['unpaid','paid','refunded','cancelled'])],
            'comments'       => ['nullable','string','max:2000'],
        ]);

        Product::create($data + [
            'is_active'      => $request->boolean('is_active', true),
            'status'         => $data['status'] ?? 'active',
            'payment_status' => $data['payment_status'] ?? 'unpaid',
        ]);

        return redirect()->route('products.index')->with('success', 'Product created.');
    }

    /** GET /products/{product}/edit */
    public function edit(Product $product)
    {
        $catPk = Schema::hasColumn('categories', 'category_id')
            ? 'category_id'
            : (Schema::hasColumn('categories', 'id') ? 'id' : null);

        $categories = ($catPk && Schema::hasTable('categories'))
            ? DB::table('categories')->pluck('name', $catPk)
            : collect();

        // ✅ Dynamic user detection (fixes missing “name” column)
        $sellers = collect();
        if (Schema::hasTable('users')) {
            if (Schema::hasColumn('users', 'name')) {
                $sellers = DB::table('users')->select('user_id','name')->orderBy('name')->get();
            } elseif (Schema::hasColumn('users', 'full_name')) {
                $sellers = DB::table('users')->select('user_id','full_name as name')->orderBy('full_name')->get();
            } elseif (Schema::hasColumn('users', 'first_name') && Schema::hasColumn('users', 'last_name')) {
                $sellers = DB::table('users')
                    ->select('user_id', DB::raw("CONCAT(first_name,' ',last_name) as name"))
                    ->orderBy(DB::raw("CONCAT(first_name,' ',last_name)"))
                    ->get();
            } elseif (Schema::hasColumn('users', 'email')) {
                $sellers = DB::table('users')->select('user_id','email as name')->orderBy('email')->get();
            } else {
                $sellers = DB::table('users')->select('user_id')->get();
            }
        }

        $stores = Schema::hasTable('stores')
            ? DB::table('stores')->select('store_id','name')->orderBy('name')->get()
            : collect();

        return view('products.edit', compact('product','categories','sellers','stores'))
            ->with('pageTitle', 'Edit Product');
    }

    /** PUT /products/{product} */
    public function update(Request $request, Product $product)
    {
        $catPk = Schema::hasColumn('categories', 'category_id')
            ? 'category_id'
            : (Schema::hasColumn('categories', 'id') ? 'id' : null);

        $catRule = [];
        if ($catPk && Schema::hasTable('categories')) {
            $catRule[] = Rule::exists('categories', $catPk);
        }

        $data = $request->validate([
            'sku'            => ['required','string','max:64'],
            'name'           => ['required','string','max:255'],
            'category_id'    => array_merge(['nullable','integer'], $catRule),
            'fp'             => ['nullable','numeric','min:0'],
            'price'          => ['required','numeric','min:0'],
            'tax_rate'       => ['nullable','numeric','min:0'],
            'is_active'      => ['sometimes','boolean'],

            // new columns
            'page'           => ['nullable','string','max:128'],
            'seller_id'      => ['nullable','integer'],
            'batch_no'       => ['nullable','string','max:64'],
            'date_added'     => ['nullable','date'],
            'store_id'       => ['nullable','integer'],
            'status'         => ['nullable', Rule::in(['active','inactive','discontinued'])],
            'payment_status' => ['nullable', Rule::in(['unpaid','paid','refunded','cancelled'])],
            'comments'       => ['nullable','string','max:2000'],
        ]);

        $product->update($data + [
            'is_active'      => $request->boolean('is_active', true),
            'status'         => $data['status'] ?? $product->status,
            'payment_status' => $data['payment_status'] ?? $product->payment_status,
        ]);

        return redirect()->route('products.show', $product->product_id)->with('success', 'Product updated.');
    }

/** DELETE /products/{product} */
public function destroy(Product $product)
{
    $name = $product->name ?? $product->sku ?? ('#'.$product->product_id);

    try {
        // Check if product is referenced in inventory or order_items
        $hasInventory  = Schema::hasTable('inventory')
            ? DB::table('inventory')->where('product_id', $product->product_id)->exists()
            : false;

        $hasOrderItems = Schema::hasTable('order_items')
            ? DB::table('order_items')->where('product_id', $product->product_id)->exists()
            : false;

        if ($hasInventory || $hasOrderItems) {
            $reasons = [];
            if ($hasInventory)  { $reasons[] = 'inventory'; }
            if ($hasOrderItems) { $reasons[] = 'orders'; }

            return redirect()
                ->route('products.index')
                ->with(
                    'error',
                    "Cannot delete {$name} because it is still referenced in: ".implode(', ', $reasons).". ".
                    "Remove or adjust those records first, or mark the product as inactive instead."
                );
        }

        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', "Product {$name} deleted.");
    } catch (\Throwable $e) {
        report($e);

        return redirect()
            ->route('products.index')
            ->with('error', 'Failed to delete product: '.$e->getMessage());
    }
}
}