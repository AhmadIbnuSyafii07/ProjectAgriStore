@extends('layouts.layouts_admin.admin')

@section('title', 'Kelola Pengguna')
@section('page_title', 'Kelola Pengguna')
@section('subtitle', 'Kelola akun pembeli, vendor, dan admin platform.')

@section('content')
@php
    $kartu = [
        ['total',        'Total Pengguna',    'Pembeli & Vendor',   'users', 'us-total', 'M0,32 C25,30 45,22 70,18 C85,15 95,12 100,10'],
        ['aktif',        'Pengguna Aktif',    'Aktivitas hari ini', 'check', 'us-aktif', 'M0,34 C30,32 50,26 75,20 C88,16 95,14 100,12'],
        ['baru',         'Akun Baru',         '7 hari terakhir',    'trend', 'us-baru',  'M0,35 C35,34 55,28 75,22 C88,18 95,19 100,18'],
        ['ditangguhkan', 'Akun Ditangguhkan', 'Butuh peninjauan',   'x',     'us-tahan', 'M0,35 C30,35 55,24 75,22 C88,21 95,24 100,25'],
    ];
    $avColors = ['av-1', 'av-2', 'av-3', 'av-4', 'av-5'];
@endphp

@if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
@if (session('error'))   <div class="alert danger">{{ session('error') }}</div> @endif

{{-- ============ 4 KARTU RINGKASAN GRADASI + SPARKLINE ============ --}}
<section class="p-stats v3-p-stats">
    @foreach ($kartu as [$key, $label, $catatan, $icon, $class, $sparkPath])
        <div class="p-stat v3-p-stat {{ $class }}">
            <div class="p-stat-top">
                <span>{{ $label }}</span>
                <span class="p-icon"><x-admin.icon :name="$icon" :size="15" /></span>
            </div>
            <strong>{{ number_format($ringkasan[$key], 0, ',', '.') }}</strong>
            <div class="v3-ps-foot">
                <small>{{ $catatan }}</small>
                <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="v3-ps-spark">
                    <path d="{{ $sparkPath }} L100,40 L0,40 Z" fill="rgba(255,255,255,.18)"/>
                    <path d="{{ $sparkPath }}" fill="none" stroke="rgba(255,255,255,.88)" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                </svg>
            </div>
        </div>
    @endforeach
</section>

{{-- ============ DAFTAR PENGGUNA ============ --}}
<section class="card v3-card">
    <div class="p-toolbar">
        <h2 class="card-title p-title">Daftar Pengguna Platform</h2>

        <div class="p-tools">
            <form method="GET" action="{{ route('admin.pengguna') }}" class="p-tools-form v3-p-form">
                <div class="p-search v3-p-search">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, email...">
                    <x-admin.icon name="search" :size="14" />
                </div>
                <select name="peran" class="p-select v3-p-select" onchange="this.form.submit()">
                    <option value="">Semua Peran</option>
                    @foreach ($peranList as $kunci => $label)
                        <option value="{{ $kunci }}" @selected(request('peran') === $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" class="btn add lg v3-btn-add" id="btn-tambah"><x-admin.icon name="plus" :size="14" /> Tambah Pengguna</button>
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
                @php $adalahAkunSendiri = $u->id === auth()->id(); @endphp
                <tr>
                    <td>
                        <div class="u-user">
                            <span class="avatar-sm initial {{ $avColors[$loop->index % count($avColors)] }}">
                                {{ strtoupper(mb_substr($u->nama, 0, 1)) }}
                            </span>
                            <div>
                                <strong>
                                    {{ $u->nama }}
                                    @if ($adalahAkunSendiri)
                                        <span class="chip v3-chip" style="margin-left: 6px; padding: 2px 8px; font-size: 10.5px;">Anda</span>
                                    @endif
                                </strong>
                                @if ($u->toko)<span class="sub">{{ $u->toko }}</span>@endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->peran }}</td>
                    <td>{{ $u->bergabung }}</td>
                    <td>
                        <span class="pill s-{{ $u->status }}"><i class="st-dot"></i>{{ ucfirst($u->status) }}</span>
                    </td>
                    <td class="center">
                        <div class="ab-group v3-u-act">
                            <button type="button" class="btn v3-btn-edit"
                                data-edit="{{ json_encode(['id' => $u->id, 'name' => $u->nama, 'email' => $u->email, 'role' => $u->role, 'status' => $u->status]) }}">
                                Edit
                            </button>

                            @if (! $adalahAkunSendiri)
                                <form method="POST" action="{{ route('admin.pengguna.status', $u->id) }}" class="inline-form">
                                    @csrf @method('PATCH')
                                    @if ($u->status === 'ditangguhkan')
                                        <button class="btn v3-btn-active">Aktifkan</button>
                                    @else
                                        <button class="btn v3-btn-edit">Suspend</button>
                                    @endif
                                </form>

                                <form method="POST" action="{{ route('admin.pengguna.destroy', $u->id) }}" class="inline-form"
                                    onsubmit="return confirm(@js('Yakin ingin menghapus permanen pengguna ' . $u->nama . '? Tindakan ini tidak dapat dibatalkan.'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn v3-btn-del">Hapus</button>
                                </form>
                            @endif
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

    <div class="p-foot v3-p-foot">
        <span>Menampilkan {{ $pengguna->firstItem() ?? 0 }}-{{ $pengguna->lastItem() ?? 0 }} dari {{ number_format($pengguna->total(), 0, ',', '.') }} pengguna</span>
        {{ $pengguna->links('pagination::bootstrap-4') }}
    </div>
