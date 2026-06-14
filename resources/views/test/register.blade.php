@extends('test.layout')
@section('title', 'Test Register')

@section('content')
<div class="page-header">
    <h1>🏢 Register Tenant Baru</h1>
    <p>Simulasi registrasi bisnis baru — data lama otomatis di-reset setiap kali halaman ini diakses.</p>
</div>

@if($success)

{{-- STATUS --}}
<div class="result-card">
    <div class="result-card-header">
        <span class="status-success">✅ REGISTRASI BERHASIL</span>
        <span style="color: var(--text-muted); font-weight: 400; margin-left: auto; font-size: 0.8rem;">HTTP 201 Created</span>
    </div>
    <div class="result-card-body">

        {{-- TOKEN --}}
        <p class="section-title">🔑 Sanctum Token</p>
        <div class="token-box">
            <label>
                Bearer Token
                <button class="copy-btn" onclick="copyText('{{ $data['token'] }}', this)">Copy</button>
            </label>
            <div class="token-value">{{ $data['token'] }}</div>
            <div class="token-hint">Gunakan token ini di header: <code style="color:var(--accent2)">Authorization: Bearer {token}</code></div>
        </div>

        {{-- USER --}}
        <p class="section-title">👤 Data Owner</p>
        <div class="info-grid">
            <div class="info-item">
                <label>ID</label>
                <div class="value mono">{{ $data['user']['id'] }}</div>
            </div>
            <div class="info-item">
                <label>Nama</label>
                <div class="value">{{ $data['user']['name'] }}</div>
            </div>
            <div class="info-item">
                <label>Email</label>
                <div class="value">{{ $data['user']['email'] }}</div>
            </div>
            <div class="info-item">
                <label>Role</label>
                <div class="value"><span class="pill pill-purple">{{ $data['user']['role'] }}</span></div>
            </div>
            <div class="info-item">
                <label>Status</label>
                <div class="value"><span class="pill pill-green">{{ $data['user']['status'] }}</span></div>
            </div>
        </div>

        {{-- TENANT --}}
        <p class="section-title">🏢 Data Tenant</p>
        <div class="info-grid">
            <div class="info-item">
                <label>Tenant ID (UUID)</label>
                <div class="value mono">{{ $data['tenant']['id'] }}</div>
            </div>
            <div class="info-item">
                <label>Nama Perusahaan</label>
                <div class="value">{{ $data['tenant']['company_name'] }}</div>
            </div>
            <div class="info-item">
                <label>Subdomain</label>
                <div class="value blue">{{ $data['tenant']['subdomain'] }}</div>
            </div>
            <div class="info-item">
                <label>Status</label>
                <div class="value"><span class="pill pill-green">{{ $data['tenant']['status'] }}</span></div>
            </div>
        </div>

        {{-- OUTLET --}}
        <p class="section-title">🏭 Outlet Default (Gudang Utama)</p>
        <div class="info-grid">
            <div class="info-item">
                <label>Outlet ID</label>
                <div class="value mono">{{ $data['outlet']['id'] }}</div>
            </div>
            <div class="info-item">
                <label>Nama Outlet</label>
                <div class="value">{{ $data['outlet']['name'] }}</div>
            </div>
            <div class="info-item">
                <label>Tipe</label>
                <div class="value"><span class="pill pill-blue">{{ $data['outlet']['type'] }}</span></div>
            </div>
        </div>

        {{-- ACTIONS --}}
        <div class="actions">
            <a href="/login" class="btn btn-primary">➡ Test Login Sekarang</a>
            <a href="/tenant" class="btn btn-secondary">📋 Lihat Semua Tenant</a>
            <a href="/register" class="btn btn-secondary">🔄 Register Ulang (Reset)</a>
        </div>

    </div>
</div>

@else

{{-- ERROR --}}
<div class="result-card">
    <div class="result-card-header">
        <span class="status-error">❌ REGISTRASI GAGAL</span>
    </div>
    <div class="result-card-body">
        <div class="alert alert-warn">
            ⚠️ <div>
                <strong>Error:</strong> {{ $error }}<br>
                <small style="opacity:0.8">File: {{ $file }} — Line: {{ $line }}</small>
            </div>
        </div>
        <div class="actions">
            <a href="/register" class="btn btn-primary">🔄 Coba Lagi</a>
        </div>
    </div>
</div>

@endif
@endsection
