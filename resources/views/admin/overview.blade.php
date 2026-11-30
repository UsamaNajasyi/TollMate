@extends('layouts.app')
@section('title', 'Ringkasan dataset — TollMate')
@section('content')
<section class="admin-page wrap">
    <a class="back-link" href="{{ route('home') }}">← Kembali ke TollMate</a>
    <div class="admin-shell">
        @include('admin._sidebar', ['resource' => null])
        <div class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <div class="eyebrow">DATA YANG MENGGERAKKAN KALKULATOR</div>
                    <h1>Ringkasan dataset</h1>
                    <p>Tarif resmi BPJT untuk jaringan tol Pulau Jawa. Setiap baris tarif menyimpan sumbernya.</p>
                </div>
                <a class="button button-dark" href="{{ route('admin.index', 'tariffs') }}">Kelola tarif <span>↗</span></a>
            </div>

            <div class="admin-stats">
                <article><span>Ruas tol</span><strong>{{ number_format($stats['roads'], 0, ',', '.') }}</strong></article>
                <article><span>Lokasi/gerbang kota</span><strong>{{ number_format($stats['locations'], 0, ',', '.') }}</strong></article>
                <article><span>Gerbang tol</span><strong>{{ number_format($stats['gates'], 0, ',', '.') }}</strong></article>
                <article><span>Pasangan tarif</span><strong>{{ number_format($stats['connections'], 0, ',', '.') }}</strong></article>
                <article><span>Baris tarif</span><strong>{{ number_format($stats['tariffs'], 0, ',', '.') }}</strong></article>
                <article><span>Golongan</span><strong>{{ $stats['vehicles'] }}</strong></article>
            </div>

            @if($lastUpdated)
                <p class="admin-updated">Terakhir diperbarui: {{ \Illuminate\Support\Carbon::parse($lastUpdated)->format('d M Y, H:i') }} WIB</p>
            @endif

            <div class="admin-section-head">
                <div><h2>Cakupan ruas</h2><p>{{ $roads->count() }} ruas tol dengan data tarif aktif di kalkulator.</p></div>
            </div>
            <div class="table-scroll">
                <table class="admin-table admin-table-readable">
                    <thead><tr><th>RUAS TOL</th><th>SK TERAKHIR</th><th>GERBANG</th><th>PASANGAN</th><th>SUMBER</th><th></th></tr></thead>
                    <tbody>
                        @foreach($roads as $road)
                            <tr>
                                <td><strong>{{ $road->name }}</strong></td>
                                <td class="admin-muted">{{ Str::after($road->source_note ?? '—', 'SK: ') }}</td>
                                <td>{{ $road->gates_count }}</td>
                                <td>{{ $road->connections_count }}</td>
                                <td><a class="source-link" href="{{ $road->source_note && Str::contains($road->source_note, 'BPJT') ? 'https://bpjt.pu.go.id/info-tarif-dan-golongan/' : '#' }}" target="_blank" rel="noopener noreferrer">BPJT ↗</a></td>
                                <td><a class="admin-edit-link" href="{{ route('admin.index', ['resource' => 'connections']) }}?q={{ urlencode($road->name) }}">Lihat</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
