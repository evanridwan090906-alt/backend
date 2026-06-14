@extends('test.layout')
@section('title', 'Tenant Overview')

@section('content')
<div class="page-header">
    <h1>📋 Multi-Tenant Overview</h1>
    <p>Menampilkan seluruh data tenant, outlet, dan user yang terisolasi di database ApexPOS Engine.</p>
</div>

{{-- SUMMARY STATS --}}
<div class="info-grid" style="margin-bottom: 2rem;">
    <div class="info-item" style="border-color: var(--accent); text-align: center;">
        <label>Total Tenant</label>
        <div class="value" style="font-size: 2rem; color: var(--accent2);">{{ $summary['total_tenants'] }}</div>
    </div>
    <div class="info-item" style="border-color: var(--green); text-align: center;">
        <label>Total Outlet</label>
        <div class="value" style="font-size: 2rem; color: var(--green);">{{ $summary['total_outlets'] }}</div>
    </div>
    <div class="info-item" style="border-color: var(--blue); text-align: center;">
        <label>Total User</label>
        <div class="value" style="font-size: 2rem; color: var(--blue);">{{ $summary['total_users'] }}</div>
    </div>
</div>

@if($tenants->isEmpty())

<div class="result-card">
    <div class="result-card-body" style="text-align:center; padding: 3rem;">
        <div style="font-size: 3rem; margin-bottom: 1rem;">🏜️</div>
        <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Belum ada tenant. Jalankan register terlebih dahulu.</p>
        <a href="/register" class="btn btn-primary">➡ Register Tenant Baru</a>
    </div>
</div>

@else

@foreach($tenants as $tenant)
<div class="result-card" style="margin-bottom: 1.5rem;">
    <div class="result-card-header" style="justify-content: space-between;">
        <div style="display:flex; align-items:center; gap:10px;">
            <span style="font-size:1.1rem">🏢</span>
            <span>{{ $tenant['company_name'] }}</span>
            <span class="pill pill-blue">{{ $tenant['subdomain'] }}</span>
            <span class="pill {{ $tenant['status'] === 'active' ? 'pill-green' : 'pill-yellow' }}">{{ $tenant['status'] }}</span>
        </div>
        <span class="mono" style="font-size:0.75rem; color:var(--text-muted);">{{ $tenant['id'] }}</span>
    </div>
    <div class="result-card-body">

        {{-- TENANT META --}}
        <div class="info-grid" style="margin-bottom:1.5rem;">
            <div class="info-item">
                <label>Dibuat</label>
                <div class="value" style="font-size:0.85rem;">{{ $tenant['created_at'] }}</div>
            </div>
            <div class="info-item">
                <label>Jumlah Outlet</label>
                <div class="value blue">{{ count($tenant['outlets']) }} outlet</div>
            </div>
            <div class="info-item">
                <label>Jumlah User</label>
                <div class="value" style="color:var(--accent2)">{{ count($tenant['users']) }} user</div>
            </div>
        </div>

        {{-- OUTLETS TABLE --}}
        <p class="section-title">🏭 Outlets</p>
        <div style="overflow:hidden; border-radius:8px; border:1px solid var(--border); margin-bottom:1.5rem;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Outlet</th>
                        <th>Tipe</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenant['outlets'] as $outlet)
                    <tr>
                        <td class="mono">{{ $outlet['id'] }}</td>
                        <td>{{ $outlet['name'] }}</td>
                        <td><span class="pill pill-blue">{{ $outlet['type'] }}</span></td>
                        <td><span class="pill {{ $outlet['is_active'] ? 'pill-green' : 'pill-yellow' }}">{{ $outlet['is_active'] ? 'active' : 'inactive' }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="text-align:center; color:var(--text-muted); padding:1.5rem;">Tidak ada outlet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- USERS TABLE --}}
        <p class="section-title">👥 Users</p>
        <div style="overflow:hidden; border-radius:8px; border:1px solid var(--border);">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenant['users'] as $user)
                    <tr>
                        <td class="mono">{{ $user['id'] }}</td>
                        <td>{{ $user['name'] }}</td>
                        <td style="color:var(--text-muted);">{{ $user['email'] }}</td>
                        <td>
                            <span class="pill {{ $user['role'] === 'owner' ? 'pill-purple' : ($user['role'] === 'manager' ? 'pill-blue' : 'pill-yellow') }}">
                                {{ $user['role'] }}
                            </span>
                        </td>
                        <td><span class="pill {{ $user['status'] === 'active' ? 'pill-green' : 'pill-yellow' }}">{{ $user['status'] }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" style="text-align:center; color:var(--text-muted); padding:1.5rem;">Tidak ada user</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
</div>
@endforeach

@endif

<div class="actions">
    <a href="/register" class="btn btn-primary">➕ Register Tenant Baru</a>
    <a href="/tenant" class="btn btn-secondary">🔄 Refresh</a>
</div>

@endsection
