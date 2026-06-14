@extends('test.layout')
@section('title', 'Test Add Product')

@section('content')
<div class="page-header">
    <h1>📦 Test Add Product + Auto Inventory</h1>
    <p>Simulasi penambahan produk baru — sistem otomatis membuat kartu stok di semua outlet tenant.</p>
</div>

@if($success)

<div class="result-card">
    <div class="result-card-header">
        <span class="status-success">✅ PRODUK BERHASIL DIBUAT</span>
        <span style="color:var(--text-muted); font-weight:400; margin-left:auto; font-size:0.8rem;">HTTP 201 Created</span>
    </div>
    <div class="result-card-body">

        {{-- TENANT CONTEXT --}}
        <div class="alert alert-info" style="margin-bottom:1.5rem;">
            🏢 <div>
                Produk dibuat untuk tenant: <strong>{{ $user->tenant->company_name }}</strong>
                <span class="pill pill-blue" style="margin-left:6px;">{{ $user->tenant->subdomain }}</span>
                &nbsp;|&nbsp; Login sebagai: <strong>{{ $user->name }}</strong>
                <span class="pill pill-purple" style="margin-left:6px;">{{ $user->role }}</span>
            </div>
        </div>

        {{-- PRODUCT DATA --}}
        <p class="section-title">📦 Data Produk</p>
        <div class="info-grid">
            <div class="info-item">
                <label>ID</label>
                <div class="value mono">{{ $product->id }}</div>
            </div>
            <div class="info-item">
                <label>SKU</label>
                <div class="value mono" style="color:var(--yellow)">{{ $product->sku }}</div>
            </div>
            <div class="info-item">
                <label>Nama Produk</label>
                <div class="value">{{ $product->name }}</div>
            </div>
            <div class="info-item">
                <label>Kategori</label>
                <div class="value"><span class="pill pill-blue">{{ $product->category }}</span></div>
            </div>
            <div class="info-item">
                <label>Satuan</label>
                <div class="value">{{ $product->unit }}</div>
            </div>
            <div class="info-item">
                <label>Status</label>
                <div class="value"><span class="pill {{ $product->is_active ? 'pill-green' : 'pill-yellow' }}">{{ $product->is_active ? 'Aktif' : 'Non-aktif' }}</span></div>
            </div>
        </div>

        {{-- PRICING --}}
        <p class="section-title">💰 Harga & Margin</p>
        <div class="info-grid">
            <div class="info-item">
                <label>Harga Pokok (HPP)</label>
                <div class="value">Rp {{ number_format($product->base_price, 0, ',', '.') }}</div>
            </div>
            <div class="info-item">
                <label>Harga Jual</label>
                <div class="value green">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</div>
            </div>
            <div class="info-item">
                <label>Keuntungan / Unit</label>
                <div class="value green">Rp {{ number_format($product->profit_per_unit, 0, ',', '.') }}</div>
            </div>
            <div class="info-item">
                <label>Margin</label>
                <div class="value" style="color:var(--yellow)">{{ $product->margin_percent }}%</div>
            </div>
        </div>

        {{-- AUTO INVENTORY --}}
        <p class="section-title">
            🏭 Inventori Otomatis Terbuat
            <span style="color:var(--green); font-weight:700; margin-left:8px;">
                {{ $product->inventories->count() }} outlet terdeteksi
            </span>
        </p>

        <div class="alert alert-info" style="margin-bottom:1rem;">
            ⚡ <div>
                <strong>Otomasi Berhasil!</strong> Saat produk disimpan, event <code>created</code>
                di <code>Product::booted()</code> otomatis membuat <strong>{{ $product->inventories->count() }} kartu stok</strong>
                di semua outlet tenant — tanpa kode tambahan di controller.
            </div>
        </div>

        <div style="overflow:hidden; border-radius:8px; border:1px solid var(--border); margin-bottom:1.5rem;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Inventory ID</th>
                        <th>Outlet</th>
                        <th>Tipe Outlet</th>
                        <th>Stok Awal</th>
                        <th>Min. Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($product->inventories as $inv)
                    <tr>
                        <td class="mono">{{ $inv->id }}</td>
                        <td>{{ $inv->outlet->name ?? '-' }}</td>
                        <td>
                            <span class="pill {{ ($inv->outlet->type ?? '') === 'warehouse' ? 'pill-blue' : 'pill-purple' }}">
                                {{ $inv->outlet->type ?? '-' }}
                            </span>
                        </td>
                        <td style="text-align:center; font-weight:700;">{{ $inv->stock }}</td>
                        <td style="text-align:center;">{{ $inv->minimum_stock }}</td>
                        <td>
                            @if($inv->stock <= 0)
                                <span class="pill" style="background:#450a0a; color:#f87171;">Out of Stock</span>
                            @elseif($inv->stock <= $inv->minimum_stock)
                                <span class="pill pill-yellow">Low Stock</span>
                            @else
                                <span class="pill pill-green">OK</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center; color:var(--text-muted); padding:2rem;">
                            Tidak ada outlet. Tambahkan outlet terlebih dahulu.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="actions">
            <a href="/add-product" class="btn btn-primary">🔄 Test Ulang (Reset & Buat Baru)</a>
            <a href="/tenant" class="btn btn-secondary">📋 Lihat Data Tenant</a>
            <a href="/register" class="btn btn-secondary">⬅ Register Tenant Baru</a>
        </div>

    </div>
</div>

@else

<div class="result-card">
    <div class="result-card-header">
        <span class="status-error">❌ GAGAL</span>
    </div>
    <div class="result-card-body">
        <div class="alert alert-warn">
            ⚠️ <div>
                <strong>{{ $message }}</strong><br>
                @if(isset($hint))
                <a href="{{ $hint }}" style="color:var(--accent2)">{{ $hint }}</a>
                @endif
            </div>
        </div>
        <div class="actions">
            <a href="/register" class="btn btn-primary">➡ Register Tenant Dulu</a>
        </div>
    </div>
</div>

@endif
@endsection
