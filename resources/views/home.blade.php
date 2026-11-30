@extends('layouts.app')

@section('title', 'TollMate — hitung estimasi biaya tol se-Pulau Jawa')

@php
    $locationGroups = $locations->groupBy(fn ($location) => $location->province ?: 'Lainnya')->sortKeys();
@endphp

@section('content')
<section class="hero wrap">
    <div class="hero-copy">
        <div class="eyebrow"><span class="live-dot"></span> ESTIMASI TARIF TOL · PULAU JAWA</div>
        <h1>Hitung biaya tol<br><span>sebelum<br class="mobile-title-break">berangkat.</span></h1>
        <p class="hero-intro">Pilih gerbang masuk dan tujuan. Lihat ruas yang dilewati, tarif per transaksi, dan perkiraan saldo yang perlu disiapkan.</p>
        <a class="text-link" href="#kalkulator">Mulai hitung <span>↓</span></a>
        <div class="hero-stats" aria-label="Cakupan data">
            <div><strong>{{ number_format($stats['roads'], 0, ',', '.') }}</strong><span>ruas tol</span></div>
            <div><strong>{{ number_format($stats['gates'], 0, ',', '.') }}</strong><span>gerbang</span></div>
            <div><strong>{{ number_format($stats['connections'], 0, ',', '.') }}</strong><span>pasangan tarif</span></div>
        </div>
        <p class="hero-source-note"><span aria-hidden="true">↗</span> Tarif ditelusuri ke publikasi BPJT</p>
    </div>
    <div class="hero-art" aria-label="Contoh rute Jakarta ke Waru dengan 13 transaksi gerbang" role="img">
        <div class="route-preview-head"><span>CONTOH PERJALANAN</span><span>GOLONGAN I</span></div>
        <div class="route-preview-route">
            <svg viewBox="0 0 560 250" fill="none" aria-hidden="true">
                <path class="route-map-secondary" d="M36 193C121 190 125 93 207 103S301 207 378 147 438 57 524 51"/>
                <path class="route-map-main" d="M36 193C121 190 125 93 207 103S301 207 378 147 438 57 524 51"/>
                <circle cx="36" cy="193" r="9" class="route-map-origin"/><circle cx="524" cy="51" r="9" class="route-map-destination"/>
                <circle cx="207" cy="103" r="5" class="route-map-stop"/><circle cx="378" cy="147" r="5" class="route-map-stop"/>
            </svg>
            <span class="route-city route-city-start">JAKARTA</span>
            <span class="route-city route-city-end">WARU</span>
        </div>
        <div class="route-preview-foot"><span>13 transaksi gerbang</span><strong>Rp 762.500</strong></div>
    </div>
</section>