</section>

{{-- ============ MODAL TAMBAH / EDIT ============ --}}
<dialog id="dlg-user" class="detail-dialog v3-dialog u-dialog">
    <h3 id="u-title" style="margin-bottom: 14px;">Tambah Pengguna</h3>

    <form method="POST" id="user-form" action="{{ route('admin.pengguna.store') }}"
          data-store="{{ route('admin.pengguna.store') }}"
          data-update="{{ route('admin.pengguna.update', '__ID__') }}">
        @csrf
        <input type="hidden" name="_method" id="u-method" value="POST">
        <input type="hidden" name="_mode" id="u-mode" value="tambah">
        <input type="hidden" name="_id" id="u-id" value="">

        <div class="field v3-field">
            <label for="u-name">Nama</label>
            <input id="u-name" name="name" value="{{ old('name') }}">
            @error('name') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div class="field v3-field">
            <label for="u-email">Email</label>
            <input id="u-email" type="email" name="email" value="{{ old('email') }}">
            @error('email') <p class="err">{{ $message }}</p> @enderror
        </div>
        <div class="field v3-field">
            <label for="u-role">Peran</label>
            <select id="u-role" name="role">
                @foreach ($peranList as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(old('role', 'buyer') === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
            @error('role') <p class="err">{{ $message }}</p> @enderror
        </div>
        @if ($adaStatus)
            <div class="field v3-field">
                <label for="u-status">Status</label>
                <select id="u-status" name="status">
                    <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif</option>
                    <option value="ditangguhkan" @selected(old('status') === 'ditangguhkan')>Ditangguhkan</option>
                </select>
                @error('status') <p class="err">{{ $message }}</p> @enderror
            </div>
        @endif
        <div class="field v3-field">
            <label for="u-pass">Password</label>
            <input id="u-pass" type="password" name="password" autocomplete="new-password">
            <p class="hint" id="u-pass-hint" style="font-size: 11px; color: #94a3b8; margin-top: 4px;">Minimal 8 karakter.</p>
            @error('password') <p class="err">{{ $message }}</p> @enderror
        </div>

        <button class="btn save v3-btn-save">Simpan</button>
        <button type="button" class="btn-batal v3-btn-cancel" id="btn-batal">Batal</button>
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

    var lama = @json(['mode' => old('_mode'), 'id' => old('_id')]);
    if (lama.mode) { siapkan(lama.mode, lama.id); dlg.showModal(); }
})();
</script>
@endsection