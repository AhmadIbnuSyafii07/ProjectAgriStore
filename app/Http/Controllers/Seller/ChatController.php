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

        // Daftar pembeli yang pernah mengirim/menerima pesan dengan toko ini
        $buyerIds = Message::where('vendor_id', $vendorId)
            ->select('buyer_id')
            ->distinct()
            ->pluck('buyer_id');

        $buyers = User::whereIn('id', $buyerIds)->get();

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

        return view('seller.chat.index', compact('buyers', 'buyerAktif', 'messages', 'unreadMap'));
    }

    public function kirim(Request $request, User $buyer)
    {
        $data = $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        Message::create([
            'buyer_id'    => $buyer->id,
            'vendor_id'   => auth()->id(),
            'sender_role' => 'vendor',
            'message'     => $data['message'],
            'is_read'     => false,
        ]);

        return redirect()->route('seller.chat.index', ['buyer' => $buyer->id]);
    }
}