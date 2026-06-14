<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Nexora POS Engine
|--------------------------------------------------------------------------
|
| Prefix /api sudah otomatis ditambahkan oleh Laravel.
|
| Arsitektur Keamanan:
|   ├── throttle:5,1    → Login & Register: maks 5 request/menit/IP
|   ├── throttle:60,1   → Endpoint umum (products, transfers): 60 req/mnt
|   ├── throttle:10,1   → Checkout POS: maks 10 req/menit (anti-bot)
|   └── auth:sanctum    → Semua rute protected wajib Bearer token
|
| Multi-Tenancy:
|   Data diisolasi otomatis via trait BelongsToTenant + Eloquent Global Scope.
|   Setiap query otomatis difilter berdasarkan tenant_id user yang login.
|
*/

// =============================================================================
// PUBLIC ROUTES — Tidak memerlukan token
// Dilindungi rate limiting untuk mencegah brute-force & DDoS
// =============================================================================

Route::prefix('auth')->name('api.auth.')->group(function () {

    /**
     * POST /api/auth/register-tenant
     *
     * Registrasi bisnis/tenant baru ke platform Nexora POS.
     * Throttle: 5 request per menit per IP untuk mencegah spam registrasi.
     *
     * Request Body (JSON):
     *   - company_name          : string, required  — Nama perusahaan
     *   - subdomain             : string, required  — Subdomain unik (huruf kecil, angka, strip)
     *   - name                  : string, required  — Nama lengkap pemilik
     *   - email                 : string, required  — Email pemilik
     *   - password              : string, required  — Password min 8 karakter
     *   - password_confirmation : string, required  — Konfirmasi password
     *
     * Response (201):
     *   { success, message, data: { token, token_type, user, tenant, outlet } }
     */
    Route::middleware('throttle:register')
        ->post('/register-tenant', [AuthController::class, 'registerTenant'])
        ->name('register-tenant');

    /**
     * POST /api/auth/login
     *
     * Autentikasi user. Throttle ketat 5 request/menit untuk mencegah
     * serangan brute-force kredensial dari bot otomatis.
     *
     * Request Body (JSON):
     *   - email    : string, required — Email terdaftar
     *   - password : string, required — Password
     *
     * Response (200):
     *   { success, message, data: { token, token_type, user, tenant, outlet } }
     */
    Route::middleware('throttle:login')
        ->post('/login', [AuthController::class, 'login'])
        ->name('login');

});

// =============================================================================
// PROTECTED ROUTES — Auth & Profile
// Wajib menyertakan: Authorization: Bearer {token}
// =============================================================================

Route::prefix('auth')->name('api.auth.')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

    /**
     * GET /api/auth/me
     * Ambil data profil user yang sedang terautentikasi beserta tenant & outlet.
     */
    Route::get('/me', [AuthController::class, 'me'])->name('me');

    /**
     * POST /api/auth/logout
     * Logout user dengan mencabut token Sanctum yang sedang aktif.
     */
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

});

// =============================================================================
// PRODUCT ROUTES — Protected (auth:sanctum)
// Rate limit: 60 request/menit (operasional normal kasir)
// Semua request otomatis terfilter per tenant via BelongsToTenant trait.
// =============================================================================
Route::middleware(['auth:sanctum', 'throttle:60,1'])
    ->prefix('products')
    ->name('api.products.')
    ->group(function () {

    /**
     * GET  /api/products           → Daftar produk tenant (support filter & search)
     * POST /api/products           → Tambah produk baru (auto-create inventory)
     * GET  /api/products/{id}      → Detail produk + stok semua outlet
     * PUT  /api/products/{id}      → Update data produk
     * DEL  /api/products/{id}      → Soft-delete produk
     */
    Route::get('/',        [ProductController::class, 'index'])->name('index');
    Route::post('/',       [ProductController::class, 'store'])->name('store');
    Route::get('/{id}',    [ProductController::class, 'show'])->name('show');
    Route::put('/{id}',    [ProductController::class, 'update'])->name('update');
    Route::delete('/{id}', [ProductController::class, 'destroy'])->name('destroy');

});

// =============================================================================
// TRANSFER STOCK ROUTES — Protected (auth:sanctum)
// Rate limit: 30 request/menit (operasional logistik)
// Mutasi stok antar-outlet dengan full audit trail di stock_mutations.
// =============================================================================
Route::middleware(['auth:sanctum', 'throttle:30,1'])
    ->prefix('transfers')
    ->name('api.transfers.')
    ->group(function () {

    /**
     * GET  /api/transfers              → Riwayat semua transfer tenant
     * POST /api/transfers/send         → Kirim stok ke outlet lain
     * POST /api/transfers/{id}/receive → Konfirmasi penerimaan stok
     * GET  /api/transfers/{id}         → Detail satu transfer + items
     */
    Route::get('/',               [TransferController::class, 'index'])->name('index');
    Route::post('/send',          [TransferController::class, 'sendTransfer'])->name('send');
    Route::post('/{id}/receive',  [TransferController::class, 'receiveTransfer'])->name('receive');
    Route::get('/{id}',           [TransferController::class, 'show'])->name('show');

});

// =============================================================================
// TRANSACTION / POS ROUTES — Protected (auth:sanctum)
// Rate limit KETAT: checkout hanya 10 request/menit untuk mencegah:
//   - Bot spam transaksi palsu
//   - DDoS pada endpoint sensitif finansial
//   - Race condition stok bersamaan
// =============================================================================
Route::middleware(['auth:sanctum', 'throttle:60,1'])
    ->prefix('transactions')
    ->name('api.transactions.')
    ->group(function () {

    /**
     * GET  /api/transactions      → Riwayat semua transaksi tenant
     * GET  /api/transactions/{id} → Detail + struk digital satu transaksi
     */
    Route::get('/',     [TransactionController::class, 'index'])->name('index');
    Route::get('/{id}', [TransactionController::class, 'show'])->name('show');

});

// Checkout dipisah dengan throttle lebih ketat
Route::middleware(['auth:sanctum', 'throttle:10,1'])
    ->prefix('transactions')
    ->name('api.transactions.')
    ->group(function () {

    /**
     * POST /api/transactions/checkout
     *
     * Proses transaksi kasir POS.
     * Rate limit: 10 request/menit per user untuk mencegah:
     *   → Pengurang stok massal dari bot (inventory fraud)
     *   → Pembuatan invoice fiktif otomatis
     *   → DDoS pada proses DB::transaction() yang berat
     *
     * Request Body (JSON):
     *   - payment_method : 'cash' | 'transfer'
     *   - paid_amount    : integer (nominal uang diterima)
     *   - discount_amount: integer (nominal diskon)
     *   - items          : [{ product_id, quantity }]
     *
     * Response (201):
     *   { status:'success', receipt: { invoice_number, ... } }
     */
    /**
     * POST /api/transactions/checkout
     * Throttle: Named 'checkout' limiter — 10 req/menit per user, JSON 429 response.
     */
    Route::middleware('throttle:checkout')
        ->post('/checkout', [TransactionController::class, 'checkout'])
        ->name('checkout');

});
