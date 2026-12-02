{{-- Tombol tindakan admin untuk satu transaksi. Butuh variabel $t. --}}
@if ($t->bisa_verifikasi)
    <form method="POST" action="{{ route('admin.transaksi.setujui', $t->id) }}">
        @csrf @method('PATCH')
        <button class="tx-act ok"><x-admin.icon name="check" :size="14" /> Setujui Pembayaran</button>
    </form>
    <form method="POST" action="{{ route('admin.transaksi.tolak', $t->id) }}"
          onsubmit="return confirm(@js('Tolak bukti pembayaran '.$t->invoice.'? Pembeli perlu mengunggah ulang.'))">
        @csrf @method('PATCH')
        <button class="tx-act warn"><x-admin.icon name="x" :size="14" /> Tolak Pembayaran</button>
    </form>
@endif

@if ($t->bisa_batal)
    <form method="POST" action="{{ route('admin.transaksi.batal', $t->id) }}"
          onsubmit="return confirm(@js('Batalkan pesanan '.$t->invoice.'? Stok produk tidak dikembalikan otomatis.'))">
        @csrf @method('PATCH')
        <button class="tx-act bad"><x-admin.icon name="trash" :size="14" /> Batalkan Pesanan</button>
    </form>
@endif