{{-- Kalkulator pupuk. Butuh $kalk (sak_kg, cadangan, jenis[]) dan $mode ('rail' | 'page'). --}}
<div class="bz-kalk {{ $mode ?? 'rail' }}" data-kalk data-sak="{{ $kalk['sak_kg'] }}" data-cad="{{ $kalk['cadangan'] }}">
    <div class="bz-kalk-head">
        <span class="ic"><x-buyer.icon name="calc" :size="18" /></span>
        <h3>Kalkulator Pupuk</h3>
    </div>

    <div class="bz-kalk-form">
        <label>Luas Lahan (Ha)
            <input type="number" step="0.1" min="0.1" value="5.0" data-f="luas">
        </label>
        <label>Pohon per Ha
            <input type="number" step="1" min="1" value="160" data-f="pph">
        </label>
        <label>Jenis Pupuk
            <select data-f="jenis">
                @foreach ($kalk['jenis'] as $j)
                    <option value="{{ $j['dosis'] }}">{{ $j['nama'] }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="bz-kalk-out">
        <div class="row"><span>Total pohon</span><b data-o="pohon">-</b></div>
        <div class="row"><span>Kebutuhan murni</span><b data-o="murni">-</b></div>
        <div class="row"><span>Cadangan {{ str_replace('.', ',', (string) $kalk['cadangan']) }}%</span><b data-o="cad">-</b></div>
        <div class="big">
            <div><small>Estimasi Kebutuhan</small><strong data-o="sak">-</strong></div>
            <div><small>Rekomendasi Total</small><strong data-o="total">-</strong></div>
        </div>
    </div>

    <button type="button" class="bz-btn dark block" data-soon="Keranjang aktif setelah produk dari penjual terhubung." data-o="tombol">Tambahkan ke Keranjang</button>
    <p class="bz-kalk-note">Dosis acuan <b data-o="dosis">-</b> kg per pohon per tahun. Angka ini perkiraan awal; sesuaikan dengan umur tanaman dan anjuran agronom.</p>
</div>

@once
<script>
(function () {
    var fmt = function (n) { return Math.round(n).toLocaleString('id-ID'); };
    document.querySelectorAll('[data-kalk]').forEach(function (root) {
        var f = function (k) { return root.querySelector('[data-f="' + k + '"]'); };
        var o = function (k) { return root.querySelector('[data-o="' + k + '"]'); };
        var sakKg = parseFloat(root.dataset.sak), cad = parseFloat(root.dataset.cad) / 100;

        function hitung() {
            var luas = Math.max(parseFloat(f('luas').value) || 0, 0);
            var pph = Math.max(parseFloat(f('pph').value) || 0, 0);
            var dosis = parseFloat(f('jenis').value) || 0;
            var pohon = luas * pph, murni = pohon * dosis, cadKg = murni * cad, total = murni + cadKg;
            // dibulatkan dulu supaya 41,0000000004 tidak naik jadi 42
            var sak = Math.ceil(Math.round(total / sakKg * 1e6) / 1e6);

            o('pohon').textContent = fmt(pohon);
            o('murni').textContent = fmt(murni) + ' kg';
            o('cad').textContent = fmt(cadKg) + ' kg';
            o('sak').textContent = fmt(sak) + ' Sak';
            o('total').textContent = fmt(sak * sakKg) + ' kg';
            o('dosis').textContent = String(dosis).replace('.', ',');
            o('tombol').textContent = sak > 0 ? 'Tambahkan ' + fmt(sak) + ' Sak ke Keranjang' : 'Tambahkan ke Keranjang';
        }
        root.addEventListener('input', hitung);
        hitung();
    });
})();
</script>
@endonce
