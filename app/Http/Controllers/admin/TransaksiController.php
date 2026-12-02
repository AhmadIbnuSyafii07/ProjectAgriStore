<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransaksiController extends Controller
{
    /** kunci status tampilan => [label, kelas CSS] */
    private const STATUS = [
        'verifikasi'    => ['Menunggu Verifikasi', 'st-menunggu'],
        'belum_dibayar' => ['Belum Dibayar', 'st-belum'],
        'ditolak'       => ['Pembayaran Ditolak', 'st-ditolak'],
        'diproses'      => ['Diproses', 'st-diproses'],
        'dikirim'       => ['Dikirim', 'st-dikirim'],
        'selesai'       => ['Selesai', 'st-selesai'],
        'batal'         => ['Dibatalkan', 'st-batal'],
    ];

    /** label singkat untuk tab */
    private const TAB = [
        'verifikasi'    => 'Perlu Verifikasi',
        'belum_dibayar' => 'Belum Dibayar',
        'ditolak'       => 'Ditolak',
        'diproses'      => 'Diproses',
        'dikirim'       => 'Dikirim',
        'selesai'       => 'Selesai',
        'batal'         => 'Dibatalkan',
    ];

    /** langkah terakhir yang sudah selesai (0 = Dipesan, 1 = Dibayar, 2 = Diproses, 3 = Dikirim, 4 = Selesai) */
    private const LANGKAH = [
        'belum_dibayar' => 0, 'verifikasi' => 0, 'ditolak' => 0,
        'diproses' => 2, 'dikirim' => 3, 'selesai' => 4, 'batal' => 0,
    ];

    /* =========================================================
       HALAMAN DAFTAR
       ========================================================= */
    public function index(Request $request)
    {
        $halaman = $this->dasar($request)->orderByDesc('o.id')->paginate(10)->withQueryString();
        $ids = collect($halaman->items())->pluck('id')->all();

        // Rincian produk & pembayaran untuk 10 baris yang tampil (2 query saja)
        $adaUnit = Schema::hasColumn('products', 'unit');
        $item = $ids
            ? DB::table('order_items as i')
                ->leftJoin('products as p', 'p.id', '=', 'i.product_id')
                ->whereIn('i.order_id', $ids)
                ->selectRaw('i.order_id, i.quantity, i.price_at_purchase, p.product_name' . ($adaUnit ? ', p.unit' : ''))
                ->get()->groupBy('order_id')
            : collect();
        $bayar = $ids
            ? DB::table('payments')->whereIn('order_id', $ids)->orderByDesc('id')->get()->groupBy('order_id')
            : collect();

        $halaman->through(fn ($r) => $this->susun($r, $item->get($r->id, collect()), $bayar->get($r->id, collect())));

        // Jumlah per tab
        $hitung = array_fill_keys(array_keys(self::STATUS), 0);
        $grup = DB::table('orders')->selectRaw('order_status, payment_status, COUNT(*) as n')->groupBy('order_status', 'payment_status')->get();
        foreach ($grup as $g) {
            $hitung[$this->kunciStatus($g->order_status, $g->payment_status)] += (int) $g->n;
        }
        $hitung['semua'] = array_sum($hitung);

        // Kartu ringkasan
        $bulanIni  = $this->volumeBulan(now());
        $bulanLalu = $this->volumeBulan(now()->subMonthNoOverflow());
        $tren = $bulanLalu > 0 ? (int) round(($bulanIni - $bulanLalu) / $bulanLalu * 100) : null;

        $ringkasan = [
            'volume'     => (float) DB::table('orders')->where('order_status', '!=', 'cancelled')->sum('grand_total'),
            'tren'       => $tren,
            'verifikasi' => $hitung['verifikasi'],
            'dikirim'    => $hitung['dikirim'],
            'selesai'    => $hitung['selesai'],
        ];

        return view('admin.transaksi.index', [
            'transaksi' => $halaman,
            'ringkasan' => $ringkasan,
            'hitung'    => $hitung,
            'tabs'      => self::TAB,
            'aktif'     => isset(self::STATUS[(string) $request->query('status')]) ? $request->query('status') : '',
            'volumeFmt' => $this->rupiah($ringkasan['volume']),
        ]);
    }

    /* =========================================================
       AKSI ADMIN
       ========================================================= */

    /** Setujui bukti pembayaran: pesanan masuk ke "Diproses" */
    public function setujui(int $id)
    {
        $o = $this->cari($id);

        if ($o->order_status !== 'pending_payment' || $o->payment_status !== 'waiting') {
            return back()->with('error', 'Pesanan ini tidak sedang menunggu verifikasi pembayaran.');
        }

        DB::transaction(function () use ($id) {
            DB::table('orders')->where('id', $id)->update([
                'payment_status' => 'paid',
                'order_status'   => 'processing',
                'updated_at'     => now(),
            ]);
            DB::table('payments')->where('order_id', $id)->whereNull('payment_date')
                ->update(['payment_date' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', "Pembayaran {$o->order_number} disetujui. Pesanan masuk ke Diproses.");
    }

    /** Tolak bukti pembayaran: pembeli perlu mengunggah ulang */
    public function tolak(int $id)
    {
        $o = $this->cari($id);

        if ($o->order_status !== 'pending_payment' || $o->payment_status !== 'waiting') {
            return back()->with('error', 'Pesanan ini tidak sedang menunggu verifikasi pembayaran.');
        }

        DB::table('orders')->where('id', $id)->update(['payment_status' => 'rejected', 'updated_at' => now()]);

        return back()->with('success', "Pembayaran {$o->order_number} ditolak. Pembeli perlu mengunggah ulang bukti.");
    }

    /** Batalkan pesanan (hanya yang belum dikirim). Stok TIDAK diubah otomatis. */
    public function batalkan(int $id)
    {
        $o = $this->cari($id);

        if (! in_array($o->order_status, ['pending_payment', 'processing'], true)) {
            return back()->with('error', 'Pesanan yang sudah dikirim atau selesai tidak bisa dibatalkan.');
        }

        DB::table('orders')->where('id', $id)->update(['order_status' => 'cancelled', 'updated_at' => now()]);

        return back()->with('success', "Pesanan {$o->order_number} dibatalkan.");
    }

    /* =========================================================
       UNDUH LAPORAN (CSV, ikut filter yang sedang aktif)
       ========================================================= */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->dasar($request)->orderByDesc('o.id');
        $nama  = 'transaksi-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // supaya Excel membaca UTF-8
            fputcsv($out, ['No. Invoice', 'Tanggal', 'Pembeli', 'Email Pembeli', 'Vendor', 'Total (Rp)', 'Metode', 'Status', 'No. Resi'], ';', '"', '\\');

            foreach ($query->cursor() as $r) {
                fputcsv($out, [
                    $r->order_number,
                    $r->created_at ? Carbon::parse($r->created_at)->format('Y-m-d H:i') : '',
                    $r->pembeli,
                    $r->pembeli_email,
                    $r->vendor,
                    (int) $r->grand_total,
                    $this->metodeLabel($r->metode),
                    self::STATUS[$this->kunciStatus($r->order_status, $r->payment_status)][0],
                    $r->tracking_number,
                ], ';', '"', '\\');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* =========================================================
       PEMBANTU
       ========================================================= */

    /** Query dasar: orders + pembeli + vendor (+ nama toko kalau toko.user_id ada) + filter. */
    private function dasar(Request $request)
    {
        $adaToko = Schema::hasColumn('toko', 'user_id');
        $vendor  = $adaToko ? 'COALESCE(t.nama_toko, v.name)' : 'v.name';

        $q = DB::table('orders as o')
            ->leftJoin('users as b', 'b.id', '=', 'o.buyer_id')
            ->leftJoin('users as v', 'v.id', '=', 'o.vendor_id');
        if ($adaToko) {
            $q->leftJoin('toko as t', 't.user_id', '=', 'o.vendor_id');
        }

        $q->selectRaw(
            "o.*, b.name as pembeli, b.email as pembeli_email, {$vendor} as vendor, "
            . '(SELECT p2.payment_method FROM payments p2 WHERE p2.order_id = o.id ORDER BY p2.id DESC LIMIT 1) as metode'
        );

        if ($kata = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($kata, $vendor) {
                $w->where('o.order_number', 'like', "%{$kata}%")
                  ->orWhere('b.name', 'like', "%{$kata}%")
                  ->orWhereRaw("{$vendor} like ?", ["%{$kata}%"]);
            });
        }

        $status = (string) $request->query('status');
        if (isset(self::STATUS[$status])) {
            match ($status) {
                'batal'         => $q->where('o.order_status', 'cancelled'),
                'selesai'       => $q->where('o.order_status', 'completed'),
                'dikirim'       => $q->where('o.order_status', 'shipped'),
                'diproses'      => $q->where('o.order_status', 'processing'),
                'verifikasi'    => $q->where('o.order_status', 'pending_payment')->where('o.payment_status', 'waiting'),
                'ditolak'       => $q->where('o.order_status', 'pending_payment')->where('o.payment_status', 'rejected'),
                'belum_dibayar' => $q->where('o.order_status', 'pending_payment')->whereNotIn('o.payment_status', ['waiting', 'rejected']),
            };
        }

        return $q;
    }

    /** Gabungan order_status + payment_status => satu status yang mudah dibaca. */
    private function kunciStatus(?string $order, ?string $bayar): string
    {
        return match (true) {
            $order === 'cancelled'  => 'batal',
            $order === 'completed'  => 'selesai',
            $order === 'shipped'    => 'dikirim',
            $order === 'processing' => 'diproses',
            $bayar === 'waiting'    => 'verifikasi',
            $bayar === 'rejected'   => 'ditolak',
            default                 => 'belum_dibayar',
        };
    }

    /** Susun satu baris menjadi objek siap tampil. */
    private function susun($r, $items, $bayar): object
    {
        $kunci = $this->kunciStatus($r->order_status, $r->payment_status);
        [$label, $css] = self::STATUS[$kunci];

        $terakhir = $bayar->first();
        $bukti = null;
        if ($terakhir && ! empty($terakhir->proof_file)) {
            $p = $terakhir->proof_file;
            $bukti = preg_match('#^https?://#', $p) ? $p : asset('storage/' . ltrim($p, '/'));
        }

        $baris = $items->map(fn ($i) => [
            'nama'  => $i->product_name ?? 'Produk sudah dihapus',
            'qty'   => (int) $i->quantity,
            'unit'  => $i->unit ?? null,
            'harga' => (float) $i->price_at_purchase,
            'sub'   => (int) $i->quantity * (float) $i->price_at_purchase,
        ])->values()->all();

        $tgl = $r->created_at ? Carbon::parse($r->created_at)->locale('id') : null;
        $tglBayar = ($terakhir && ! empty($terakhir->payment_date)) ? Carbon::parse($terakhir->payment_date)->locale('id')->translatedFormat('d F Y, H:i') : null;

        return (object) [
            'id'              => $r->id,
            'invoice'         => $r->order_number,
            'tanggal'         => $tgl ? $tgl->translatedFormat('d F Y') : '-',
            'jam'             => $tgl ? $tgl->format('H:i') : '',
            'pembeli'         => $r->pembeli ?: 'Pembeli dihapus',
            'pembeli_email'   => $r->pembeli_email ?: '-',
            'vendor'          => $r->vendor ?: 'Vendor dihapus',
            'total'           => (float) $r->grand_total,
            'metode'          => $this->metodeLabel($r->metode),
            'status'          => $kunci,
            'label'           => $label,
            'css'             => $css,
            'langkah'         => self::LANGKAH[$kunci],
            'resi'            => $r->tracking_number ?: '-',
            'alamat'          => $r->shipping_address ?? null,
            'ongkir'          => (float) ($r->shipping_cost ?? 0),
            'items'           => $baris,
            'subtotal'        => array_sum(array_column($baris, 'sub')),
            'bukti'           => $bukti,
            'tgl_bayar'       => $tglBayar,
            'bisa_verifikasi' => $kunci === 'verifikasi',
            'bisa_batal'      => in_array($r->order_status, ['pending_payment', 'processing'], true),
        ];
    }

    private function metodeLabel(?string $m): string
    {
        $x = strtolower(trim((string) $m));

        return match (true) {
            $x === ''                                                                     => '-',
            str_contains($x, 'wallet') || in_array($x, ['gopay', 'ovo', 'dana', 'shopeepay']) => 'E-Wallet',
            str_contains($x, 'transfer') || str_contains($x, 'bank') || str_contains($x, 'manual') => 'Transfer Manual',
            $x === 'va' || str_contains($x, 'virtual')                                    => 'Virtual Account',
            default                                                                       => ucwords(str_replace(['_', '-'], ' ', $x)),
        };
    }

    private function volumeBulan(Carbon $bulan): float
    {
        return (float) DB::table('orders')
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth()])
            ->sum('grand_total');
    }

    private function cari(int $id): object
    {
        $o = DB::table('orders')->find($id);
        abort_if(! $o, 404);

        return $o;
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
}