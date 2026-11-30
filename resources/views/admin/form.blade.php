@extends('layouts.app')
@section('title', ($record ? 'Edit' : 'Tambah').' '.$definition['title'].' — TollMate')
@section('content')
<section class="admin-page wrap">
    <a class="back-link" href="{{ route('admin.index', $resource) }}">← Kembali ke {{ $definition['title'] }}</a>
    <div class="admin-shell">
        @include('admin._sidebar')
        <div class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <div class="eyebrow">{{ $record ? 'UBAH DATA' : 'DATA BARU' }}</div>
                    <h1>{{ $record ? 'Edit '.$definition['title'] : 'Tambah '.$definition['title'] }}</h1>
                    <p>{{ $record ? 'Perubahan langsung dipakai kalkulator setelah disimpan.' : 'Isi data dengan lengkap agar kalkulator tetap akurat.' }}</p>
                </div>
            </div>

            @if($errors->any())
                <div class="form-alert">
                    <strong>Periksa kembali isian berikut:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="admin-form admin-form-page" method="POST" action="{{ $action }}">
                @csrf
                @if($method !== 'POST') @method($method) @endif
                <div class="admin-form-grid">
                    @foreach($definition['fields'] as $field => $details)
                        @php
                            $value = old($field, $record?->{$field} ?? ($details['default'] ?? null));
                            $comparisonValue = is_bool($value) ? (int) $value : $value;
                            $inputId = 'field-'.$field;
                            $hasOptions = isset($details['options']);
                            $optionCount = $hasOptions ? $fieldOptions[$field]->count() : 0;
                            $inputType = $details['type'] ?? 'text';
                        @endphp
                        <div class="field {{ $inputType === 'textarea' ? 'field-wide' : '' }}">
                            <label for="{{ $inputId }}">{{ $details['label'] }} @if(str_contains($details['rule'], 'required'))<span aria-hidden="true">*</span>@endif</label>
                            @if($hasOptions)
                                @if($optionCount > 40)
                                    <input class="option-filter" type="search" placeholder="Filter pilihan..." data-option-filter="{{ $inputId }}" autocomplete="off">
                                @endif
                                <select id="{{ $inputId }}" name="{{ $field }}" @if(str_contains($details['rule'], 'required')) required @endif>
                                    @if(! str_contains($details['rule'], 'required'))
                                        <option value="">— Pilih {{ Str::lower($details['label']) }} —</option>
                                    @endif
                                    @foreach($fieldOptions[$field] as $optionValue => $optionLabel)
                                        <option value="{{ $optionValue }}" @selected((string) $comparisonValue === (string) $optionValue)>{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            @elseif($inputType === 'textarea')
                                <textarea id="{{ $inputId }}" name="{{ $field }}" rows="4" @if(str_contains($details['rule'], 'required')) required @endif>{{ $value }}</textarea>
                            @elseif($field === 'password')
                                <input id="{{ $inputId }}" name="{{ $field }}" type="password" autocomplete="new-password" placeholder="{{ $record ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}" @if(! $record) required @endif>
                            @else
                                <input id="{{ $inputId }}" name="{{ $field }}" type="{{ $inputType }}" value="{{ $value }}" @if($inputType === 'number') step="any" @endif @if(str_contains($details['rule'], 'required')) required @endif>
                            @endif
                            @error($field)<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
                <div class="admin-form-actions">
                    <button class="button button-dark" type="submit">{{ $record ? 'Simpan perubahan' : 'Tambahkan data' }} <span>↗</span></button>
                    <a class="button button-quiet" href="{{ route('admin.index', $resource) }}">Batal</a>
                </div>
            </form>

            @if($record)
                <div class="admin-danger-zone">
                    <div><strong>Hapus data ini</strong><p>Data yang masih dipakai oleh tabel lain tidak dapat dihapus.</p></div>
                    <form method="POST" action="{{ route('admin.destroy', [$resource, $record->getKey()]) }}" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="delete-button" type="submit">Hapus permanen</button></form>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
