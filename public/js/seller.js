document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle Sidebar Mobile
    const shell = document.getElementById('shell');
    const menuBtn = document.getElementById('menuBtn');
    const scrim = document.getElementById('scrim');

    if (menuBtn && shell) {
        menuBtn.addEventListener('click', function () {
            shell.classList.toggle('open');
        });
    }
    if (scrim && shell) {
        scrim.addEventListener('click', function () {
            shell.classList.remove('open');
        });
    }

    // 2. Auto-scroll Chat Pembeli
    const chatBox = document.getElementById('sellerChatBox');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // 3. Balasan Cepat Chat Pembeli
    const msgInput = document.getElementById('scMsgInput');
    document.querySelectorAll('[data-quick-reply]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!msgInput) return;
            msgInput.value = btn.getAttribute('data-quick-reply') || '';
            msgInput.focus();
        });
    });

    // 4. Pratinjau Foto Lampiran Chat
    const fotoInput = document.getElementById('scFotoInput');
    const previewBox = document.getElementById('scFilePreview');
    const previewLabel = document.getElementById('scFileName');
    const cancelBtn = document.getElementById('scCancelPhoto');

    if (fotoInput) {
        fotoInput.addEventListener('change', function () {
            if (fotoInput.files && fotoInput.files[0] && previewBox && previewLabel) {
                previewLabel.textContent = '📷 Foto siap dikirim: ' + fotoInput.files[0].name;
                previewBox.style.display = 'flex';
            }
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            if (fotoInput) fotoInput.value = '';
            if (previewBox) previewBox.style.display = 'none';
        });
    }

    // 5. Pratinjau Otomatis Foto pada Form Tambah/Edit Produk
    const prodFileInput = document.querySelector('.sp-form-card input[type="file"]');
    const prodPrevBox = document.getElementById('spImgPreviewBox');
    const prodPrevImg = document.getElementById('spImgPreview');
    const prodPrevName = document.getElementById('spImgFileName');

    if (prodFileInput && prodPrevBox && prodPrevImg) {
        prodFileInput.addEventListener('change', function () {
            const file = prodFileInput.files && prodFileInput.files[0];
            if (!file) {
                prodPrevBox.style.display = 'none';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (e) {
                prodPrevImg.src = e.target.result;
                if (prodPrevName) prodPrevName.textContent = file.name;
                prodPrevBox.style.display = 'flex';
            };
            reader.readAsDataURL(file);
        });
    }

    // 6. Tombol Tambah/Kurang Stok Cepat pada Kelola Stok
    document.querySelectorAll('[data-stock-delta]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = btn.closest('form');
            const input = form ? form.querySelector('.sk-stock-input') : null;
            if (!input) return;
            const delta = parseInt(btn.getAttribute('data-stock-delta') || '0', 10);
            const current = parseInt(input.value || '0', 10);
            input.value = Math.max(0, current + delta);
        });
    });

    // 7. Tombol Cetak / Simpan PDF Laporan Penjualan
    const printBtn = document.getElementById('srPrintBtn');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }

    // Pratinjau Foto Profil Toko
    const pfInput = document.getElementById('pfPhotoInput');
    const pfPreview = document.getElementById('pfAvatarPreview');
    const pfFallback = document.getElementById('pfAvatarFallback');
    const pfHint = document.getElementById('pfPhotoHint');

    if (pfInput && pfPreview) {
        pfInput.addEventListener('change', function () {
            const file = pfInput.files && pfInput.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                pfPreview.src = e.target.result;
                pfPreview.style.display = 'block';
                if (pfFallback) pfFallback.style.display = 'none';
                if (pfHint) pfHint.textContent = '✓ Foto terpilih: ' + file.name + ' (klik Simpan Perubahan)';
            };
            reader.readAsDataURL(file);
        });
    }
});