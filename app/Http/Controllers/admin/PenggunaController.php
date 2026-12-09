<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    /** nilai kolom users.role => label tampilan */
    private const PERAN = [
        'buyer'  => 'Pembeli',
        'vendor' => 'Penjual/Vendor',
        'admin'  => 'Super Admin',
    ];

    public function index(Request $request)
    {
        $adaStatus = Schema::hasColumn('users', 'status');
        $adaToko   = Schema::hasTable('toko') && Schema::hasColumn('toko', 'user_id');

        $query = User::query()->select('users.*');
        if ($adaToko) {
            $query->leftJoin('toko', 'toko.user_id', '=', 'users.id')->addSelect('toko.nama_toko');
        }

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q, $adaToko) {
                $w->where('users.name', 'like', "%{$q}%")->orWhere('users.email', 'like', "%{$q}%");
                if ($adaToko) {
                    $w->orWhere('toko.nama_toko', 'like', "%{$q}%");
                }
            });
        }

        $peran = (string) $request->query('peran');
        if (array_key_exists($peran, self::PERAN)) {
            $query->where('users.role', $peran);
        }

        $pengguna = $query->orderByDesc('users.created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($u) => (object) [
                'id'        => $u->id,
                'nama'      => $u->name,
                'email'     => $u->email,
                'role'      => $u->role,
                'peran'     => self::PERAN[$u->role] ?? $u->role,
                'toko'      => $u->getAttribute('nama_toko'),
                'status'    => $u->getAttribute('status') ?: 'aktif',
                'bergabung' => $u->created_at ? $u->created_at->locale('id')->translatedFormat('d M Y') : '-',
            ]);

        // ---- 4 kartu ringkasan (nyata) ----
        $ringkasan = [
            'total'        => User::whereIn('role', ['buyer', 'vendor'])->count(),
            'aktif'        => $this->aktifHariIni(),
            'baru'         => User::whereIn('role', ['buyer', 'vendor'])->where('created_at', '>=', now()->subDays(7))->count(),
            'ditangguhkan' => $adaStatus ? User::where('status', 'ditangguhkan')->count() : 0,
        ];

        return view('admin.pengguna.index', [
            'pengguna'  => $pengguna,
            'ringkasan' => $ringkasan,
            'peranList' => self::PERAN,
            'adaStatus' => $adaStatus,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $user = new User();
        $user->forceFill($this->atribut($data) + ['password' => Hash::make($data['password'])])->save();

        return redirect()->route('admin.pengguna')->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $pengguna)
    {
        $data = $this->validasi($request, $pengguna);

        $berhenti = $data['role'] !== 'admin' || ($data['status'] ?? 'aktif') === 'ditangguhkan';
        if ($pengguna->id === auth()->id() && $berhenti) {
            return back()->withInput()->with('error', 'Anda tidak dapat menurunkan peran atau menangguhkan akun Anda sendiri.');
        }

        if ($this->adminTerakhir($pengguna) && $berhenti) {
            return back()->withInput()->with('error', 'Admin terakhir tidak boleh diturunkan perannya atau ditangguhkan.');
        }

        $isi = $this->atribut($data);
        if (! empty($data['password'])) {
            $isi['password'] = Hash::make($data['password']);
        }
        $pengguna->forceFill($isi)->save();

        return redirect()->route('admin.pengguna')->with('success', "Data {$pengguna->name} berhasil diperbarui.");
    }

    /** Suspend <-> Aktifkan (dipanggil route admin.pengguna.status) */
    public function status(User $pengguna)
    {
        if (! Schema::hasColumn('users', 'status')) {
            return back()->with('error', 'Kolom status belum ada. Jalankan php artisan migrate dulu.');
        }

        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menangguhkan akun Anda sendiri.');
        }

        $baru = $pengguna->status === 'ditangguhkan' ? 'aktif' : 'ditangguhkan';

        if ($baru === 'ditangguhkan' && $this->adminTerakhir($pengguna)) {
            return back()->with('error', 'Admin terakhir tidak boleh ditangguhkan.');
        }

        $pengguna->forceFill(['status' => $baru])->save();

        return back()->with('success', $baru === 'aktif'
            ? "Akun {$pengguna->name} diaktifkan kembali."
            : "Akun {$pengguna->name} ditangguhkan.");
    }

    public function destroy(User $pengguna)
    {
        if ((int) $pengguna->id === (int) auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($this->adminTerakhir($pengguna)) {
            return back()->with('error', 'Admin terakhir tidak boleh dihapus.');
        }

        $pesanan = Schema::hasTable('orders')
            ? DB::table('orders')->where(function ($q) use ($pengguna) {
                $q->where('buyer_id', $pengguna->id)->orWhere('vendor_id', $pengguna->id);
            })->count()
            : 0;

        $produk = Schema::hasTable('products')
            ? DB::table('products')->where('vendor_id', $pengguna->id)->count()
            : 0;

        $toko = (Schema::hasTable('toko') && Schema::hasColumn('toko', 'user_id'))
            ? DB::table('toko')->where('user_id', $pengguna->id)->count()
            : 0;

        if ($pesanan > 0 || $produk > 0 || $toko > 0) {
            return back()->with(
                'error',
                "{$pengguna->name} memiliki {$pesanan} pesanan, {$produk} produk, dan {$toko} toko sehingga tidak bisa dihapus permanen. Gunakan tombol Suspend saja."
            );
        }

        try {
            $nama = $pengguna->name;
            $pengguna->delete();

            return redirect()->route('admin.pengguna')->with('success', "Pengguna {$nama} berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', "Pengguna {$pengguna->name} tidak dapat dihapus karena masih terhubung dengan data lain. Gunakan Suspend saja.");
        }
    }

    /* ------------------------------------------------------------------ */

    private function validasi(Request $request, ?User $pengguna = null): array
    {
        return $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengguna?->id)],
            'role'     => ['required', Rule::in(array_keys(self::PERAN))],
            'status'   => ['nullable', Rule::in(['aktif', 'ditangguhkan'])],
            'password' => [$pengguna ? 'nullable' : 'required', 'string', 'min:8'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email'    => 'Format email tidak valid.',
            'unique'   => ':attribute sudah dipakai akun lain.',
            'min'      => ':attribute minimal :min karakter.',
            'max'      => ':attribute terlalu panjang.',
            'in'       => ':attribute tidak valid.',
        ], [
            'name'     => 'Nama',
            'email'    => 'Email',
            'role'     => 'Peran',
            'status'   => 'Status',
            'password' => 'Password',
        ]);
    }

    /** Kolom yang boleh diisi dari form (status hanya kalau kolomnya ada). */
    private function atribut(array $data): array
    {
        $isi = ['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role']];
        if (Schema::hasColumn('users', 'status')) {
            $isi['status'] = $data['status'] ?? 'aktif';
        }

        return $isi;
    }

    private function adminTerakhir(User $u): bool
    {
        return $u->role === 'admin' && User::where('role', 'admin')->count() <= 1;
    }

    /** Pengguna unik yang punya sesi aktif hari ini (dari tabel sessions). */
    private function aktifHariIni(): int
    {
        try {
            if (! Schema::hasTable('sessions')) {
                return 0;
            }

            return (int) DB::table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->startOfDay()->timestamp)
                ->distinct()
                ->count('user_id');
        } catch (\Throwable $e) {
            return 0;
        }
    }
}