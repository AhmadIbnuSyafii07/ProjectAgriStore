@extends('layouts.layouts_admin.admin')

@section('title', 'Kelola Toko')
@section('page_title', 'Kelola Toko / Verifikasi Vendor')
@section('subtitle', 'Selamat datang di Panel Manajemen Toko')

@section('content')
@php
    $kartu = [
        ['total',    'Total Toko Terdaftar',     'store', 'c-total',    'M0,32 C25,30 45,22 70,18 C85,15 95,12 100,10'],
        ['aktif',    'Toko Aktif Terverifikasi', 'check', 'c-aktif',    'M0,34 C30,32 50,26 75,20 C88,16 95,14 100,12'],
        ['menunggu', 'Menunggu Verifikasi',      'clock', 'c-menunggu', 'M0,35 C35,34 55,28 75,22 C88,18 95,19 100,18'],
        ['ditolak',  'Ditolak / Dibekukan',      'x',     'c-ditolak',  'M0,35 C30,35 55,24 75,22 C88,21 95,24 100,25'],
    ];
@endphp

<div class="toko-page v3-toko-page" style="display: block;">

    {{-- ================= KONTEN UTAMA (FULL WIDTH) ================= --}}
    <div class="toko-main" style="width: 100%; max-width: 100%;">
        @if (session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        {{-- 4 Kartu Ringkasan Gradasi + Sparkline --}}
        <section class="mini-stats v3-toko-stats">
            @foreach ($kartu as [$key, $label, $icon, $class, $sparkPath])
                <div class="mini-stat v3-toko-stat {{ $class }}">
                    <div class="v3-ts-top">
                        <small>{{ $label }}</small>
                        <span class="mini-icon"><x-admin.icon :name="$icon" :size="14" /></span>
                    </div>
                    <div class="v3-ts-bot">
                        <strong>{{ $ringkasan[$key] }}</strong>
                        <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ts-spark">
                            <path d="{{ $sparkPath }} L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                            <path d="{{ $sparkPath }}" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                        </svg>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Tabel Daftar Toko --}}
        <section class="card v3-card">
            <div class="table-head">
                <h2 class="card-title">Daftar Toko Menunggu Verifikasi &amp; Toko Aktif</h2>
                @if ($editToko)
                    <a href="{{ route('admin.toko', ['tambah' => 1]) }}" class="btn add v3-btn-add">
                        <x-admin.icon name="plus" :size="13" /> Tambah Toko
                    </a>
                @else
                    <button type="button" class="btn add v3-btn-add" onclick="bukaModalToko()">
                        <x-admin.icon name="plus" :size="13" /> Tambah Toko
                    </button>
                @endif
            </div>

            <form method="GET" action="{{ route('admin.toko') }}" class="filters v3-filters">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari...">
                <select name="status" onchange="this.form.submit()">
                    <option value="">Semua</option>
                    @foreach (\App\Models\Toko::STATUS as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>

            <table class="table tbl-toko">
                <thead>
                    <tr>
                        <th>Profil Toko</th>
                        <th>Pemilik &amp; Kontak</th>
                        <th>Wilayah</th>
                        <th>Tanggal Daftar</th>
                        <th>Berkas</th>
                        <th>Aksi Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $t)
                        <tr>
                            <td>
                                <strong>{{ $daftar->firstItem() + $loop->index }}. {{ $t->nama_toko }}</strong>
                                <span class="pill s-{{ $t->status }}"><i class="st-dot"></i>{{ $t->status_label }}</span>
                            </td>
                            <td>
                                {{ $t->nama_pemilik }}
                                <span class="sub">{{ $t->email ?: '-' }}</span>
                            </td>
                            <td>{{ $t->wilayah }}</td>
                            <td>{{ $t->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                            <td>{{ $t->berkas ?: '-' }}</td>
                            <td>
                                <div class="act">
                                    {{-- Detail (modal) --}}
                                    <button type="button" class="btn detail" onclick="document.getElementById('detail-{{ $t->id }}').showModal()">
                                        Detail
                                    </button>

                                    {{-- Setujui: tampil jika belum aktif --}}
                                    @if ($t->status !== 'aktif')
                                        <form method="POST" action="{{ route('admin.toko.setujui', $t) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn approve">Setujui</button>
                                        </form>
                                    @endif

                                    {{-- Tolak: tampil jika masih menunggu --}}
                                    @if ($t->status === 'menunggu')
                                        <form method="POST" action="{{ route('admin.toko.tolak', $t) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn tolak">Tolak</button>
                                        </form>
                                    @endif

                                    <a href="{{ route('admin.toko', ['edit' => $t->id] + request()->only('q', 'status', 'page')) }}" class="btn edit">
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('admin.toko.destroy', $t) }}"
                                          onsubmit="return confirm(@js('Hapus toko '.$t->nama_toko.'? Data tidak bisa dikembalikan.'))">
                                        @csrf @method('DELETE')
                                        <button class="btn delete">Hapus</button>
                                    </form>
                                </div>

                                {{-- Modal detail --}}
                                <dialog id="detail-{{ $t->id }}" class="detail-dialog v3-dialog">
                                    <h3>{{ $t->nama_toko }}</h3>
                                    <span class="pill s-{{ $t->status }}"><i class="st-dot"></i>{{ $t->status_label }}</span>
                                    <dl>
                                        <dt>Pemilik</dt><dd>{{ $t->nama_pemilik }}</dd>
                                        <dt>Email</dt><dd>{{ $t->email ?: '-' }}</dd>
                                        <dt>Wilayah</dt><dd>{{ $t->wilayah }}</dd>
                                        <dt>Tanggal Daftar</dt><dd>{{ $t->created_at->locale('id')->translatedFormat('d F Y') }}</dd>
                                        <dt>Berkas Legalitas</dt><dd>{{ $t->berkas ?: '-' }}</dd>
                                    </dl>
                                    <form method="dialog"><button class="btn detail">Tutup</button></form>
                                </dialog>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Belum ada toko yang cocok. Klik tombol "+ Tambah Toko" untuk menambahkan data.</td></tr>
                    @endforelse
                </tbody>
            </table>

            {{ $daftar->links('pagination::bootstrap-4') }}
        </section>
    </div>

    {{-- ================= MODAL TAMBAH / EDIT DATA TOKO ================= --}}
    <dialog id="modal-form-toko" class="detail-dialog v3-dialog" style="width: 100%; max-width: 460px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3 style="margin: 0;">{{ $editToko ? 'Edit Data Toko' : 'Tambah Data Toko' }}</h3>
            @if ($editToko)
                <a href="{{ route('admin.toko', request()->only('q', 'status', 'page')) }}" class="btn detail" style="padding: 4px 10px;">✕</a>
            @else
                <button type="button" class="btn detail" style="padding: 4px 10px;" onclick="document.getElementById('modal-form-toko').close()">✕</button>
            @endif
        </div>

        <form method="POST" action="{{ $editToko ? route('admin.toko.update', $editToko) : route('admin.toko.store') }}">
            @csrf
            @if ($editToko) @method('PUT') @endif

            <div class="field v3-field">
                <label for="nama_toko">Nama Toko</label>
                <input id="nama_toko" name="nama_toko" value="{{ old('nama_toko', $editToko?->nama_toko) }}">
                @error('nama_toko') <p class="err">{{ $message }}</p> @enderror
            </div>

            <div class="field v3-field">
                <label for="nama_pemilik">Nama Pemilik</label>
                <input id="nama_pemilik" name="nama_pemilik" value="{{ old('nama_pemilik', $editToko?->nama_pemilik) }}">
                @error('nama_pemilik') <p class="err">{{ $message }}</p> @enderror
            </div>

            <div class="field v3-field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $editToko?->email) }}">
                @error('email') <p class="err">{{ $message }}</p> @enderror
            </div>

            <div class="field v3-field">
                <label for="wilayah">Wilayah</label>
                <input id="wilayah" name="wilayah" value="{{ old('wilayah', $editToko?->wilayah) }}">
                @error('wilayah') <p class="err">{{ $message }}</p> @enderror
            </div>

            <div class="field v3-field">
                <label for="berkas">Berkas Legalitas</label>
                <input id="berkas" name="berkas" placeholder="KTP, NIB (Lengkap)" value="{{ old('berkas', $editToko?->berkas) }}">
                @error('berkas') <p class="err">{{ $message }}</p> @enderror
            </div>

            <div class="field v3-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    @foreach (\App\Models\Toko::STATUS as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $editToko?->status ?? 'menunggu') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status') <p class="err">{{ $message }}</p> @enderror
            </div>

            <div style="display: flex; gap: 10px; margin-top: 16px;">
                <button type="submit" class="btn save v3-btn-save" style="flex: 1;">Simpan</button>
                @if ($editToko)
                    <a href="{{ route('admin.toko', request()->only('q', 'status', 'page')) }}" class="btn detail" style="text-align: center;">Batal</a>
                @else
                    <button type="button" class="btn detail" onclick="document.getElementById('modal-form-toko').close()">Batal</button>
                @endif
            </div>
        </form>
    </dialog>
</div>

<script>
    function bukaModalToko() {
        const dialog = document.getElementById('modal-form-toko');
        if (dialog) dialog.showModal();
    }

    document.addEventListener('DOMContentLoaded', function () {
        @if ($editToko || $errors->any() || request()->boolean('tambah'))
            bukaModalToko();
        @endif
    });
</script>
@endsection