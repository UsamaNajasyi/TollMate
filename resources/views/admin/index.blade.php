@extends('layouts.app')
@section('title', $definition['title'].' — TollMate')
@section('content')
@php
    $visibleFields = collect($definition['fields'])->reject(fn ($field, $key) => $key === 'password');
@endphp
<section class="admin-page wrap">
    <a class="back-link" href="{{ route('home') }}">← Kembali ke TollMate</a>
    <div class="admin-shell">
        @include('admin._sidebar')
        <div class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <div class="eyebrow">DATA YANG MENGGERAKKAN KALKULATOR</div>
                    <h1>{{ $definition['title'] }}</h1>
                    <p>{{ number_format($records->total(), 0, ',', '.') }} data ditemukan. Tarif demonstrasi selalu ditandai.</p>
                </div>
                <a class="button button-dark" href="{{ route('admin.create', $resource) }}">Tambah data <span>↗</span></a>
            </div>

            @if(session('status'))<div class="admin-notice">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="form-alert">{{ $errors->first() }}</div>@endif

            <form class="admin-filter" method="GET" action="{{ route('admin.index', $resource) }}">
                <div class="admin-filter-search">
                    <label class="sr-only" for="admin-q">Cari data</label>
                    <input id="admin-q" type="search" name="q" value="{{ $search }}" placeholder="Cari nama, gerbang, atau tarif...">
                </div>
                @if(in_array($resource, ['connections', 'toll-gates', 'tariffs'], true))
                    <select name="road" aria-label="Filter ruas tol">
                        <option value="">Semua ruas</option>
                        @foreach($filterRoads as $id => $name)
                            <option value="{{ $id }}" @selected($filters['road'] === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                @endif
                @if($resource === 'tariffs')
                    <select name="class" aria-label="Filter golongan">
                        <option value="">Semua golongan</option>
                        @foreach($filterClasses as $id => $name)
                            <option value="{{ $id }}" @selected($filters['class'] === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                @endif
                @if(in_array($resource, ['toll-roads', 'tariffs'], true))
                    <select name="demo" aria-label="Filter status data">
                        <option value="">Semua status</option>
                        <option value="0" @selected($filters['demo'] === '0')>Data resmi</option>
                        <option value="1" @selected($filters['demo'] === '1')>Data demo</option>
                    </select>
                @endif
                <select name="sort" aria-label="Urutkan">
                    @foreach($definition['sortable'] as $sortable)
                        <option value="{{ $sortable }}" @selected($sort === $sortable)>{{ $sortable === 'id' ? 'ID' : ($definition['fields'][$sortable]['label'] ?? Str::headline($sortable)) }}</option>
                    @endforeach
                </select>
                <select name="direction" aria-label="Arah urutan">
                    <option value="desc" @selected($direction === 'desc')>Terbaru/terbesar</option>
                    <option value="asc" @selected($direction === 'asc')>Terlama/terkecil</option>
                </select>
                <button class="button button-dark" type="submit">Terapkan</button>
                <a class="admin-reset" href="{{ route('admin.index', $resource) }}">Reset</a>
            </form>

            <div class="table-scroll">
                <table class="admin-table admin-table-readable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            @foreach($visibleFields as $field => $details)
                                <th>{{ $details['label'] }}</th>
                            @endforeach
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                            <tr>
                                <td class="admin-muted">#{{ $record->id }}</td>
                                @foreach($visibleFields as $field => $details)
                                    @php
                                        $value = $record->{$field};
                                        if ($field === 'amount') {
                                            $display = 'Rp '.number_format((int) $value, 0, ',', '.');
                                        } elseif (in_array($field, ['valid_from', 'valid_until'], true)) {
                                            $display = $value ? $value->format('d/m/Y') : null;
                                        } elseif (isset($details['options'])) {
                                            $display = $fieldOptions[$field][$value] ?? $value;
                                        } else {
                                            $display = $value;
                                        }
                                    @endphp
                                    <td @class(['admin-muted' => $value === null || $value === ''])>
                                        @if($value === null || $value === '')
                                            —
                                        @elseif(($details['type'] ?? null) === 'textarea')
                                            {{ Str::limit((string) $display, 100) }}
                                        @elseif($field === 'is_demo')
                                            <span class="status-pill {{ $value ? 'is-demo' : 'is-verified' }}">{{ $display }}</span>
                                        @else
                                            {{ $display }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="admin-row-actions">
                                    <a class="admin-edit-link" href="{{ route('admin.edit', [$resource, $record->id]) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.destroy', [$resource, $record->id]) }}" onsubmit="return confirm('Hapus data ini? Data yang masih dipakai mungkin tidak dapat dihapus.')">@csrf @method('DELETE')<button class="delete-button" type="submit">Hapus</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $visibleFields->count() + 2 }}" class="admin-empty">Belum ada data yang cocok. Coba ubah kata kunci atau tambahkan data baru.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $records->links() }}</div>
        </div>
    </div>
</section>
@endsection
