<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    // GET /products
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->when($q !== '', fn($query) =>
                $query->where(fn($w) => $w->where('sku','like',"%{$q}%")
                                          ->orWhere('name','like',"%{$q}%")))
            ->latest('product_id')
            ->paginate(12)
            ->withQueryString();

        return view('products.index', compact('products','q'))
            ->with('pageTitle', 'Products');
    }

    // GET /products/{product}
    public function show(Product $product)
    {
        return view('products.show', compact('product'))
            ->with('pageTitle', 'Product Details');
    }

    // GET /products/create
   // GET /products/create
public function create()
{
    // Detect the key column in categories
    $keyCol = Schema::hasColumn('categories', 'category_id')
        ? 'category_id'
        : (Schema::hasColumn('categories', 'id') ? 'id' : null);

    // If table/columns are missing, return an empty list (no 500)
    $categories = ($keyCol && Schema::hasTable('categories'))
        ? DB::table('categories')->pluck('name', $keyCol)
        : collect();

    return view('products.create', compact('categories'))
        ->with('pageTitle', 'Create Product');
}

// POST /products
public function store(Request $request)
{
    // Build a safe exists() rule only if categories table/column exists
    $catPk = Schema::hasColumn('categories', 'category_id')
        ? 'category_id'
        : (Schema::hasColumn('categories', 'id') ? 'id' : null);

    $catRule = [];
    if ($catPk && Schema::hasTable('categories')) {
        $catRule[] = Rule::exists('categories', $catPk);
    }

    $data = $request->validate([
        'sku'         => ['required','string','max:64'],
        'name'        => ['required','string','max:255'],
        'category_id' => array_merge(['nullable','integer'], $catRule),
        'fp'          => ['nullable','numeric','min:0'],
        'price'       => ['required','numeric','min:0'],
        'tax_rate'    => ['nullable','numeric','min:0'],
        'is_active'   => ['sometimes','boolean'],
    ]);

    Product::create($data + ['is_active' => $request->boolean('is_active', true)]);

    return redirect()->route('products.index')->with('success', 'Product created.');
}

}
