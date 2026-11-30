@extends('layouts.app')
@section('title', 'Rincian perjalanan — TollMate')
@section('content')
@php
    $roadCount = count(array_unique(array_column($result['legs'], 'road')));
    $gateCount = count($result['legs']) + 1;
@endphp
<section class="result-page wrap">
    <a class="back-link" href="{{ route('home') }}#kalkulator">← Ubah perjalanan</a>
    <div class="result-heading"><div class="eyebrow">RUTE YANG KAMU CARI</div><h1>{{ $result['origin'] }} <span>→</span> {{ $result['destination'] }}</h1><p>{{ $result['vehicle'] }} · {{ $roadCount }} ruas tol · {{ count($result['legs']) }} transaksi gerbang @if($result['distance'] !== null) · {{ number_format($result['distance'], 1, ',', '.') }} km @endif</p></div>
    @if ($result['is_demo']) <div class="demo-banner"><strong>Dataset demonstrasi</strong><span>Rincian bertanda demo bukan tarif resmi. Periksa sumber sebelum menjadikan angka ini acuan perjalanan.</span></div> @endif
    <div class="result-summary">
        <article><span>Estimasi total tol</span><strong>Rp {{ number_format($result['total'], 0, ',', '.') }}</strong></article>
        <article><span>Transaksi gerbang</span><strong>{{ count($result['legs']) }}×</strong></article>
        <article><span>Ruas dilalui</span><strong>{{ $roadCount }}</strong></article>
        <article><span>Gerbang tersentuh</span><strong>± {{ $gateCount }}</strong></article>
    </div>
    <div class="result-grid">
        <div class="journey-card">
            <div class="journey-title"><span>RINCIAN JALAN</span><span>{{ count($result['legs']) }} TRANSAKSI</span></div>
            <div class="journey-list">
                @foreach ($result['legs'] as $index => $leg)
                    <article class="journey-leg">
                        <div class="leg-marker"><span>{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span></div>
                        <div class="leg-info">
                            <span>{{ $leg['road'] }} @if($leg['is_demo'])<i class="demo-chip">DEMO</i>@endif</span>
                            <strong>{{ $leg['entry'] }} <b>→</b> {{ $leg['exit'] }}</strong>
                            @if($leg['distance'])<small>{{ number_format($leg['distance'], 1, ',', '.') }} km</small>@endif
                            @if($leg['source_url'])<a class="source-link" href="{{ $leg['source_url'] }}" target="_blank" rel="noopener noreferrer">Sumber tarif ↗</a>@endif
                        </div>
                        <strong class="leg-price">Rp {{ number_format($leg['fare'], 0, ',', '.') }}</strong>
                    </article>
                @endforeach
            </div>
            <div class="journey-total"><span>ESTIMASI TOTAL TOL</span><strong>Rp {{ number_format($result['total'], 0, ',', '.') }}</strong></div>
            <p class="journey-note">Satu baris adalah satu transaksi gerbang. Pada beberapa ruas, satu perjalanan terdiri dari dua transaksi karena ada sistem terbuka dan tertutup.</p>
        </div>
        <aside class="balance-card">
            <div class="balance-card-top">✳ <span>BEKAL PERJALANAN</span></div>
            <h2>Saldo e-Toll</h2>
            @if($balance !== null)
                <div class="balance-math">
                    <div><span>Saldo awal</span><strong>Rp {{ number_format($balance, 0, ',', '.') }}</strong></div>
                    <div><span>Estimasi biaya</span><strong>− Rp {{ number_format($result['total'], 0, ',', '.') }}</strong></div>
                    <div class="balance-remain"><span>{{ $balance >= $result['total'] ? 'Sisa saldo' : 'Kurang sekitar' }}</span><strong>Rp {{ number_format(abs($balance - $result['total']), 0, ',', '.') }}</strong></div>
                </div>
                <p class="balance-verdict {{ $balance >= $result['total'] ? 'is-enough' : 'is-short' }}">{{ $balance >= $result['total'] ? '✓ Saldo kamu cukup untuk estimasi ini.' : '↗ Tambah saldo sebelum berangkat.' }}</p>
            @else
                <p class="balance-empty">Masukkan saldo awal saat menghitung untuk melihat perkiraan saldo setelah perjalanan.</p>
            @endif
            <div class="result-caption">Perhitungan mengikuti tarif aktif di dataset saat ini. Sumber utama: publikasi tarif BPJT Kementerian PUPR.</div>
        </aside>
    </div>
    @if(count($alternatives) > 1)
        <section class="alternatives-section">
            <div class="eyebrow">LEBIH DARI SATU CARA</div>
            <h2>Pilih jalan yang <span>pas.</span></h2>
            <p>Alternatif dihitung dari koneksi gerbang aktif. Urutan mengutamakan estimasi biaya terendah.</p>
            <div class="alternatives-grid">
                @foreach($alternatives as $index => $alternative)
                    <article class="alternative-card {{ $index === 0 ? 'alternative-best' : '' }}">
                        <div class="alternative-label">{{ $index === 0 ? 'BIAYA TERENDAH' : 'ALTERNATIF '.str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</div>
                        <strong class="alternative-price">Rp {{ number_format($alternative['total'], 0, ',', '.') }}</strong>
                        @if($index > 0)<div class="alternative-difference">+ Rp {{ number_format($alternative['total'] - $alternatives[0]['total'], 0, ',', '.') }} dari yang termurah</div>@endif
                        <div class="alternative-meta">{{ count($alternative['legs']) }} transaksi <span>·</span> {{ count(array_unique(array_column($alternative['legs'], 'road'))) }} ruas @if($alternative['distance'] !== null)<span>·</span> {{ number_format($alternative['distance'], 1, ',', '.') }} km @endif</div>
                        <div class="alternative-roads">{{ implode(' · ', array_unique(array_column($alternative['legs'], 'road'))) }}</div>
                        @if($alternative['is_demo'])<span class="demo-chip">DATA DEMO</span>@endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</section>
@endsection
