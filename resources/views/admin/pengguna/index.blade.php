@extends('layouts.layouts_admin.admin')

@section('title', 'Kelola Pengguna')
@section('breadcrumb', 'Dashboard Super Admin / Kelola Pengguna')

@section('content')
@php
    $kartu = [
        ['total',        'Total Pengguna',    'Pembeli & Vendor',   'us-total'],
        ['aktif',        'Pengguna Aktif',    'Aktivitas Hari Ini', 'us-aktif'],
        ['baru',         'Akun Baru',         '7 Hari Terakhir',    'us-baru'],
        ['ditangguhkan', 'Akun Ditangguhkan', 'Butuh Peninjauan',   'us-tahan'],
    ];
@endphp

@if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
@if (session('error'))   <div class="alert danger">{{ session('error') }}</div> @endif

{{-- ============ 4 KARTU RINGKASAN (nyata) ============ --}}
<section class="p-stats">
    @foreach ($kartu as [$key, $label, $catatan, $class])
        <div class="p-stat kc {{ $class }}">
            <div class="p-stat-top">
                <span>{{ $label }}</span>
                <span class="p-icon"><x-admin.icon name="trend" :size="14" /></span>
            </div>
            <strong>{{ number_format($ringkasan[$key], 0, ',', '.') }}</strong>
            <span class="p-sub">{{ $catatan }}</span>
            <svg class="p-spark" viewBox="0 0 100 30" preserveAspectRatio="none">
                <path d="M0,26 L100,26" fill="none" stroke="rgba(255,255,255,.75)" stroke-width="2" vector-effect="non-scaling-stroke"/>
            </svg>
        </div>
    @endforeach
</section>

{{-- ============ DAFTAR PENGGUNA ============ --}}
<section class="card">
    <div class="p-toolbar">
        <h2 class="p-title">Daftar Pengguna Platform</h2>

        <div class="p-tools">
            <form method="GET" action="{{ route('admin.pengguna') }}" class="p-tools-form">
                <div class="p-search">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau toko...">
                    <x-admin.icon name="search" :size="14" />
                </div>
                <select name="peran" class="p-select" onchange="this.form.submit()">
                    <option value="">Semua Peran</option>
                    @foreach ($peranList as $kunci => $label)
                        <option value="{{ $kunci }}" @selected(request('peran') === $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" class="btn add lg" id="btn-tambah"><x-admin.icon name="plus" :size="14" /> Tambah Pengguna</button>
        </div>
    </div>

    <table class="table tbl-produk tbl-pengguna">
        <thead>
            <tr>
                <th>Avatar &amp; Nama</th>
                <th>Email</th>
                <th>Peran</th>
                <th>Tanggal Bergabung</th>
                <th>Status</th>
                <th class="center">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pengguna as $u)
                <tr>
                    <td>
                        <div class="u-user">
                            <span class="avatar-sm initial">{{ strtoupper(mb_substr($u->nama, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $u->nama }}</strong>
                                @if ($u->toko)<span class="sub">{{ $u->toko }}</span>@endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $u->email }}</td>
                    <td>
                        {{ $u->peran }}
                        @if ($u->toko)<span class="sub dark">{{ $u->toko }}</span>@endif
                    </td>
                    <td>{{ $u->bergabung }}</td>
                    <td><span class="pill s-{{ $u->status }}">{{ ucfirst($u->status) }}</span></td>
                    <td class="center">
                        <div class="ab-group">
                            <button type="button" class="ab"
                                data-edit="{{ json_encode(['id' => $u->id, 'name' => $u->nama, 'email' => $u->email, 'role' => $u->role, 'status' => $u->status]) }}">
                                <x-admin.icon name="edit" :size="12" /> Edit
                            </button>

                            <form method="POST" action="{{ route('admin.pengguna.status', $u->id) }}" class="inline-form">
                                @csrf @method('PATCH')
                                @if ($u->status === 'ditangguhkan')
                                    <button class="ab green"><x-admin.icon name="unlock" :size="12" /> Aktifkan</button>
                                @else
                                    <button class="ab"><x-admin.icon name="lock" :size="12" /> Suspend</button>
                                @endif
                            </form>

                            <form method="POST" action="{{ route('admin.pengguna.destroy', $u->id) }}" class="inline-form"
                                  onsubmit="return confirm(@js('Hapus pengguna '.$u->nama.'? Data tidak bisa dikembalikan.'))">
                                @csrf @method('DELETE')
                                <button class="ab red"><x-admin.icon name="trash" :size="12" /> Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">Tidak ada pengguna yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-foot">
        <span>Menampilkan {{ $pengguna->firstItem() ?? 0 }}-{{ $pengguna->lastItem() ?? 0 }} dari {{ number_format($pengguna->total(), 0, ',', '.') }} pengguna</span>
        {{ $pengguna->links('pagination::bootstrap-4') }}
    </div>
