<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * AuthController — ApexPOS Engine
 *
 * Menangani autentikasi API multi-tenant:
 * - registerTenant : Registrasi bisnis baru (tenant + outlet default + user owner)
 * - login          : Login user karyawan, validasi & generate Sanctum token
 * - logout         : Revoke token aktif
 * - me             : Data profil user yang sedang login
 */
class AuthController extends Controller
{
    /**
     * Register Tenant / Bisnis Baru
     *
     * Membuat seluruh data awal bisnis dalam satu Database Transaction.
     * Jika salah satu langkah gagal, semua perubahan di-rollback (atomic).
     *
     * Alur Transaction:
     * 1. Buat record Tenant baru (UUID otomatis via HasUuids)
     * 2. Buat Outlet default "Gudang Utama [Nama Perusahaan]" (type: warehouse)
     * 3. Buat User Owner terikat ke tenant_id dan outlet_id tersebut
     * 4. Hash password dengan Hash::make sebelum disimpan
     * 5. Generate token Sanctum untuk sesi pertama
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function registerTenant(Request $request): JsonResponse
    {
        // =====================================================================
        // VALIDASI INPUT
        // =====================================================================
        $validated = $request->validate([
            'company_name' => [
                'required',
                'string',
                'min:3',
                'max:150',
            ],
            'subdomain'    => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                'unique:tenants,subdomain',
            ],
            'name'         => [
                'required',
                'string',
                'min:2',
                'max:150',
            ],
            'email'        => [
                'required',
                'string',
                'email:rfc',
                'max:150',
                'unique:users,email',
            ],
            'password'     => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ], [
            'company_name.required'  => 'Nama perusahaan wajib diisi.',
            'company_name.min'       => 'Nama perusahaan minimal 3 karakter.',
            'subdomain.required'     => 'Subdomain wajib diisi.',
            'subdomain.regex'        => 'Subdomain hanya boleh berisi huruf kecil, angka, dan tanda strip (-). Tidak boleh dimulai atau diakhiri tanda strip.',
            'subdomain.unique'       => 'Subdomain sudah digunakan bisnis lain. Pilih subdomain lain.',
            'name.required'          => 'Nama lengkap pemilik wajib diisi.',
            'email.required'         => 'Alamat email wajib diisi.',
            'email.email'            => 'Format email tidak valid.',
            'email.unique'           => 'Email sudah terdaftar. Gunakan email lain atau langsung login.',
            'password.required'      => 'Password wajib diisi.',
            'password.min'           => 'Password minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi password tidak cocok.',
        ]);

        // =====================================================================
        // DATABASE TRANSACTION — Atomisitas semua operasi insert
        // =====================================================================
        DB::beginTransaction();

        try {
            // -----------------------------------------------------------------
            // LANGKAH 1: Buat Tenant baru.
            // UUID di-generate otomatis oleh trait HasUuids di model Tenant.
            // -----------------------------------------------------------------
            $tenant = Tenant::create([
                'company_name' => $validated['company_name'],
                'subdomain'    => Str::lower($validated['subdomain']),
                'email'        => Str::lower($validated['email']),
                'status'       => 'active',
            ]);

            // -----------------------------------------------------------------
            // LANGKAH 2: Buat Outlet default "Gudang Utama [Nama Perusahaan]".
            // tenant_id di-set eksplisit karena belum ada user yang login sehingga
            // auto-fill dari BelongsToTenant trait tidak aktif (auth()->check() = false).
            // -----------------------------------------------------------------
            $defaultOutlet = Outlet::create([
                'tenant_id' => $tenant->id,
                'name'      => 'Gudang Utama ' . $validated['company_name'],
                'type'      => 'warehouse',
                'is_active' => true,
            ]);

            // -----------------------------------------------------------------
            // LANGKAH 3: Buat User Owner.
            // Password diamankan dengan Hash::make secara eksplisit sebelum disimpan.
            // tenant_id dan outlet_id di-set eksplisit ke tenant dan gudang di atas.
            // -----------------------------------------------------------------
            $user = User::create([
                'tenant_id' => $tenant->id,
                'outlet_id' => $defaultOutlet->id,
                'name'      => $validated['name'],
                'email'     => Str::lower($validated['email']),
                'password'  => Hash::make($validated['password']),
                'role'      => 'owner',
                'status'    => 'active',
            ]);

            // -----------------------------------------------------------------
            // LANGKAH 4: Generate token Sanctum untuk sesi pertama.
            // -----------------------------------------------------------------
            $token = $user->createToken('auth_token')->plainTextToken;

            // Semua berhasil — commit ke database
            DB::commit();

            Log::info('Tenant baru berhasil registrasi.', [
                'tenant_id'    => $tenant->id,
                'company_name' => $tenant->company_name,
                'subdomain'    => $tenant->subdomain,
                'owner_email'  => $user->email,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Registrasi berhasil! Selamat datang, ' . $validated['company_name'] . '.',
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
                        'id'   => $defaultOutlet->id,
                        'name' => $defaultOutlet->name,
                        'type' => $defaultOutlet->type,
                    ],
                ],
            ], 201);

        } catch (Throwable $e) {
            // Rollback SEMUA perubahan database jika ada yang gagal
            DB::rollBack();

            Log::error('Registrasi tenant gagal.', [
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'input' => $request->except(['password', 'password_confirmation']),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Registrasi gagal karena kesalahan sistem. Silakan coba lagi.',
                'data'    => null,
            ], 500);
        }
    }

    /**
     * Login Karyawan
     *
     * Memvalidasi kredensial (email + password) dan status akun.
     * Menggunakan User::withoutGlobalScopes() agar pencarian user tidak
     * terfilter oleh TenantScope — wajib dilakukan saat login karena
     * belum ada sesi user yang aktif.
     *
     * Jika valid, generate token Sanctum dan kembalikan data user + tenant.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        // =====================================================================
        // VALIDASI FORMAT INPUT
        // =====================================================================
        $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // =====================================================================
        // CEK KREDENSIAL
        // User::withoutGlobalScopes() — bypass TenantScope agar bisa mencari
        // user dari semua tenant saat proses login (sebelum sesi aktif).
        // =====================================================================
        $user = User::withoutGlobalScopes()
            ->where('email', Str::lower($request->email))
            ->with('tenant')
            ->first();

        // Verifikasi: user ditemukan DAN password cocok menggunakan Hash::check
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
                'data'    => null,
            ], 401);
        }

        // =====================================================================
        // VALIDASI STATUS USER — user non-aktif tidak boleh login
        // =====================================================================
        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Hubungi administrator bisnis Anda.',
                'data'    => null,
            ], 403);
        }

        // =====================================================================
        // VALIDASI STATUS TENANT — tenant suspended/expired tidak bisa login
        // =====================================================================
        if (! $user->tenant || $user->tenant->status !== 'active') {
            $statusMessage = match ($user->tenant?->status) {
                'suspended' => 'Akun bisnis Anda sedang ditangguhkan. Hubungi tim support.',
                'expired'   => 'Masa langganan bisnis Anda telah berakhir. Perbarui langganan Anda.',
                default     => 'Akun bisnis tidak aktif. Hubungi tim support.',
            };

            return response()->json([
                'success' => false,
                'message' => $statusMessage,
                'data'    => null,
            ], 403);
        }

        // =====================================================================
        // GENERATE SANCTUM TOKEN
        // =====================================================================
        $token = $user->createToken('auth_token')->plainTextToken;

        // Load relasi outlet untuk response
        $user->load('outlet');

        Log::info('User berhasil login.', [
            'user_id'   => $user->id,
            'email'     => $user->email,
            'role'      => $user->role,
            'tenant_id' => $user->tenant_id,
            'ip'        => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil. Selamat datang, ' . $user->name . '!',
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
        ], 200);
    }

    /**
     * Logout User
     *
     * Mencabut (revoke) token Sanctum yang sedang digunakan pada request ini.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();

        Log::info('User logout.', [
            'user_id'   => $user->id,
            'email'     => $user->email,
            'tenant_id' => $user->tenant_id,
            'ip'        => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil. Sampai jumpa, ' . $user->name . '!',
            'data'    => null,
        ], 200);
    }

    /**
     * Profil User Yang Sedang Login
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['tenant', 'outlet']);

        return response()->json([
            'success' => true,
            'message' => 'Data profil berhasil diambil.',
            'data'    => [
                'user'   => [
                    'id'     => $user->id,
                    'name'   => $user->name,
                    'email'  => $user->email,
                    'role'   => $user->role,
                    'status' => $user->status,
                    'phone'  => $user->phone,
                ],
                'tenant' => [
                    'id'           => $user->tenant->id,
                    'company_name' => $user->tenant->company_name,
                    'subdomain'    => $user->tenant->subdomain,
                    'status'       => $user->tenant->status,
                ],
                'outlet' => $user->outlet ? [
                    'id'   => $user->outlet->id,
                    'name' => $user->outlet->name,
                    'type' => $user->outlet->type,
                ] : null,
            ],
        ], 200);
    }
}
