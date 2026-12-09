<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Toko;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /** Nama tabel & kolom sesuai database `agristore`. Ubah di sini kalau berbeda. */
    private const TABEL_PRODUK = 'products';    // kolom: is_active, created_at
    private const TABEL_ORDER  = 'orders';      // kolom: order_number, buyer_id, vendor_id, grand_total, order_status, created_at
    private const KOLOM_NILAI  = 'grand_total'; // nilai rupiah di tabel orders

    /** order_status => [label, kelas warna di CSS] */
    private const STATUS_ORDER = [
        'pending_payment' => ['Menunggu', 'pending'],
        'processing'      => ['Diproses', 'processing'],
        'shipped'         => ['Dikirim', 'shipped'],
        'completed'       => ['Selesai', 'completed'],
        'cancelled'       => ['Dibatalkan', 'cancelled'],
    ];

    public function index()
    {
        // ---------- TOKO ----------
        $totalToko    = Toko::count();$tokoMenunggu = Toko::where('status', 'menunggu')->count();

        // ---------- PRODUK (gabungan semua toko) ----------
        $totalProduk =$this->hitung(self::TABEL_PRODUK);
        $produkAktif =$this->hitung(self::TABEL_PRODUK, fn ($q) =>$q->where('is_active', 1));

        // ---------- PENGGUNA (pembeli & vendor, admin tidak dihitung) ----------
        $pembeli       = $this->hitung('users', fn ($q) => $q->where('role', 'buyer'));$vendor        = $this->hitung('users', fn ($q) => $q->where('role', 'vendor'));$totalPengguna = $pembeli +$vendor;

        // ---------- TRANSAKSI ----------
        $bukanBatal = fn ($q) =>$q->where('order_status', '!=', 'cancelled');
        $volume     =$this->jumlah(self::TABEL_ORDER, self::KOLOM_NILAI, $bukanBatal);$jumlahTrx  = $this->hitung(self::TABEL_ORDER,$bukanBatal);

        $stats = [
            ['title' => 'Toko',      'route' => route('admin.toko'),      'value' => number_format($totalToko, 0, ',', '.'),     'label' => 'Total Toko Terdaftar', 'note' => "{$tokoMenunggu} Menunggu",                         'icon' => 'store', 'color' => 'cyan',   'spark' => $this->tren('toko')],
            ['title' => 'Produk',    'route' => route('admin.produk'),    'value' => number_format($totalProduk, 0, ',', '.'),   'label' => 'Total Produk',         'note' => number_format($produkAktif, 0, ',', '.') . ' Aktif',   'icon' => 'box',   'color' => 'green',  'spark' =>$this->tren(self::TABEL_PRODUK)],
            ['title' => 'Pengguna',  'route' => route('admin.pengguna'),  'value' => number_format($totalPengguna, 0, ',', '.'), 'label' => 'Total Pengguna',       'note' => "{$pembeli} Pembeli · {$vendor} Vendor",               'icon' => 'users', 'color' => 'blue',   'spark' => $this->tren('users', null, fn ($q) =>$q->whereIn('role', ['buyer', 'vendor']))],
            ['title' => 'Transaksi', 'route' => route('admin.transaksi'), 'value' => $this->rupiah($volume),                     'label' => 'Volume Transaksi',     'note' => number_format($jumlahTrx, 0, ',', '.') . ' Transaksi', 'icon' => 'card',  'color' => 'orange', 'spark' => $this->tren(self::TABEL_ORDER, self::KOLOM_NILAI,$bukanBatal)],
        ];
        foreach ($stats as &$s) {
            $s['path'] =$this->smoothPath($s['spark'], 100, 40, max(max($s['spark']), 1));
        }
        unset($s);

        // ---------- TOKO MENUNGGU PERSETUJUAN ----------
        $pendingStores = Toko::where('status', 'menunggu')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($t) => [
                'id'      => $t->id,
                'nama'    => $t->nama_toko,
                'email'   => $t->email ?: '-',
                'tanggal' => $t->created_at->locale('id')->translatedFormat('d M Y'),
            ]);

        // ---------- GRAFIK PER BULAN (tahun ini) ----------
        $bulan       = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
        $perBulan    =$this->perBulanTahunIni();
        $adaData     = array_sum($perBulan) > 0;
        $chart       = $this->smoothPath($perBulan, 400, 200, max(max($perBulan), 1));$chartPoints = [];
        foreach ($chart['points'] as$idx => $pt) {$chartPoints[] = [
                'x'       => round($pt[0], 1), 'y'       => round($pt[1], 1),
                'bulan'   => $bulan[$idx],
                'nilai'   => $perBulan[$idx],
                'nominal' => 'Rp ' . number_format((float) $perBulan[$idx], 0, ',', '.'),
            ];
        }

        // ---------- RINGKASAN STATUS PESANAN ----------
        $ringkasanStatus = [
            'diproses' => $this->hitung(self::TABEL_ORDER, fn ($q) =>$q->where('order_status', 'processing')),
            'dikirim'  => $this->hitung(self::TABEL_ORDER, fn ($q) =>$q->where('order_status', 'shipped')),
            'selesai'  => $this->hitung(self::TABEL_ORDER, fn ($q) =>$q->where('order_status', 'completed')),
        ];

        // ---------- TRANSAKSI TERBARU ----------
        $transaksi =$this->transaksiTerbaru();

        // ---------- PERINGKAT TOKO TERLARIS ----------
        $topToko =$this->tokoTerlaris();

        return view('admin.dashboard', compact(
            'stats',
            'pendingStores',
            'tokoMenunggu',
            'bulan',
            'adaData',
            'chart',
            'chartPoints',
            'ringkasanStatus',
            'transaksi',
            'topToko'
        ));
    }

    /* =========================================================
       Pembantu (semua aman: kalau tabel/kolom tidak ada => 0 / kosong)
       ========================================================= */

    private function hitung(string $tabel, ?callable $filter = null): int
    {
        try {
            if (! Schema::hasTable($tabel)) {
                return 0;
            }

            return (int) DB::table($tabel)->when($filter,$filter)->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function jumlah(string $tabel, string $kolom, ?callable $filter = null): float
    {
        try {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel,$kolom)) {
                return 0;
            }

            return (float) DB::table($tabel)->when($filter, $filter)->sum($kolom);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** 8 bulan terakhir: jumlah baris baru (atau total kolom $jumlah) per bulan, untuk garis mini di kartu. */
    private function tren(string $tabel, ?string $jumlah = null, ?callable $filter = null): array
    {
        $hasil = array_fill(0, 8, 0);$awal  = now()->startOfMonth()->subMonths(7);

        try {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, 'created_at')) {
                return $hasil;
            }
            if ($jumlah && ! Schema::hasColumn($tabel,$jumlah)) {
                return $hasil;
            }

            $agg   =$jumlah ? "SUM(`{$jumlah}`)" : 'COUNT(*)';
            $baris = DB::table($tabel)
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as b, {$agg} as n")
                ->where('created_at', '>=', $awal)
                ->when($filter,$filter)
                ->groupBy('b')
                ->pluck('n', 'b');

            for ($i = 0; $i < 8; $i++) {
                $hasil[$i] = (float) ($baris[$awal->copy()->addMonths($i)->format('Y-m')] ?? 0); } } catch (\Throwable$e) {
            // abaikan: tampilkan garis datar
        }

        return $hasil;
    }

    /** Total nilai pesanan per bulan (Jan - Des) tahun ini, tidak termasuk yang dibatalkan. */
    private function perBulanTahunIni(): array
    {
        $hasil = array_fill(0, 12, 0);$t = self::TABEL_ORDER;

        try {
            if (! Schema::hasTable($t) || ! Schema::hasColumn($t, self::KOLOM_NILAI)) {
                return $hasil;
            }

            $baris = DB::table($t)
                ->selectRaw('MONTH(created_at) as b, SUM(`' . self::KOLOM_NILAI . '`) as n')
                ->whereYear('created_at', now()->year)
                ->where('order_status', '!=', 'cancelled')
                ->groupBy('b')
                ->pluck('n', 'b');

            foreach ($baris as$bln => $n) {$hasil[(int) $bln - 1] = (float)$n;
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        return $hasil;
    }

    /** 5 pesanan terakhir, lengkap dengan nama pembeli dan vendor. */
    private function transaksiTerbaru(): array
    {
        $o = self::TABEL_ORDER;

        try {
            if (! Schema::hasTable($o)) {
                return [];
            }

            $adaToko = Schema::hasTable('toko') && Schema::hasColumn('toko', 'user_id');

            $q = DB::table("{$o} as o")
                ->leftJoin('users as b', 'b.id', '=', 'o.buyer_id')
                ->leftJoin('users as v', 'v.id', '=', 'o.vendor_id');
            if ($adaToko) {$q->leftJoin('toko as t', 't.user_id', '=', 'o.vendor_id');
            }

            return $q->selectRaw(
                    'o.order_number, o.grand_total, o.order_status, b.name as pembeli, '
                    . ($adaToko ? 'COALESCE(t.nama_toko, v.name)' : 'v.name') . ' as vendor'
                )
                ->orderByDesc('o.id')
                ->take(5)
                ->get()
                ->map(function ($r) {
                    [$label,$kelas] = self::STATUS_ORDER[$r->order_status] ?? [ucfirst((string)$r->order_status), 'pending'];

                    return [
                        'invoice' => $r->order_number,
                        'pembeli' => $r->pembeli ?: '-',
                        'vendor'  => $r->vendor ?: '-',
                        'total'   => 'Rp ' . number_format((float) $r->grand_total, 0, ',', '.'), 'label'   =>$label,
                        'kelas'   => $kelas,
                    ];
                })
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** 5 toko dengan total omzet tertinggi (di luar pesanan dibatalkan). */
    private function tokoTerlaris(): array
    {
        $o = self::TABEL_ORDER;

        try {
            if (! Schema::hasTable($o) || ! Schema::hasColumn($o, self::KOLOM_NILAI)) {
                return [];
            }

            $adaToko = Schema::hasTable('toko') && Schema::hasColumn('toko', 'user_id');

            $q = DB::table("{$o} as o")
                ->leftJoin('users as v', 'v.id', '=', 'o.vendor_id')
                ->where('o.order_status', '!=', 'cancelled');

            if ($adaToko) {$q->leftJoin('toko as t', 't.user_id', '=', 'o.vendor_id');
            }

            $namaExpr    =$adaToko ? 'COALESCE(t.nama_toko, v.name, "Toko")' : 'COALESCE(v.name, "Toko")';
            $wilayahExpr = ($adaToko && Schema::hasColumn('toko', 'wilayah')) ? 'COALESCE(t.wilayah, "-")' : '"-"';

            return $q->selectRaw("o.vendor_id, {$namaExpr} as nama_toko, {$wilayahExpr} as wilayah, COUNT(o.id) as total_order, SUM(o." . self::KOLOM_NILAI . ') as omzet')
                ->groupBy('o.vendor_id', DB::raw($namaExpr), DB::raw($wilayahExpr))
                ->orderByDesc('omzet')
                ->take(5)
                ->get()
                ->map(fn ($r) => [
                    'nama'    => $r->nama_toko,
                    'wilayah' => $r->wilayah ?: '-',
                    'orders'  => (int) $r->total_order,
                    'omzet'   => 'Rp ' . number_format((float) $r->omzet, 0, ',', '.'), 'raw'     => (float)$r->omzet,
                ])
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Rp 850.000 / Rp 150 Jt / Rp 1,2 M (miliar) */
    private function rupiah(float $n): string
    {
        $pendek = fn (float $v) => rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');

        if ($n >= 1e9) {
            return 'Rp ' . $pendek($n / 1e9) . ' M';
        }
        if ($n >= 1e6) {
            return 'Rp ' . $pendek($n / 1e6) . ' Jt';
        }

        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    /** Deretan angka => path SVG melengkung (garis & area) + koordinat titik. */
    private function smoothPath(array $values, float$w, float $h, float$max): array
    {
        $n = count($values);$pts = [];
        foreach ($values as $i =>$v) {
            $pts[] = [$i * $w / ($n - 1), $h - 4 - ($v / $max) * ($h - 12)];
        }

        $line = sprintf('M%.1f,%.1f', $pts[0][0],$pts[0][1]);
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 =$pts[max($i - 1, 0)];$p1 = $pts[$i];
            $p2 =$pts[$i + 1];$p3 = $pts[min($i + 2, $n - 1)];$line .= sprintf(
                ' C%.1f,%.1f %.1f,%.1f %.1f,%.1f',
                $p1[0] + ($p2[0] - $p0[0]) / 6,$p1[1] + ($p2[1] -$p0[1]) / 6,
                $p2[0] - ($p3[0] - $p1[0]) / 6,$p2[1] - ($p3[1] -$p1[1]) / 6,
                $p2[0],$p2[1]
            );
        }

        return [
            'line'   => $line,
            'area'   => sprintf('%s L%.1f,%.1f L0,%.1f Z', $line,$w, $h,$h),
            'points' => $pts,
        ];
    }
}