<section class="calculator-section" id="kalkulator">
    <div class="wrap calculator-wrap">
        <div class="section-heading"><div><div class="eyebrow eyebrow-dark">SEBELUM BERANGKAT</div><h2>Hitung dulu,<br><span>baru melaju.</span></h2></div><p>Pilih titik masuk dan keluar. Kami susun ruas tol yang dilewati beserta tarif resmi tiap transaksi gerbang.</p></div>
        <div class="calculator-card">
            <div class="calculator-top"><div class="card-kicker"><span class="card-kicker-icon">↗</span> KALKULATOR PERJALANAN</div><span class="step-label"><i>01</i> / 01</span></div>
            @if (! $datasetReady)
                <div class="dataset-notice"><span class="notice-symbol">i</span><div><strong>Jaringan perjalanan sedang disiapkan.</strong><p>Hasil kalkulasi hanya tersedia setelah lokasi, gerbang, koneksi, dan tarif dimasukkan admin. Tidak ada angka perkiraan yang ditampilkan sebagai tarif nyata.</p></div></div>
            @endif
            @if ($errors->any()) <div class="form-alert">{{ $errors->first() }}</div> @endif
            <form action="{{ route('routes.calculate') }}" method="POST" class="trip-form" data-route-map="{{ json_encode($routeAvailability) }}">@csrf
                <div class="field field-location">
                    <label for="origin-search">GERBANG ASAL</label>
                    <input class="location-search" id="origin-search" type="search" placeholder="Cari kota atau gerbang..." autocomplete="off" data-location-search="origin">
                    <div class="select-wrap">
                        <span class="field-marker marker-origin"></span>
                        <select id="origin" name="origin_id" required>
                            <option value="">Pilih asal yang tersedia</option>
                            @foreach ($locationGroups as $province => $group)
                                <optgroup label="{{ $province }}">
                                    @foreach ($group as $location)
                                        <option value="{{ $location->id }}" data-search="{{ Str::lower($location->name.' '.$location->province.' '.$location->gates->pluck('road.name')->unique()->join(' ')) }}" @selected(old('origin_id') == $location->id)>{{ $location->name }}{{ $location->province ? ' · '.$location->province : '' }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <span class="select-arrow">⌄</span>
                    </div>
                </div>
                <button class="route-swap" type="button" aria-label="Tukar titik asal dan tujuan" data-route-swap>↔</button>
                <div class="field field-location">
                    <label for="destination-search">GERBANG TUJUAN</label>
                    <input class="location-search" id="destination-search" type="search" placeholder="Cari kota atau gerbang..." autocomplete="off" data-location-search="destination">
                    <div class="select-wrap">
                        <span class="field-marker marker-destination"></span>
                        <select id="destination" name="destination_id" required>
                            <option value="">Pilih asal terlebih dahulu</option>
                            @foreach ($locationGroups as $province => $group)
                                <optgroup label="{{ $province }}">
                                    @foreach ($group as $location)
                                        <option value="{{ $location->id }}" data-search="{{ Str::lower($location->name.' '.$location->province.' '.$location->gates->pluck('road.name')->unique()->join(' ')) }}" @selected(old('destination_id') == $location->id)>{{ $location->name }}{{ $location->province ? ' · '.$location->province : '' }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <span class="select-arrow">⌄</span>
                    </div>
                </div>
                <div class="field field-vehicle"><label for="vehicle">GOLONGAN KENDARAAN</label><div class="select-wrap"><span class="vehicle-icon">▰</span><select id="vehicle" name="vehicle_class_id" required><option value="">Pilih golongan</option>@foreach ($vehicleClasses as $vehicleClass)<option value="{{ $vehicleClass->id }}" @selected(old('vehicle_class_id') == $vehicleClass->id)>Golongan {{ $vehicleClass->code }} — {{ $vehicleClass->description ?: $vehicleClass->name }}</option>@endforeach</select><span class="select-arrow">⌄</span></div></div>
                <div class="field field-balance"><label for="balance">SALDO E-TOLL (OPSIONAL)</label><div class="balance-input"><span>Rp</span><input id="balance" name="balance" type="number" min="0" max="100000000" step="1000" placeholder="mis. 150000" value="{{ old('balance') }}"></div></div>
                <button class="button button-lime calculate-button" type="submit">Cari perjalananku <span>↗</span></button>
            </form>
            <div class="class-legend" aria-label="Keterangan golongan kendaraan">
                @foreach ($vehicleClasses as $vehicleClass)
                    <span><i>{{ $vehicleClass->code }}</i>{{ $vehicleClass->description ?: $vehicleClass->name }}</span>
                @endforeach
            </div>
            <p class="route-availability" data-route-availability aria-live="polite">Pilih gerbang tol asal dan golongan kendaraan. Hanya tujuan dengan tarif aktif yang akan ditampilkan.</p>
            <div class="calculator-foot"><span>✳ Tidak ada motor • Golongan I–V</span><span>Tarif mengikuti tanggal berlakunya</span></div>
        </div>
    </div>
</section>

<section class="how-section wrap" id="cara-kerja">
    <div class="how-intro"><div class="eyebrow">SESEDERHANA ITU</div><h2>Lebih siap<br>di setiap <span>kilometer.</span></h2><p>Informasi yang kamu butuhkan, tanpa tebakan di tengah jalan.</p></div>
    <div class="how-steps">
        <article><span class="step-number">01</span><div><h3>Tentukan arah</h3><p>Pilih lokasi atau gerbang asal dan tujuan, lalu golongan kendaraanmu.</p></div><span class="step-arrow">↗</span></article>
        <article><span class="step-number">02</span><div><h3>Lihat rincian</h3><p>Temukan gerbang yang dilewati dan rincian tarif setiap transaksi ruas.</p></div><span class="step-arrow">↗</span></article>
        <article><span class="step-number">03</span><div><h3>Siapkan saldo</h3><p>Masukkan saldo e-Toll untuk tahu apakah bekalmu cukup.</p></div><span class="step-arrow">↗</span></article>
    </div>
</section>

<section class="data-source-section" id="sumber-data">
    <div class="wrap data-source-inner">
        <div class="data-source-copy">
            <div class="eyebrow">DATASET YANG BISA DIPERIKSA</div>
            <h2>Tarif resmi.<br><span>Bukan tebakan.</span></h2>
            <p>Data tarif diambil dari publikasi tarif jalan tol BPJT Kementerian PUPR. Setiap baris menyimpan pasangan gerbang masuk–keluar, golongan kendaraan, dan tautan ke dokumen sumbernya.</p>
            <a class="text-link" href="https://bpjt.pu.go.id/info-tarif-dan-golongan/" target="_blank" rel="noopener noreferrer">Buka sumber BPJT <span>↗</span></a>
        </div>
        <div class="data-source-grid">
            <article><strong>{{ number_format($stats['roads'], 0, ',', '.') }}</strong><span>ruas tol Pulau Jawa</span><small>Trans Jawa, Jabodetabek, dan ruas non-trans.</small></article>
            <article><strong>{{ number_format($stats['connections'], 0, ',', '.') }}</strong><span>pasangan tarif gerbang</span><small>Termasuk arah balik bila tidak dicantumkan terpisah.</small></article>
            <article><strong>{{ number_format($stats['tariffs'], 0, ',', '.') }}</strong><span>baris tarif golongan</span><small>Lima golongan kendaraan, satu sumber yang sama.</small></article>
        </div>
    </div>
</section>

<section class="closing-strip"><div class="wrap closing-inner"><span>✳</span><p>Mulai perjalanan dengan <em>kepala dingin.</em></p><a href="#kalkulator">Hitung rute <b>↗</b></a></div></section>
@endsection
