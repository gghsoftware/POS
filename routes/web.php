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
use App\Http\Controllers\CRM\LoyaltyPointsController;
use App\Http\Controllers\CRM\SettingsController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\FinanceDashboardController;
use App\Http\Controllers\PaymentLogController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ShippingController;

/*
|--------------------------------------------------------------------------
| Guest (unauthenticated) routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

/*
|--------------------------------------------------------------------------
| Public routes (no auth required)
|--------------------------------------------------------------------------
*/

// Public Order Tracking
Route::get('/orders/track', [CustomerDashboardController::class, 'track'])->name('orders.track');

// Product QR Routes
Route::prefix('qr')->name('qr.')->group(function () {
    Route::get('/verify', [ProductQRController::class, 'verify'])->name('verify');
    Route::get('/product/{product}/image', [ProductQRController::class, 'image'])->name('product.image'); // PNG
    Route::post('/product/{product}/regenerate', [ProductQRController::class, 'regenerate'])->name('product.regenerate');
    Route::post('/product/{product}/revoke', [ProductQRController::class, 'revoke'])->name('product.revoke');
});

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |-----------------------
    | Core navigation
    |------------------------
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', fn () => redirect()->route('dashboard'))->name('home');

    /*
    |--------------------------------------------------------------------------
    | Shipping
    |--------------------------------------------------------------------------
    */
    Route::resource('shipping', ShippingController::class);

    /*
    |--------------------------------------------------------------------------
    | Finance
    |--------------------------------------------------------------------------
    */
    Route::prefix('finance')->name('finance.')->group(function () {
        // Finance Dashboard
        Route::get('/', [FinanceDashboardController::class, 'index'])->name('index');

        // Payment Log
        Route::get('/payments', [PaymentLogController::class, 'index'])->name('payments.index');
        Route::post('/payments', [PaymentLogController::class, 'store'])->name('payments.store');
        Route::patch('/payments/{payment}', [PaymentLogController::class, 'updateStatus'])->name('payments.update');

        // Batch view
        Route::get('/batches/{batchNo}', [FinanceDashboardController::class, 'showBatch'])->name('batches.show');

        // Payment Methods (index + add/edit/delete inline)
        Route::get('/payment-methods', [PaymentMethodController::class, 'index'])
            ->name('payment-methods.index');

        Route::post('/payment-methods', [PaymentMethodController::class, 'store'])
            ->name('payment-methods.store');

        Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])
            ->name('payment-methods.update');

        Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])
            ->name('payment-methods.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | CRM Settings & Loyalty (accounts + transactions)
    |--------------------------------------------------------------------------
    */
    Route::prefix('crm')->name('crm.')->group(function () {
        // User profile settings
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

        // Loyalty Accounts
        Route::get('/loyalty', [LoyaltyController::class, 'index'])->name('loyalty.index');
        Route::get('/loyalty/{loyalty}', [LoyaltyController::class, 'show'])->name('loyalty.show');

        // Loyalty Transactions
        Route::get('/loyalty/transactions', [LoyaltyTransactionController::class, 'index'])->name('loyalty.transactions');
        Route::post('/loyalty/{loyalty}/transactions', [LoyaltyTransactionController::class, 'store'])->name('loyalty.transactions.store');
        Route::delete('/loyalty/transactions/{tx}', [LoyaltyTransactionController::class, 'destroy'])->name('loyalty.transactions.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Loyalty Points Operations
    |--------------------------------------------------------------------------
    */
    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/loyalty/points', [LoyaltyPointsController::class, 'index'])->name('loyalty.points');
        Route::post('/loyalty/earn', [LoyaltyPointsController::class, 'earn'])->name('loyalty.earn');
        Route::post('/loyalty/redeem', [LoyaltyPointsController::class, 'redeem'])->name('loyalty.redeem');
        Route::post('/loyalty/adjust', [LoyaltyPointsController::class, 'adjust'])->name('loyalty.adjust');
    });

    /*
    |--------------------------------------------------------------------------
    | Stores
    |--------------------------------------------------------------------------
    */
    Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
    Route::get('/stores/create', [StoreController::class, 'create'])->name('stores.create');
    Route::post('/stores', [StoreController::class, 'store'])->name('stores.store');
    Route::delete('/stores/{store}', [StoreController::class, 'destroy'])->name('stores.destroy');

    /*
    |--------------------------------------------------------------------------
    | Inventory
    |--------------------------------------------------------------------------
    */
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/{id}', [InventoryController::class, 'show'])->name('inventory.show');
    Route::delete('/inventory/{id}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

    /*
    |--------------------------------------------------------------------------
    | Products
    |--------------------------------------------------------------------------
    */
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::get('/products/{product:product_id}', [ProductController::class, 'show'])->name('products.show');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    /*
    |--------------------------------------------------------------------------
    | POS Orders + Admin Invoice
    |--------------------------------------------------------------------------
    */
    Route::prefix('pos')->name('pos.')->group(function () {
        // Orders listing
        Route::get('/orders', [OrderController::class, 'index'])->name('orders');

        // Show single order
        Route::get('/order/{order:order_id}', [OrderController::class, 'show'])->name('order.show');

        // 🔹 Invoice routes for this order (used by order-show.blade.php)
        Route::get('/order/{order:order_id}/invoice', [InvoiceController::class, 'showForOrder'])
            ->name('order.invoice');

        Route::get('/order/{order:order_id}/invoice/pdf', [InvoiceController::class, 'downloadForOrder'])
            ->name('order.invoice.pdf');

        // Create / store orders
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');

        // Import
        Route::get('/orders/import', [OrderController::class, 'importForm'])->name('orders.import');
        Route::post('/orders/import', [OrderController::class, 'importUpload'])->name('orders.import.upload');
        Route::post('/orders/batch-store', [OrderController::class, 'batchStore'])->name('orders.batch-store');

        // Edit / update
        Route::get('/orders/{order}', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    });

    /*
    |--------------------------------------------------------------------------
    | Customer Dashboard & Orders (logged-in customer)
    |--------------------------------------------------------------------------
    */
    Route::get('/customer/dashboard', [CustomerDashboardController::class, 'index'])->name('customer.dashboard');
    Route::get('/customer/orders/{orderId}', [CustomerDashboardController::class, 'show'])->name('customer.orders.show');
});

/*
|--------------------------------------------------------------------------
| Fallback
|--------------------------------------------------------------------------
*/

Route::fallback(function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});
