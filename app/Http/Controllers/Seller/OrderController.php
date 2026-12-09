<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $vid = auth()->id();

        $orders = Order::with(['buyer', 'items.product', 'payment'])
            ->where('vendor_id', $vid)
            ->when($request->status === 'new', fn ($q) => $q->whereIn('order_status', ['pending_payment', 'processing']))
            ->when(in_array($request->status, ['shipped', 'completed', 'cancelled']), fn ($q) => $q->where('order_status', $request->status))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($w) use ($v) {
                    $w->where('order_number', 'like', "%{$v}%")
                      ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', "%{$v}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $rawCounts = Order::where('vendor_id', $vid)
            ->selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        $statusCounts = [
            'all'       => (int) $rawCounts->sum(),
            'new'       => (int) (($rawCounts['pending_payment'] ?? 0) + ($rawCounts['processing'] ?? 0)),
            'shipped'   => (int) ($rawCounts['shipped'] ?? 0),
            'completed' => (int) ($rawCounts['completed'] ?? 0),
            'cancelled' => (int) ($rawCounts['cancelled'] ?? 0),
        ];

        $paidTotal = (float) Order::where('vendor_id', $vid)
            ->where('payment_status', 'paid')
            ->sum('grand_total');

        return view('seller.orders.index', compact('orders', 'statusCounts', 'paidTotal'));
    }

    public function show(Order $order)
    {
        $this->own($order);
        $order->load(['buyer', 'items.product', 'payment']);

        return view('seller.orders.show', compact('order'));
    }

    /** Verifikasi bukti pembayaran: action = valid | reject */
    public function payment(Request $request, Order $order)
    {
        $this->own($order);
        $request->validate(['action' => 'required|in:valid,reject']);

        if ($order->payment_status !== 'waiting') {
            return back()->with('error', 'Pembayaran pesanan ini tidak sedang menunggu verifikasi.');
        }

        if ($request->action === 'valid') {
            $order->update(['payment_status' => 'paid', 'order_status' => 'processing']);
            $order->payment?->update(['payment_date' => now()]);

            return back()->with('success', 'Pembayaran dinyatakan Valid. Pesanan siap diproses.');
        }

        $order->update(['payment_status' => 'rejected']);

        return back()->with('success', 'Pembayaran ditolak.');
    }

    /** Input nomor resi -> status pesanan menjadi Dikirim */
    public function ship(Request $request, Order $order)
    {
        abort_if($order->vendor_id !== auth()->id(), 403);

        $isCod = str_contains(strtoupper((string) ($order->payment?->payment_method ?? '')), 'COD');

        if ($order->payment_status !== 'paid' && ! $isCod) {
            return back()->with('error', 'Pesanan hanya bisa dikirim setelah pembayaran Valid.');
        }

        if ($order->order_status !== 'processing') {
            return back()->with('error', 'Status pesanan tidak valid untuk dikirim.');
        }

        $validated = $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
        ], [
            'tracking_number.required' => 'Nomor resi ekspedisi wajib diisi.',
        ]);

        $order->update([
            'tracking_number' => $validated['tracking_number'],
            'order_status'    => 'shipped',
        ]);

        return back()->with('success', 'Nomor resi berhasil disimpan dan pesanan sedang dikirim.');
    }

    private function own(Order $order): void
    {
        abort_unless($order->vendor_id === auth()->id(), 403);
    }
}