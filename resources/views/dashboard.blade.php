@extends('layouts.app')
@section('title', 'Perjalanan saya — TollMate')
@section('content')
<section class="dashboard-page wrap">
    <div class="dashboard-top">
        <div>
            <div class="eyebrow">CATATAN PERJALANANMU</div>
            <h1>Halo, {{ auth()->user()->name }}.</h1>
            <p>Rute yang pernah kamu hitung, tersimpan rapi di sini.</p>
        </div>
        <a class="button button-dark" href="{{ route('home') }}#kalkulator">Hitung perjalanan <span>↗</span></a>
    </div>

    <div class="dashboard-stats">
        <article><span>Perjalanan dihitung</span><strong>{{ number_format($stats['trips'], 0, ',', '.') }}</strong></article>
        <article><span>Total estimasi tol</span><strong>Rp {{ number_format($stats['total'], 0, ',', '.') }}</strong></article>
        <article><span>Terakhir dihitung</span><strong>{{ $stats['last'] ? \Illuminate\Support\Carbon::parse($stats['last'])->translatedFormat('d M Y') : '—' }}</strong></article>
    </div>

    <div class="history-card">
        <div class="history-head">
            <h2>Riwayat pencarian</h2>
            <form class="history-filter" method="GET" action="{{ route('dashboard') }}">
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari kota atau gerbang..." aria-label="Cari riwayat">
                <select name="vehicle_class_id" aria-label="Filter golongan kendaraan">
                    <option value="">Semua golongan</option>
                    @foreach($vehicleClasses as $vehicleClass)
                        <option value="{{ $vehicleClass->id }}" @selected($vehicleClassId === $vehicleClass->id)>{{ $vehicleClass->name }}</option>
                    @endforeach
                </select>
                <button class="button button-dark" type="submit">Filter</button>
            </form>
        </div>
        @if(session('status'))<div class="admin-notice">{{ session('status') }}</div>@endif
        @if($histories->isEmpty())
            <div class="history-empty">Belum ada perjalanan yang dicatat. <a href="{{ route('home') }}#kalkulator">Yuk hitung rute pertamamu →</a></div>
        @else
            <div class="table-scroll">
                <table class="history-table">
                    <thead><tr><th>PERJALANAN</th><th>KENDARAAN</th><th>ESTIMASI TOL</th><th>SALDO SAAT ITU</th><th>WAKTU</th><th></th></tr></thead>
                    <tbody>
                        @foreach($histories as $history)
                            <tr>
                                <td><strong>{{ $history->origin->name }} → {{ $history->destination->name }}</strong></td>
                                <td>{{ $history->vehicleClass->name }}</td>
                                <td>Rp {{ number_format($history->total_fare, 0, ',', '.') }}</td>
                                <td>{{ $history->balance !== null ? 'Rp '.number_format($history->balance, 0, ',', '.') : '—' }}</td>
                                <td>{{ $history->created_at->format('d M Y, H:i') }}</td>
                                <td class="history-actions">
                                    <a href="{{ route('history.show', $history) }}">Lihat</a>
                                    <form method="POST" action="{{ route('history.destroy', $history) }}" onsubmit="return confirm('Hapus catatan perjalanan ini?')">@csrf @method('DELETE')<button class="delete-button" type="submit">Hapus</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $histories->links() }}</div>
        @endif
    </div>
</section>
@endsection
