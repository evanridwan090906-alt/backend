<?php

use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\StockMutation;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

// =============================================================================
// SHORT ALIASES — Akses tanpa prefix "test-"
// =============================================================================
Route::get('/register',    fn () => redirect('/test-register'));
Route::get('/login',       fn () => redirect('/test-login'));
Route::get('/tenant',      fn () => redirect('/test-tenant'));
Route::get('/add-product', fn () => redirect('/test-add-product'));

// =============================================================================
// WELCOME PAGE
// =============================================================================
Route::get('/', function () {
    return view('welcome');
});

// =============================================================================
// TEST REGISTER — Simulasi registrasi via browser
// Akses: http://127.0.0.1:8000/test-register
// =============================================================================
Route::get('/test-register', function () {

    // Cleanup data lama agar bisa di-run ulang
    $existing = Tenant::withoutGlobalScopes()->where('subdomain', 'apexbakery')->first();
    if ($existing) {
        User::withoutGlobalScopes()->where('tenant_id', $existing->id)->forceDelete();
        Outlet::withoutGlobalScopes()->where('tenant_id', $existing->id)->forceDelete();
        $existing->forceDelete();
    }
    User::withoutGlobalScopes()->where('email', 'evan@apexbakery.com')->forceDelete();

    \Illuminate\Support\Facades\DB::beginTransaction();

    try {
        $tenant = Tenant::create([
            'company_name' => 'Apex Bakery',
            'subdomain'    => 'apexbakery',
            'email'        => 'evan@apexbakery.com',
            'status'       => 'active',
        ]);

        $outlet = Outlet::create([
            'tenant_id' => $tenant->id,
            'name'      => 'Gudang Utama Apex Bakery',
            'type'      => 'warehouse',
            'is_active' => true,
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'outlet_id' => $outlet->id,
            'name'      => 'Evan Ridwan',
            'email'     => 'evan@apexbakery.com',
            'password'  => Hash::make('password123'),
            'role'      => 'owner',
            'status'    => 'active',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        \Illuminate\Support\Facades\DB::commit();

        return view('test.register', [
            'success' => true,
            'data'    => [
                'token'      => $token,
                'token_type' => 'Bearer',
                'user'       => [
                    'id'     => $user->id,
                    'name'   => $user->name,
                    'email'  => $user->email,
                    'role'   => $user->role,
                    'status' => $user->status,
                ],
                'tenant'     => [
                    'id'           => $tenant->id,
                    'company_name' => $tenant->company_name,
                    'subdomain'    => $tenant->subdomain,
                    'status'       => $tenant->status,
                ],
                'outlet'     => [
                    'id'   => $outlet->id,
                    'name' => $outlet->name,
                    'type' => $outlet->type,
                ],
            ],
        ]);

    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\DB::rollBack();

        return view('test.register', [
            'success' => false,
            'error'   => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
        ]);
    }
});

// =============================================================================
// TEST LOGIN — Simulasi login via browser
// Akses: http://127.0.0.1:8000/test-login
// =============================================================================
Route::get('/test-login', function () {

    $user = User::withoutGlobalScopes()
        ->where('email', 'evan@apexbakery.com')
        ->with('tenant', 'outlet')
        ->first();

    if (! $user) {
        return view('test.login', [
            'success' => false,
            'message' => 'User evan@apexbakery.com tidak ditemukan.',
            'hint'    => 'Jalankan /register terlebih dahulu untuk membuat data test.',
        ]);
    }

    if (! Hash::check('password123', $user->password)) {
        return view('test.login', [
            'success' => false,
            'message' => 'Password tidak cocok. Mungkin terjadi double-hash pada data lama.',
            'hint'    => 'Jalankan /register ulang untuk reset data.',
        ]);
    }

    if ($user->status !== 'active') {
        return view('test.login', [
            'success' => false,
            'message' => 'Akun user tidak aktif.',
            'hint'    => null,
        ]);
    }

    if (! $user->tenant || $user->tenant->status !== 'active') {
        return view('test.login', [
            'success' => false,
            'message' => 'Tenant tidak aktif atau tidak ditemukan.',
            'hint'    => null,
        ]);
    }

    $user->tokens()->delete();
    $token = $user->createToken('auth_token')->plainTextToken;

    return view('test.login', [
        'success' => true,
        'data'    => [
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => [
                'id'     => $user->id,
                'name'   => $user->name,
                'email'  => $user->email,
                'role'   => $user->role,
                'status' => $user->status,
            ],
            'tenant'     => [
                'id'           => $user->tenant->id,
                'company_name' => $user->tenant->company_name,
                'subdomain'    => $user->tenant->subdomain,
                'status'       => $user->tenant->status,
            ],
            'outlet'     => $user->outlet ? [
                'id'   => $user->outlet->id,
                'name' => $user->outlet->name,
                'type' => $user->outlet->type,
            ] : null,
        ],
    ]);
});

// =============================================================================
// TEST TENANT — Overview semua data tenant via browser
// Akses: http://127.0.0.1:8000/test-tenant
// =============================================================================
Route::get('/test-tenant', function () {

    $tenants = Tenant::withoutGlobalScopes()
        ->with(['outlets', 'users'])
        ->latest()
        ->take(20)
        ->get()
        ->map(function ($tenant) {
            return [
                'id'           => $tenant->id,
                'company_name' => $tenant->company_name,
                'subdomain'    => $tenant->subdomain,
                'status'       => $tenant->status,
                'created_at'   => $tenant->created_at?->format('Y-m-d H:i:s'),
                'outlets'      => $tenant->outlets->map(fn ($o) => [
                    'id'        => $o->id,
                    'name'      => $o->name,
                    'type'      => $o->type,
                    'is_active' => $o->is_active,
                ])->values(),
                'users'        => $tenant->users->map(fn ($u) => [
                    'id'     => $u->id,
                    'name'   => $u->name,
                    'email'  => $u->email,
                    'role'   => $u->role,
                    'status' => $u->status,
                ])->values(),
            ];
        });

    return view('test.tenant', [
        'tenants' => $tenants,
        'summary' => [
            'total_tenants' => Tenant::withoutGlobalScopes()->count(),
            'total_outlets' => Outlet::withoutGlobalScopes()->count(),
            'total_users'   => User::withoutGlobalScopes()->count(),
        ],
    ]);
});

// =============================================================================
// TEST ADD PRODUCT — Simulasi tambah produk + auto-inventory via browser
// Akses: http://127.0.0.1:8000/test-add-product
// =============================================================================
Route::get('/test-add-product', function () {

    // Ambil user owner pertama yang aktif (Apex Bakery / tenant pertama)
    $user = User::withoutGlobalScopes()
        ->where('role', 'owner')
        ->where('status', 'active')
        ->with('tenant')
        ->first();

    if (! $user || ! $user->tenant) {
        return view('test.product', [
            'success' => false,
            'message' => 'Tidak ada tenant aktif. Jalankan /register terlebih dahulu.',
            'hint'    => url('/register'),
        ]);
    }

    // Simulasi autentikasi user (agar BelongsToTenant trait bisa auto-fill tenant_id)
    auth()->login($user);

    // Hapus produk test lama jika ada (agar bisa di-run ulang)
    \App\Models\Product::withoutGlobalScopes()
        ->where('tenant_id', $user->tenant_id)
        ->where('sku', 'BRG-001')
        ->forceDelete();

    // Hapus inventory terkait produk yang sudah dihapus (cleanup)
    \App\Models\Inventory::withoutGlobalScopes()
        ->where('tenant_id', $user->tenant_id)
        ->whereDoesntHave('product')
        ->forceDelete();

    // Buat produk baru — event `created` di Product::booted() akan otomatis
    // membuat Inventory di semua outlet milik tenant ini.
    $product = \App\Models\Product::create([
        'sku'           => 'BRG-001',
        'name'          => 'Kopi Susu Gula Aren',
        'base_price'    => 10000,
        'selling_price' => 15000,
        'category'      => 'Minuman',
        'unit'          => 'cup',
        'description'   => 'Kopi susu dengan gula aren alami, cocok untuk semua kalangan.',
        'is_active'     => true,
    ]);

    // Load relasi inventori + outlet yang baru terbuat otomatis
    $product->load(['inventories.outlet']);

    return view('test.product', [
        'success' => true,
        'user'    => $user,
        'product' => $product,
    ]);
});

// =============================================================================
// API AUTH ROUTES — CSRF bypass untuk Postman/curl/client eksternal
// Throttle tetap aktif untuk mencegah brute-force dari tools eksternal
// =============================================================================
Route::withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->prefix('api/auth')
    ->name('web.api.auth.')
    ->group(function () {
        Route::middleware('throttle:register')
            ->post('/register-tenant', [\App\Http\Controllers\Api\AuthController::class, 'registerTenant'])
            ->name('register-tenant');
        Route::middleware('throttle:login')
            ->post('/login', [\App\Http\Controllers\Api\AuthController::class, 'login'])
            ->name('login');
    });
