<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    private const KATEGORI = [
        'Pupuk'             => 'sack',
        'Alat Panen'        => 'sickle',
        'Alat Semprot'      => 'spray',
        'Keselamatan Kerja' => 'helmet',
        'Lainnya'           => 'box',
    ];

    public function index(Request $request)
    {
        $buyerId = auth()->id();

        // Ambil daftar toko aktif beserta info penjualnya
        $tokoList = DB::table('toko as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->where('t.status', 'aktif')
            ->select('u.id as vendor_id', 't.nama_toko', 't.wilayah', 'u.name as pemilik')
            ->orderBy('t.nama_toko')
            ->get();

        // Hitung pesan belum dibaca per toko
        $unreadMap = Message::where('buyer_id', $buyerId)
            ->where('sender_role', 'vendor')
            ->where('is_read', false)
            ->selectRaw('vendor_id, COUNT(*) as total')
            ->groupBy('vendor_id')
            ->pluck('total', 'vendor_id');

        $aktifVendorId = (int) ($request->query('vendor') ?: ($tokoList->first()->vendor_id ?? 0));
        $tokoAktif = $tokoList->firstWhere('vendor_id', $aktifVendorId);

        $messages = collect();
        if ($tokoAktif) {
            // Tandai pesan dari penjual ini sudah dibaca oleh pembeli
            Message::where('buyer_id', $buyerId)
                ->where('vendor_id', $tokoAktif->vendor_id)
                ->where('sender_role', 'vendor')
                ->where('is_read', false)
                ->update(['is_read' => true]);

            $messages = Message::where('buyer_id', $buyerId)
                ->where('vendor_id', $tokoAktif->vendor_id)
                ->orderBy('id')
                ->get();
        }

        return view('buyer.chat', [
            'umum'      => $this->umum(),
            'kategori'  => self::KATEGORI,
            'tokoList'  => $tokoList,
            'tokoAktif' => $tokoAktif,
            'messages'  => $messages,
            'unreadMap' => $unreadMap,
        ]);
    }

    public function kirim(Request $request, User $vendor)
    {
        $data = $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        Message::create([
            'buyer_id'    => auth()->id(),
            'vendor_id'   => $vendor->id,
            'sender_role' => 'buyer',
            'message'     => $data['message'],
            'is_read'     => false,
        ]);

        return redirect()->route('buyer.chat', ['vendor' => $vendor->id]);
    }

    private function umum(): array
    {
        $p = [];
        try {
            $p = Pengaturan::semua();
        } catch (\Throwable $e) {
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
}