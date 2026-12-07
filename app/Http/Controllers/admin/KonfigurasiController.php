<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KonfigurasiController extends Controller
{
    /** Pengaturan berbentuk saklar (aktif/nonaktif) */
    private const SAKLAR = [
        'mode_pemeliharaan',
        'bayar_va', 'bayar_ewallet', 'bayar_transfer',
        'fitur_kalkulator', 'fitur_stok_kritis',
        'aman_captcha', 'aman_ip', 'aman_backup',
    ];

    public function index()
    {
        $p = Pengaturan::semua();
        $versi = 'v1.0.0';

        // 1. Kategori produk dari tabel categories + hitung jumlah produk
        $kategori = Category::withCount('products')
            ->orderBy('category_name')
            ->get()
            ->map(fn ($c) => (object) [
                'id'           => $c->id,
                'nama'         => $c->category_name,
                'produk_count' => $c->products_count,
            ]);

        // 2. Satuan produk dari pengaturan JSON
        $satuan = collect($this->daftarSatuan())->map(fn ($nama, $idx) => (object) [
            'id'           => $idx,
            'nama'         => $nama,
            'produk_count' => null,
        ]);

        return view('admin.konfigurasi.index', compact('p', 'versi', 'kategori', 'satuan'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama_platform'    => ['required', 'string', 'max:100'],
            'email_dukungan'   => ['nullable', 'email', 'max:100'],
            'telepon'          => ['nullable', 'string', 'max:30'],
            'alamat'           => ['nullable', 'string', 'max:255'],
            'min_transaksi'    => ['required', 'integer', 'min:0', 'max:1000000000'],
            'biaya_penanganan' => ['required', 'numeric', 'min:0', 'max:100'],
            'batas_konfirmasi' => ['required', 'integer', 'min:1', 'max:720'],
            'logo'             => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ], [
            'required'   => ':attribute wajib diisi.',
            'email'      => 'Format email tidak valid.',
            'integer'    => ':attribute harus berupa angka bulat.',
            'numeric'    => ':attribute harus berupa angka.',
            'min'        => ':attribute tidak boleh kurang dari :min.',
            'max'        => ':attribute melebihi batas yang diizinkan.',
            'logo.image' => 'File logo harus berupa gambar.',
            'logo.mimes' => 'Format logo harus PNG, JPG, JPEG, WebP, atau SVG.',
            'logo.max'   => 'Ukuran file logo maksimal 2 MB.',
        ], [
            'nama_platform'    => 'Nama platform',
            'email_dukungan'   => 'Email dukungan',
            'min_transaksi'    => 'Minimal transaksi',
            'biaya_penanganan' => 'Biaya penanganan',
            'batas_konfirmasi' => 'Batas waktu konfirmasi',
            'logo'             => 'Logo platform',
        ]);

        unset($data['logo']);

        if ($request->hasFile('logo')) {
            $logoLama = Pengaturan::ambil('logo_platform');
            if ($logoLama && Storage::disk('public')->exists($logoLama)) {
                Storage::disk('public')->delete($logoLama);
            }
            $data['logo_platform'] = $request->file('logo')->store('logo', 'public');
        }

        foreach (self::SAKLAR as $kunci) {
            $data[$kunci] = $request->boolean($kunci) ? '1' : '0';
        }

        Pengaturan::simpan($data);

        return redirect()->route('admin.konfigurasi')->with('success', 'Pengaturan berhasil disimpan.');
    }

    /** Download Backup Database SQL secara langsung */
    public function backup()
    {
        $pdo = DB::connection()->getPdo();
        $dbName = DB::connection()->getDatabaseName();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        $sql  = "-- Backup Database: {$dbName}\n";
        $sql .= "-- Waktu Export: " . now()->format('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';

            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $sql .= $createSql . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $cols = array_map(fn ($c) => "`{$c}`", array_keys($row));
                $vals = array_map(function ($v) use ($pdo) {
                    return $v === null ? 'NULL' : $pdo->quote((string) $v);
                }, array_values($row));

                $sql .= "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'backup-' . Str::slug($dbName) . '-' . now()->format('Ymd-His') . '.sql';

        return response($sql, 200, [
            'Content-Type'        => 'application/sql',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    // ==================== CRUD KATEGORI PRODUK ====================

    public function storeKategori(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80', 'unique:categories,category_name'],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique'   => 'Nama kategori sudah terdaftar.',
        ]);

        Category::create([
            'category_name' => trim($data['nama']),
            'slug'          => Str::slug($data['nama']) . '-' . Str::lower(Str::random(4)),
            'icon'          => 'tag',
        ]);

        return redirect()->route('admin.konfigurasi')->with('success', 'Kategori produk berhasil ditambahkan.');
    }

    public function updateKategori(Request $request, Category $category)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80', 'unique:categories,category_name,' . $category->id],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique'   => 'Nama kategori sudah digunakan.',
        ]);

        $category->update([
            'category_name' => trim($data['nama']),
        ]);

        return redirect()->route('admin.konfigurasi')->with('success', 'Kategori produk berhasil diperbarui.');
    }

    public function destroyKategori(Category $category)
    {
        if ($category->products()->exists()) {
            return redirect()->route('admin.konfigurasi')->with('error', 'Kategori tidak dapat dihapus karena masih memiliki produk.');
        }

        $category->delete();

        return redirect()->route('admin.konfigurasi')->with('success', 'Kategori produk berhasil dihapus.');
    }

    // ==================== CRUD SATUAN PRODUK ====================

    public function storeSatuan(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:40'],
        ], [
            'nama.required' => 'Nama satuan wajib diisi.',
        ]);

        $namaBaru = trim($data['nama']);
        $list = $this->daftarSatuan();

        if (in_array(mb_strtolower($namaBaru), array_map('mb_strtolower', $list), true)) {
            return redirect()->route('admin.konfigurasi')->with('error', 'Satuan tersebut sudah ada.');
        }

        $list[] = $namaBaru;
        Pengaturan::simpan(['master_satuan' => json_encode(array_values($list))]);

        return redirect()->route('admin.konfigurasi')->with('success', 'Satuan produk berhasil ditambahkan.');
    }

    public function updateSatuan(Request $request, int $index)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:40'],
        ], [
            'nama.required' => 'Nama satuan wajib diisi.',
        ]);

        $list = $this->daftarSatuan();
        if (! isset($list[$index])) {
            return redirect()->route('admin.konfigurasi')->with('error', 'Data satuan tidak ditemukan.');
        }

        $list[$index] = trim($data['nama']);
        Pengaturan::simpan(['master_satuan' => json_encode(array_values($list))]);

        return redirect()->route('admin.konfigurasi')->with('success', 'Satuan produk berhasil diperbarui.');
    }

    public function destroySatuan(int $index)
    {
        $list = $this->daftarSatuan();
        if (! isset($list[$index])) {
            return redirect()->route('admin.konfigurasi')->with('error', 'Data satuan tidak ditemukan.');
        }

        unset($list[$index]);
        Pengaturan::simpan(['master_satuan' => json_encode(array_values($list))]);

        return redirect()->route('admin.konfigurasi')->with('success', 'Satuan produk berhasil dihapus.');
    }

    private function daftarSatuan(): array
    {
        $raw = Pengaturan::ambil('master_satuan', '["Sak","Pcs","Pasang","Liter","Kg","Botol"]');
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_values($decoded) : ['Sak', 'Pcs', 'Pasang', 'Liter', 'Kg', 'Botol'];
    }
}