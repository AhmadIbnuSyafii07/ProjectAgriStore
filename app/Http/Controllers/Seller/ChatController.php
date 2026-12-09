<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $vendorId = auth()->id();

        // Urutkan pembeli berdasarkan pesan terbaru
        $buyerIds = Message::where('vendor_id', $vendorId)
            ->selectRaw('buyer_id, MAX(id) as last_msg_id')
            ->groupBy('buyer_id')
            ->orderByDesc('last_msg_id')
            ->pluck('buyer_id');

        $buyersMap = User::whereIn('id', $buyerIds)->get()->keyBy('id');
        $buyers = $buyerIds->map(fn ($id) => $buyersMap->get($id))->filter()->values();

        // Pesan terakhir per pembeli untuk pratinjau di sidebar
        $lastMessages = Message::where('vendor_id', $vendorId)
            ->whereIn('id', function ($q) use ($vendorId) {
                $q->selectRaw('MAX(id)')
                    ->from('messages')
                    ->where('vendor_id', $vendorId)
                    ->groupBy('buyer_id');
            })
            ->get()
            ->keyBy('buyer_id');

        $unreadMap = Message::where('vendor_id', $vendorId)
            ->where('sender_role', 'buyer')
            ->where('is_read', false)
            ->selectRaw('buyer_id, COUNT(*) as total')
            ->groupBy('buyer_id')
            ->pluck('total', 'buyer_id');

        $aktifBuyerId = (int) ($request->query('buyer') ?: ($buyers->first()->id ?? 0));
        $buyerAktif = $buyers->firstWhere('id', $aktifBuyerId);

        $messages = collect();
        if ($buyerAktif) {
            Message::where('vendor_id', $vendorId)
                ->where('buyer_id', $buyerAktif->id)
                ->where('sender_role', 'buyer')
                ->where('is_read', false)
                ->update(['is_read' => true]);

            $messages = Message::where('vendor_id', $vendorId)
                ->where('buyer_id', $buyerAktif->id)
                ->orderBy('id')
                ->get();
        }

        return view('seller.chat.index', compact(
            'buyers',
            'buyerAktif',
            'messages',
            'unreadMap',
            'lastMessages'
        ));
    }

    public function kirim(Request $request, User $buyer)
    {
        $data = $request->validate([
            'message' => 'nullable|string|max:1000',
            'foto'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'foto.image' => 'Lampiran harus berupa file gambar (JPG, PNG, WEBP).',
            'foto.max'   => 'Ukuran foto maksimal 2 MB.',
        ]);

        $teks = trim((string) ($data['message'] ?? ''));

        if ($teks === '' && ! $request->hasFile('foto')) {
            return back()->with('error', 'Tulis pesan atau pilih foto terlebih dahulu.');
        }

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('chat-media', 'public');
            $urlFoto = asset('storage/' . $path);
            $teks = '[FOTO|' . $urlFoto . '] ' . $teks;
        }

        Message::create([
            'buyer_id'    => $buyer->id,
            'vendor_id'   => auth()->id(),
            'sender_role' => 'vendor',
            'message'     => trim($teks),
            'is_read'     => false,
        ]);

        return redirect()->route('seller.chat.index', ['buyer' => $buyer->id]);
    }
}