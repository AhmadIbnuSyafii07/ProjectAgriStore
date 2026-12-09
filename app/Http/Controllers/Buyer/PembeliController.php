<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PembeliController extends Controller
{
    /** Kategori = sama dengan modul admin. nama => ikon */
    private const KATEGORI = [
        'Pupuk'             => 'sack',
        'Alat Panen'        => 'egrek',
        'Alat Semprot'      => 'sprayer',
        'Keselamatan Kerja' => 'helmet',
        'Lainnya'           => 'box',
    ];

    private const ALIAS_KATEGORI = [
        'apd'               => 'Keselamatan Kerja',
        'keselamatan kerja' => 'Keselamatan Kerja',
        'alat keselamatan'  => 'Keselamatan Kerja',
        'pupuk'             => 'Pupuk',
        'alat panen'        => 'Alat Panen',
        'egrek'             => 'Alat Panen',
        'alat semprot'      => 'Alat Semprot',
        'sprayer'           => 'Alat Semprot',
        'lainnya'           => 'Lainnya',
    ];

    private function normalisasiKategori(?string $namaKategori): string
    {
        $bersih = mb_strtolower(trim((string) $namaKategori));

        if ($bersih === '') {
            return 'Lainnya';
        }

        if (isset(self::ALIAS_KATEGORI[$bersih])) {
            return self::ALIAS_KATEGORI[$bersih];
        }

        foreach (self::KATEGORI as $kunci => $ikon) {
            if (mb_strtolower($kunci) === $bersih) {
                return $kunci;
            }
        }

        return 'Lainnya';
    }

    public function beranda(Request $request)
    {
        $contoh = $request->boolean('contoh');
        $semua  = $contoh ? collect($this->contohProduk()) : $this->produkDatabase();

        $terlaris = $semua->sortByDesc('ulasan')->take(6)->values();
        $baru     = $semua->take(4)->values();

        return view('buyer.beranda', [
            'umum'     => $this->umum(),
            'kategori' => self::KATEGORI,
            'terlaris' => $terlaris,
            'baru'     => $baru,
            'contoh'   => $contoh,
        ]);
    }

    public function katalog(Request $request)
    {
        $contoh = $request->boolean('contoh');
        $produk = $contoh ? collect($this->contohProduk()) : $this->produkDatabase();

        if ($q = mb_strtolower(trim((string) $request->query('q')))) {
            $produk = $produk->filter(fn ($p) => str_contains(mb_strtolower($p['nama'].' '.$p['toko']), $q));
        }
        $pilih = array_values(array_filter(
            array_map(fn ($kat) => $this->normalisasiKategori((string) $kat), (array) $request->query('kategori'))
        ));
        if ($pilih) {
            $produk = $produk->whereIn('kategori', $pilih);
        }
        $min = (int) $request->query('min', 0);
        $max = (int) $request->query('max', 100000000);
        $produk = $produk->filter(fn ($p) => $p['harga'] >= $min && $p['harga'] <= $max);

        $urut = $request->query('urut', 'terlaris');
        $produk = match ($urut) {
            'harga_asc'  => $produk->sortBy('harga'),
            'harga_desc' => $produk->sortByDesc('harga'),
            'terbaru'    => $produk->sortByDesc('id'),
            default      => $produk->sortByDesc('ulasan'),
        };

        return view('buyer.katalog', [
            'umum'     => $this->umum(),
            'kategori' => self::KATEGORI,
            'produk'   => $produk->values(),
            'kalk'     => $this->kalkulatorData(),
            'contoh'   => $contoh,
            'min'      => $min,
            'max'      => $max,
            'urut'     => $urut,
        ]);
    }

    /** Ambil produk aktif HANYA dari penjual yang tokonya terdaftar & aktif di tabel toko */
    private function produkDatabase(): Collection
    {
        $namaTokoMap = DB::table('toko')
            ->where('status', 'aktif')
            ->pluck('nama_toko', 'user_id');

        return Product::with(['category', 'vendor', 'reviews.user'])
            ->where('is_active', true)
            ->whereIn('vendor_id', $namaTokoMap->keys())
            ->latest()
            ->get()
            ->map(function (Product $item) use ($namaTokoMap) {
                $kategoriAsli = $item->category->category_name ?? 'Lainnya';
                $namaKategori = $this->normalisasiKategori($kategoriAsli);
                $ikon         = self::KATEGORI[$namaKategori] ?? 'box';
                $namaToko     = preg_replace('/^(Toko\s+)+/i', 'Toko ', trim($namaTokoMap[$item->vendor_id]));

                $jumlahUlasan = $item->reviews->count();
                $rataRating   = $jumlahUlasan > 0 ? round($item->reviews->avg('rating'), 1) : 0;

                return [
                    'id'          => $item->id,
                    'vendor_id'   => $item->vendor_id,
                    'nama'        => $item->product_name,
                    'toko'        => $namaToko,
                    'rating'      => $rataRating,
                    'ulasan'      => $jumlahUlasan,
                    'list_ulasan' => $item->reviews->sortByDesc('created_at')->take(5)->map(fn ($r) => [
                        'nama'    => $r->user->name ?? 'Pembeli',
                        'rating'  => $r->rating,
                        'komen'   => $r->komentar,
                        'tanggal' => $r->created_at?->diffForHumans() ?? '',
                    ])->values()->all(),
                    'harga'       => (float) $item->price,
                    'satuan'      => $item->weight_gram >= 1000 ? ($item->weight_gram / 1000) . ' Kg' : $item->weight_gram . ' gr',
                    'kategori'    => $namaKategori,
                    'ikon'        => $ikon,
                    'gambar'      => $item->image_url,
                    'label'       => $item->created_at?->greaterThanOrEqualTo(now()->subDays(7)) ? 'Baru' : null,
                    'stok'        => (int) $item->stock,
                ];
            });
    }

    public function kalkulator()
    {
        return view('buyer.kalkulator', [
            'umum'     => $this->umum(),
            'kategori' => self::KATEGORI,
            'kalk'     => $this->kalkulatorData(),
        ]);
    }

    /** Pengaturan umum dari Konfigurasi Sistem (aman kalau tabelnya belum ada). */
    private function umum(): array
    {
        $p = [];
        try {
            $p = Pengaturan::semua();
        } catch (\Throwable $e) {
            // tabel pengaturan belum ada => pakai nilai bawaan di bawah
        }

        return [
            'platform'     => ($p['nama_platform'] ?? '') ?: 'SawitSupply',
            'email'        => $p['email_dukungan'] ?? '',
            'telepon'      => $p['telepon'] ?? '',
            'alamat'       => $p['alamat'] ?? '',
            'kalkulator'   => ($p['fitur_kalkulator'] ?? '1') === '1',
            'pemeliharaan' => ($p['mode_pemeliharaan'] ?? '0') === '1',
        ];
    }

    /**
- Data kalkulator pupuk.
- PERHATIAN: dosis & cadangan di bawah adalah ANGKA CONTOH, bukan rekomendasi agronomi.
- Cocokkan dengan sumber yang benar sebelum dipakai.
     */
    private function kalkulatorData(): array
    {
        return [
            'sak_kg'   => 50,    // berat 1 sak (kg)
            'cadangan' => 2.5,   // cadangan (%)
            'jenis'    => [
                ['nama' => 'NPK 13-6-27',  'dosis' => 2.5],  // kg per pohon per tahun
                ['nama' => 'Urea (46% N)', 'dosis' => 1.5],
                ['nama' => 'SP-36 / TSP',  'dosis' => 1.0],
                ['nama' => 'MOP / KCl',    'dosis' => 1.5],
            ],
        ];
    }

    /** Data CONTOH untuk pratinjau tampilan (?contoh=1). Bukan data sungguhan. */
    private function contohProduk(): array
    {
        return [
            ['nama' => 'Pupuk NPK 13-6-27 (50 Kg)', 'toko' => 'Toko Sawit Makmur',     'rating' => 4.8, 'ulasan' => 128, 'harga' => 330000, 'satuan' => 'Sak',    'kategori' => 'Pupuk',             'ikon' => 'sack',    'label' => 'Terlaris', 'stok' => 85],
            ['nama' => 'Egrek Sawit Galah Panjang', 'toko' => 'CV Tani Subur',          'rating' => 4.7, 'ulasan' => 96,  'harga' => 450000, 'satuan' => 'Pcs',    'kategori' => 'Alat Panen',        'ikon' => 'egrek',   'label' => 'Terlaris', 'stok' => 12],
            ['nama' => 'Pupuk Urea 50 Kg',          'toko' => 'Toko Sawit Makmur',     'rating' => 4.6, 'ulasan' => 88,  'harga' => 290000, 'satuan' => 'Sak',    'kategori' => 'Pupuk',             'ikon' => 'sack',    'label' => 'Terlaris', 'stok' => 60],
            ['nama' => 'Sprayer Punggung 16 L',     'toko' => 'Distributor Pupuk Riau', 'rating' => 4.6, 'ulasan' => 74,  'harga' => 280000, 'satuan' => 'Pcs',    'kategori' => 'Alat Semprot',      'ikon' => 'sprayer', 'label' => 'Baru',     'stok' => 24],
            ['nama' => 'Dodos Sawit Baja',          'toko' => 'CV Tani Subur',          'rating' => 4.7, 'ulasan' => 63,  'harga' => 120000, 'satuan' => 'Pcs',    'kategori' => 'Alat Panen',        'ikon' => 'egrek',   'label' => 'Baru',     'stok' => 120],
            ['nama' => 'Sepatu Boot Keselamatan',   'toko' => 'Distributor Pupuk Riau', 'rating' => 4.5, 'ulasan' => 41,  'harga' => 175000, 'satuan' => 'Pasang', 'kategori' => 'Keselamatan Kerja', 'ikon' => 'helmet',  'label' => null,       'stok' => 45],
            ['nama' => 'Helm Proyek Safety',        'toko' => 'Toko Sawit Makmur',     'rating' => 4.4, 'ulasan' => 33,  'harga' => 65000,  'satuan' => 'Pcs',    'kategori' => 'Keselamatan Kerja', 'ikon' => 'helmet',  'label' => 'Baru',     'stok' => 0],
            ['nama' => 'Nozzle Semprot Kuningan',   'toko' => 'Distributor Pupuk Riau', 'rating' => 4.3, 'ulasan' => 27,  'harga' => 45000,  'satuan' => 'Pcs',    'kategori' => 'Alat Semprot',      'ikon' => 'sprayer', 'label' => 'Baru',     'stok' => 9],
        ];
    }

    public function profil()
    {
        return view('buyer.profil', [
            'user'     => auth()->user(),
            'umum'     => $this->umum(),
            'kategori' => self::KATEGORI,
        ]);
    }

    public function updateProfil(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'email'       => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required'     => 'Nama lengkap wajib diisi.',
            'email.required'    => 'Alamat email wajib diisi.',
            'email.unique'      => 'Alamat email sudah digunakan akun lain.',
            'foto_profil.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto_profil.max'   => 'Ukuran foto maksimal 2 MB.',
        ]);

        $dataUpdate = [
            'name'  => $validated['name'],
            'email' => $validated['email'],
        ];

        // Cek kolom foto yang tersedia di tabel users (profile_photo_path / avatar / foto)
        $kolomFoto = collect(['profile_photo_path', 'avatar', 'foto', 'photo'])
            ->first(fn ($col) => Schema::hasColumn('users', $col));

        if ($request->hasFile('foto_profil')) {
            $path = $request->file('foto_profil')->store('profil', 'public');

            if ($kolomFoto) {
                if (! empty($user->{$kolomFoto})) {
                    Storage::disk('public')->delete($user->{$kolomFoto});
                }
                $dataUpdate[$kolomFoto] = $path;
            } else {
                // Cadangan otomatis di session jika tabel users belum memiliki kolom foto
                session(['user_avatar_' . $user->id => $path]);
            }
        }

        $user->update($dataUpdate);

        return back()->with('sukses', 'Profil dan foto akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required'         => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required'                 => 'Kata sandi baru wajib diisi.',
            'password.min'                      => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed'                => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        auth()->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success_password', 'Kata sandi berhasil diperbarui.');
    }

    public function detail(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load(['category', 'vendor', 'reviews.user']);

        $namaToko = DB::table('toko')
            ->where('user_id', $product->vendor_id)
            ->value('nama_toko') ?? ($product->vendor->name ?? 'Toko Mitra');

        $namaToko = preg_replace('/^(Toko\s+)+/i', 'Toko ', trim($namaToko));

        $ulasanList = $product->reviews()
            ->with('user')
            ->latest()
            ->get();

        $ratingRata = $ulasanList->count() > 0 ? round($ulasanList->avg('rating'), 1) : 0;

        $terkait = Product::with(['category', 'vendor', 'reviews'])
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->where(function ($q) use ($product) {
                $q->where('category_id', $product->category_id)
                  ->orWhere('vendor_id', $product->vendor_id);
            })
            ->take(4)
            ->get();

        return view('buyer.detail-produk', [
            'umum'       => $this->umum(),
            'kategori'   => [
                'Pupuk'             => 'sack',
                'Alat Panen'        => 'sickle',
                'Alat Semprot'      => 'spray',
                'Keselamatan Kerja' => 'helmet',
                'Lainnya'           => 'box',
            ],
            'product'    => $product,
            'namaToko'   => $namaToko,
            'ulasanList' => $ulasanList,
            'ratingRata' => $ratingRata,
            'terkait'    => $terkait,
        ]);
    }
}