{{-- Kalkulator pupuk. Butuh $kalk (sak_kg, cadangan, jenis[]) dan $mode ('rail' | 'page'). --}}
<div class="bz-kalk ag-kalk-card {{ $mode ?? 'rail' }}" data-kalk data-sak="{{ $kalk['sak_kg'] }}" data-cad="{{ $kalk['cadangan'] }}">

    <div class="ag-kc-header">
        <div class="ag-kc-title">
            <span class="ag-kc-icon"><x-buyer.icon name="calc" :size="20" /></span>
            <div>
                <h3>Simulasi Dosis Pupuk</h3>
                <span>Standar kemasan {{ $kalk['sak_kg'] }} kg / sak</span>
            </div>
        </div>

        {{-- Tombol Preset Cepat Luas Lahan --}}
        <div class="ag-kc-presets" aria-label="Pilih cepat luas lahan">
            <button type="button" class="ag-preset-btn" data-set-luas="1">1 Ha</button>
            <button type="button" class="ag-preset-btn" data-set-luas="2">2 Ha</button>
            <button type="button" class="ag-preset-btn is-active" data-set-luas="5">5 Ha</button>
            <button type="button" class="ag-preset-btn" data-set-luas="10">10 Ha</button>
        </div>
    </div>

    {{-- Form Input --}}
    <div class="ag-kc-inputs">
        <label class="ag-kc-field">
            <span>Luas Lahan (Ha)</span>
            <input type="number" step="0.1" min="0.1" value="5.0" data-f="luas">
        </label>
        <label class="ag-kc-field">
            <span>Pohon per Ha</span>
            <input type="number" step="1" min="1" value="160" data-f="pph">
        </label>
        <label class="ag-kc-field">
            <span>Jenis Pupuk</span>
            <select data-f="jenis">
                @foreach ($kalk['jenis'] as $j)
                    <option value="{{ $j['dosis'] }}">{{ $j['nama'] }}</option>
                @endforeach
            </select>
        </label>
    </div>

    {{-- Kotak Hasil Gelap Kontras --}}
    <div class="ag-kc-result">
        <div class="ag-kc-stats">
            <div class="ag-kc-stat">
                <span>Total Populasi</span>
                <b data-o="pohon">-</b>
            </div>
            <div class="ag-kc-stat">
                <span>Kebutuhan Murni</span>
                <b data-o="murni">-</b>
            </div>
            <div class="ag-kc-stat">
                <span>Cadangan {{ str_replace('.', ',', (string) $kalk['cadangan']) }}%</span>
                <b data-o="cad">-</b>
            </div>
        </div>

        <div class="ag-kc-highlight">
            <div class="ag-kc-big">
                <small>Estimasi Kebutuhan</small>
                <strong data-o="sak">-</strong>
            </div>
            <div class="ag-kc-divider"></div>
            <div class="ag-kc-big">
                <small>Rekomendasi Total</small>
                <strong data-o="total">-</strong>
            </div>
        </div>
    </div>

    <a href="{{ route('buyer.katalog', ['kategori' => ['Pupuk']]) }}" class="ag-kc-submit" style="display: flex; align-items: center; justify-content: center; text-decoration: none;" data-o="tombol">
        Cari Pupuk di Katalog
    </a>

    <p class="ag-kc-footnote">
        Dosis acuan <b data-o="dosis">-</b> kg per pohon per tahun. Angka ini perkiraan awal; sesuaikan dengan umur tanaman dan anjuran agronom.
    </p>
</div>