@extends('test.layout')
@section('title', 'Test Login')

@section('content')
<div class="page-header">
    <h1>🔐 Login Karyawan</h1>
    <p>Simulasi login dengan akun <strong>evan@apexbakery.com</strong> — pastikan sudah menjalankan <a href="/register" style="color:var(--accent2)">Register</a> terlebih dahulu.</p>
</div>

@if($success)

<div class="result-card">
    <div class="result-card-header">
        <span class="status-success">✅ LOGIN BERHASIL</span>
        <span style="color: var(--text-muted); font-weight: 400; margin-left: auto; font-size: 0.8rem;">HTTP 200 OK</span>
    </div>
    <div class="result-card-body">

        {{-- TOKEN --}}
        <p class="section-title">🔑 Sanctum Token (Fresh)</p>
        <div class="token-box">
            <label>
                Bearer Token
                <button class="copy-btn" onclick="copyText('{{ $data['token'] }}', this)">Copy</button>
            </label>
            <div class="token-value">{{ $data['token'] }}</div>
            <div class="token-hint">
                Gunakan di Postman: Header <code style="color:var(--accent2)">Authorization: Bearer {{ $data['token'] }}</code>
            </div>
        </div>

        {{-- COPY-READY HEADER --}}
        <div class="alert alert-info">
            💡 <div>
                <strong>Siap pakai di Postman / curl:</strong><br>
                <code style="font-family:'JetBrains Mono',monospace; font-size:0.8rem; display:block; margin-top:6px; word-break:break-all;">
                    Authorization: Bearer {{ $data['token'] }}
                </code>
            </div>
        </div>

        {{-- USER --}}
        <p class="section-title">👤 Data User Yang Login</p>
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
        <p class="section-title">🏢 Tenant Yang Terikat</p>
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
                <label>Status Tenant</label>
                <div class="value"><span class="pill pill-green">{{ $data['tenant']['status'] }}</span></div>
            </div>
        </div>

        {{-- OUTLET --}}
        @if($data['outlet'])
        <p class="section-title">🏭 Outlet Terikat</p>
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
        @endif

        <div class="actions">
            <a href="/tenant" class="btn btn-primary">📋 Lihat Semua Tenant</a>
            <a href="/login" class="btn btn-secondary">🔄 Generate Token Baru</a>
            <a href="/register" class="btn btn-secondary">⬅ Kembali ke Register</a>
        </div>

    </div>
</div>

@else

<div class="result-card">
    <div class="result-card-header">
        <span class="status-error">❌ LOGIN GAGAL</span>
    </div>
    <div class="result-card-body">
        <div class="alert alert-warn">
            ⚠️ <div>
                <strong>{{ $message }}</strong><br>
                @if(isset($hint))
                <small style="opacity:0.8">{{ $hint }}</small>
                @endif
            </div>
        </div>
        <div class="actions">
            <a href="/register" class="btn btn-primary">➡ Jalankan Register Dulu</a>
            <a href="/login" class="btn btn-secondary">🔄 Coba Login Lagi</a>
        </div>
    </div>
</div>

@endif
@endsection
