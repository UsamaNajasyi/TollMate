@extends('layouts.app')
@section('title', 'Detail perjalanan — TollMate')
@section('content')
@php
    $legs = $snapshot['legs'] ?? [];
    $total = (int) ($snapshot['total'] ?? $history->total_fare);
    $roadCount = count(array_unique(array_column($legs, 'road')));
@endphp
<section class="result-page wrap">
    <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke perjalanan saya</a>
    <div class="result-heading">
        <div class="eyebrow">CATATAN {{ $history->created_at->format('d M Y, H:i') }}</div>
        <h1>{{ $history->origin->name }} <span>→</span> {{ $history->destination->name }}</h1>
        <p>{{ $history->vehicleClass->name }} · {{ $roadCount }} ruas tol · {{ count($legs) }} transaksi gerbang</p>
    </div>
    <div class="result-summary">
        <article><span>Estimasi total tol</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></article>
        <article><span>Transaksi gerbang</span><strong>{{ count($legs) }}×</strong></article>
        <article><span>Saldo saat itu</span><strong>{{ $history->balance !== null ? 'Rp '.number_format($history->balance, 0, ',', '.') : '—' }}</strong></article>
        <article><span>Golongan</span><strong>{{ $history->vehicleClass->code }}</strong></article>
    </div>
    <div class="result-grid">
        <div class="journey-card">
            <div class="journey-title"><span>RINCIAN YANG TERSIMPAN</span><span>{{ count($legs) }} TRANSAKSI</span></div>
            <div class="journey-list">
                @forelse ($legs as $index => $leg)
                    <article class="journey-leg">
                        <div class="leg-marker"><span>{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span></div>
                        <div class="leg-info">
                            <span>{{ $leg['road'] ?? 'Ruas tol' }}</span>
                            <strong>{{ $leg['entry'] ?? '—' }} <b>→</b> {{ $leg['exit'] ?? '—' }}</strong>
                            @if(! empty($leg['source_url']))<a class="source-link" href="{{ $leg['source_url'] }}" target="_blank" rel="noopener noreferrer">Sumber tarif ↗</a>@endif
                        </div>
                        <strong class="leg-price">Rp {{ number_format((int) ($leg['fare'] ?? 0), 0, ',', '.') }}</strong>
                    </article>
                @empty
                    <p class="balance-empty">Rincian rute tidak tersimpan pada catatan lama ini.</p>
                @endforelse
            </div>
            <div class="journey-total"><span>ESTIMASI TOTAL TOL</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
        </div>
        <aside class="balance-card">
            <div class="balance-card-top">✳ <span>CATATAN TERSIMPAN</span></div>
            <h2>Perjalanan ini</h2>
            @if($history->balance !== null)
                <div class="balance-math">
                    <div><span>Saldo saat itu</span><strong>Rp {{ number_format($history->balance, 0, ',', '.') }}</strong></div>
                    <div><span>Estimasi biaya</span><strong>− Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
                    <div class="balance-remain"><span>{{ $history->balance >= $total ? 'Sisa saldo' : 'Kurang sekitar' }}</span><strong>Rp {{ number_format(abs($history->balance - $total), 0, ',', '.') }}</strong></div>
                </div>
            @else
                <p class="balance-empty">Saldo tidak diisi saat pencarian ini dibuat.</p>
            @endif
            <div class="result-caption">Angka ini adalah snapshot saat pencarian dibuat, bukan tarif yang berlaku hari ini.</div>
            <form method="POST" action="{{ route('history.destroy', $history) }}" onsubmit="return confirm('Hapus catatan perjalanan ini?')" class="history-detail-actions">@csrf @method('DELETE')<button class="delete-button" type="submit">Hapus catatan ini</button></form>
        </aside>
    </div>
</section>
@endsection