</section>

{{-- ============ MODAL TAMBAH / EDIT ============ --}}
<dialog id="dlg-user" class="detail-dialog u-dialog">
    <h3 id="u-title">Tambah Pengguna</h3>

    <form method="POST" id="user-form" action="{{ route('admin.pengguna.store') }}"
          data-store="{{ route('admin.pengguna.store') }}"
          data-update="{{ route('admin.pengguna.update', '__ID__') }}">
        @csrf
        <input type="hidden" name="_method" id="u-method" value="POST">
        <input type="hidden" name="_mode" id="u-mode" value="tambah">
        <input type="hidden" name="_id" id="u-id" value="">

        <div class="field">
            <label for="u-name">Nama</label>
            <input id="u-name" name="name" value="{{ old('name') }}">
            @error('name') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="u-email">Email</label>
            <input id="u-email" type="email" name="email" value="{{ old('email') }}">
            @error('email') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="u-role">Peran</label>
            <select id="u-role" name="role">
                @foreach ($peranList as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(old('role', 'buyer') === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
            @error('role') <p class="err">{{ $message }}</p> @enderror
        </div>
        @if ($adaStatus)
            <div class="field">
                <label for="u-status">Status</label>
                <select id="u-status" name="status">
                    <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif</option>
                    <option value="ditangguhkan" @selected(old('status') === 'ditangguhkan')>Ditangguhkan</option>
                </select>
                @error('status') <p class="err">{{ $message }}</p> @enderror
            </div>
        @endif
        <div class="field">
            <label for="u-pass">Password</label>
            <input id="u-pass" type="password" name="password" autocomplete="new-password">
            <p class="hint" id="u-pass-hint">Minimal 8 karakter.</p>
            @error('password') <p class="err">{{ $message }}</p> @enderror
        </div>

        <button class="btn save">Simpan</button>
        <button type="button" class="btn-batal" id="btn-batal">Batal</button>
    </form>
</dialog>

<script>
(function () {
    var dlg = document.getElementById('dlg-user'), form = document.getElementById('user-form');
    var $ = function (id) { return document.getElementById(id); };

    function siapkan(mode, id) {
        var edit = mode === 'edit';
        $('u-mode').value = edit ? 'edit' : 'tambah';
        $('u-id').value = edit ? id : '';
        $('u-method').value = edit ? 'PUT' : 'POST';
        form.action = edit ? form.dataset.update.replace('__ID__', id) : form.dataset.store;
        $('u-title').textContent = edit ? 'Edit Pengguna' : 'Tambah Pengguna';
        $('u-pass').required = !edit;
        $('u-pass-hint').textContent = edit ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal 8 karakter.';
    }

    function isi(d) {
        $('u-name').value = d.name || '';
        $('u-email').value = d.email || '';
        $('u-role').value = d.role || 'buyer';
        if ($('u-status')) $('u-status').value = d.status || 'aktif';
        $('u-pass').value = '';
    }

    $('btn-tambah').addEventListener('click', function () {
        siapkan('tambah'); isi({}); dlg.showModal();
    });
    document.querySelectorAll('[data-edit]').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = JSON.parse(b.dataset.edit);
            siapkan('edit', d.id); isi(d); dlg.showModal();
        });
    });
    $('btn-batal').addEventListener('click', function () { dlg.close(); });

    // Kalau validasi gagal, buka lagi modal dengan isian lama (sudah terisi dari server)
    var lama = @json(['mode' => old('_mode'), 'id' => old('_id')]);
    if (lama.mode) { siapkan(lama.mode, lama.id); dlg.showModal(); }
})();
</script>
@endsection