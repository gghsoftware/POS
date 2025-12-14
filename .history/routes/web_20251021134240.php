<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CRM\CustomerController;
use App\Http\Controllers\CRM\LoyaltyController;
use App\Http\Controllers\CRM\LoyaltyTransactionController;
use App\Http\Controllers\QR\ProductQRController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;

use App\Http\Controllers\InvoiceController;

Route::middleware('auth')->get('/customer/invoices/{invoiceId}', [InvoiceController::class, 'show'])->name('customer.invoice.show');
Route::middleware('auth')->get('/customer/invoices/{invoiceId}/download', [InvoiceController::class, 'download'])->name('customer.invoice.download');

// Customer Login Routes
Route::get('/customer_login', [AuthenticatedSessionController::class, 'index'])->name('login');   // Show login form
Route::post('/customer_login', [AuthenticatedSessionController::class, 'store'])->name('login.store'); // Process login

// Logout Route
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');  

// Customer dashboard (requires auth; tweak middleware as needed)


// Public order tracking (no auth)
Route::get('/orders/track', [CustomerDashboardController::class, 'track'])
    ->name('orders.track');
    Route::middleware(['web', 'auth'])->group(function () {
        // Route to the customer dashboard
        Route::get('/customer/dashboard', [CustomerDashboardController::class, 'index'])
            ->name('customer.dashboard');
    
        // Route to show a specific customer's order
        Route::get('/customer/orders/{orderId}', [CustomerDashboardController::class, 'show'])
            ->name('customer.orders.show');
    });
    
    Route::middleware(['web', 'auth'])->group(function () {
        // Route to the customer dashboard
        Route::get('/customer/dashboard', [CustomerDashboardController::class, 'index'])
            ->name('customer.dashboard');
    
        // Route to show a specific customer's order
        Route::get('/customer/orders/{orderId}', [CustomerDashboardController::class, 'show'])
            ->name('customer.orders.show');
    });
    
Route::prefix('qr')->name('qr.')->group(function () {
    // Public verify endpoint (what the QR points to)
    Route::get('/verify', [ProductQRController::class, 'verify'])->name(name: 'verify');

    // Admin/staff utilities (restrict via middleware as you like)
    Route::get('/product/{product}/image', [ProductQRController::class, 'image'])->name('product.image'); // PNG
    Route::post('/product/{product}/regenerate', [ProductQRController::class, 'regenerate'])->name('product.regenerate');
    Route::post('/product/{product}/revoke', [ProductQRController::class, 'revoke'])->name('product.revoke');
});
Route::prefix('crm')->name('crm.')->group(function () {
    // Loyalty Accounts
    Route::get('/loyalty',                [LoyaltyController::class, 'index'])->name('loyalty.index');
    Route::get('/loyalty/{loyalty}',      [LoyaltyController::class, 'show'])->name('loyalty.show');

    // Loyalty Transactions
    Route::get('/loyalty/transactions',   [LoyaltyTransactionController::class, 'index'])->name('loyalty.transactions');
    Route::post('/loyalty/{loyalty}/transactions', [LoyaltyTransactionController::class, 'store'])->name('loyalty.transactions.store');
    Route::delete('/loyalty/transactions/{tx}',    [LoyaltyTransactionController::class, 'destroy'])->name('loyalty.transactions.destroy');
});


Route::prefix('crm')->name('crm.')->group(function () {
    // Landing -> Customers index
    Route::get('/', fn() => redirect()->route('crm.customers.index'))->name('index');

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/',            [CustomerController::class, 'index'])->name('index');
        Route::get('/create',      [CustomerController::class, 'create'])->name('create');
        Route::post('/',           [CustomerController::class, 'store'])->name('store');
        Route::get('/{user}',      [CustomerController::class, 'show'])->name('show');
        Route::get('/{user}/edit', [CustomerController::class, 'edit'])->name('edit');
        Route::patch('/{user}',    [CustomerController::class, 'update'])->name('update');
        Route::post('/{user}/toggle', [CustomerController::class, 'toggleActive'])->name('toggle');
    });
});

Route::get('/stores/create', [StoreController::class, 'create'])->name('stores.create');
Route::post('/stores',        [StoreController::class, 'store'])->name('stores.store');

// Create-only routes for Inventory
Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
Route::post('/inventory',        [InventoryController::class, 'store'])->name('inventory.store');

Route::get('/products', [ProductController::class, 'index'])
    ->name('products.index');

Route::get('/products/create', [ProductController::class, 'create'])
    ->name('products.create');

Route::post('/products', [ProductController::class, 'store'])
    ->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');

    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');

Route::get('/pos/orders/{order}/edit', [OrderController::class, 'edit'])->name('pos.orders.edit');
Route::put('/pos/orders/{order}',      [OrderController::class, 'update'])->name('pos.orders.update');

// Bind by product_id column
Route::get('/products/{product:product_id}', [ProductController::class, 'show'])
    ->name('products.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    // Dashboard with POS analytics
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Root → dashboard
    Route::get('/', fn () => redirect()->route('dashboard'))->name('home');
});

// (Optional) Fallback: redirect unknown routes to login or dashboard
Route::fallback(function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::post('/pos/orders/batch-store', [OrderController::class, 'batchStore'])->name('pos.orders.batch-store');

Route::prefix('pos')->name('pos.')->group(function () {
    Route::get('/orders', [POSController::class, 'orders'])->name('orders');
    Route::get('/order/{order:order_id}', [POSController::class, 'showOrder'])->name('order.show'); // <-- use controller
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders',        [OrderController::class, 'store'])->name('orders.store');
});


