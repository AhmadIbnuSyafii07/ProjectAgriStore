document.addEventListener('DOMContentLoaded', function () {
    /* ================= 1. HERO SLIDER INTERAKTIF ================= */
    (function initHeroSlider() {
        var slider = document.getElementById('hero-slider');
        if (!slider) return;

        var slides = [].slice.call(slider.querySelectorAll('.ag-slide'));
        var dotsWrap = document.getElementById('hero-dots');
        var progressBar = document.getElementById('hero-progress');
        if (slides.length <= 1) return;

        var current = 0;
        var duration = 5500;
        var startTime = null;
        var paused = false;

        var dots = slides.map(function (_, i) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ag-dot' + (i === 0 ? ' is-active' : '');
            btn.setAttribute('aria-label', 'Slide ' + (i + 1));
            btn.addEventListener('click', function () { showSlide(i); });
            if (dotsWrap) dotsWrap.appendChild(btn);
            return btn;
        });

        function animateSlideElements(slideEl) {
            var items = slideEl.querySelectorAll('.ag-stagger');
            items.forEach(function (el, index) {
                if (el.animate) {
                    el.animate([
                        { opacity: 0, transform: 'translateY(14px)' },
                        { opacity: 1, transform: 'translateY(0)' }
                    ], { duration: 480, delay: index * 75, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' });
                }
            });
        }

        function showSlide(index) {
            current = (index + slides.length) % slides.length;
            var activeSlide = slides[current];
            slider.setAttribute('data-active-theme', activeSlide.dataset.theme);
            slides.forEach(function (s, i) { s.classList.toggle('is-active', i === current); });
            dots.forEach(function (d, i) { d.classList.toggle('is-active', i === current); });
            animateSlideElements(activeSlide);
            startTime = performance.now();
        }

        function tick(now) {
            if (!startTime) startTime = now;
            if (!paused) {
                var elapsed = now - startTime;
                var pct = Math.min((elapsed / duration) * 100, 100);
                if (progressBar) progressBar.style.width = pct + '%';
                if (elapsed >= duration) showSlide(current + 1);
            } else if (progressBar) {
                startTime = now - ((parseFloat(progressBar.style.width) || 0) / 100) * duration;
            }
            requestAnimationFrame(tick);
        }

        slider.addEventListener('mouseenter', function () { paused = true; });
        slider.addEventListener('mouseleave', function () { paused = false; });

        var prevBtn = document.getElementById('hero-prev');
        var nextBtn = document.getElementById('hero-next');
        if (prevBtn) prevBtn.addEventListener('click', function () { showSlide(current - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { showSlide(current + 1); });

        animateSlideElements(slides[0]);
        requestAnimationFrame(tick);
    })();

    /* ================= 2. KARTU KATEGORI 3D TILT & REVEAL ================= */
    (function initCategoryCards() {
        var grid = document.getElementById('ag-cat-grid');
        if (!grid) return;
        var cards = [].slice.call(grid.querySelectorAll('.ag-cat-card'));
        var revealed = false;

        function runReveal() {
            if (revealed) return;
            revealed = true;
            cards.forEach(function (card, i) {
                if (card.animate) {
                    card.animate([
                        { opacity: 0, transform: 'translateY(22px) scale(0.96)' },
                        { opacity: 1, transform: 'translateY(0) scale(1)' }
                    ], { duration: 520, delay: i * 85, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' });
                }
            });
        }

        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) { runReveal(); io.disconnect(); }
            }, { threshold: 0.15 });
            io.observe(grid);
        } else {
            runReveal();
        }

        cards.forEach(function (card) {
            card.addEventListener('mousemove', function (e) {
                var r = card.getBoundingClientRect();
                var x = e.clientX - r.left;
                var y = e.clientY - r.top;
                var rotateY = ((x / r.width) - 0.5) * 10;
                var rotateX = ((y / r.height) - 0.5) * -10;
                card.style.setProperty('--mx', x + 'px');
                card.style.setProperty('--my', y + 'px');
                card.style.transform = 'perspective(700px) rotateX(' + rotateX.toFixed(2) + 'deg) rotateY(' + rotateY.toFixed(2) + 'deg) translateY(-4px)';
            });
            card.addEventListener('mouseleave', function () { card.style.transform = ''; });
        });
    })();

    /* ================= 3. CAROUSEL & REVEAL PRODUK ================= */
    (function initProductSections() {
        var track = document.getElementById('track-terlaris');
        var nav = document.getElementById('terlaris-nav');
        if (track && nav) {
            if (track.querySelectorAll('.ag-prod-item').length <= 4) nav.style.display = 'none';
            nav.addEventListener('click', function (e) {
                var btn = e.target.closest('.ag-cbtn');
                if (!btn) return;
                var dir = parseInt(btn.dataset.dir, 10) || 1;
                track.scrollBy({ left: dir * (track.clientWidth * 0.78), behavior: 'smooth' });
            });
        }

        document.querySelectorAll('.ag-prod-sec').forEach(function (sec) {
            var items = [].slice.call(sec.querySelectorAll('.ag-prod-item'));
            var done = false;
            function reveal() {
                if (done) return;
                done = true;
                items.forEach(function (el, idx) {
                    if (el.animate) {
                        el.animate([
                            { opacity: 0, transform: 'translateY(20px)' },
                            { opacity: 1, transform: 'translateY(0)' }
                        ], { duration: 460, delay: Math.min(idx, 5) * 75, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' });
                    }
                });
            }
            if ('IntersectionObserver' in window) {
                var obs = new IntersectionObserver(function (entries) {
                    if (entries[0].isIntersecting) { reveal(); obs.disconnect(); }
                }, { threshold: 0.12 });
                obs.observe(sec);
            } else {
                reveal();
            }
        });
    })();

    /* ================= 4. ANIMASI 3 LANGKAH BELANJA ================= */
    (function initStepCards() {
        var grid = document.getElementById('ag-steps-grid');
        if (!grid) return;
        var cards = [].slice.call(grid.querySelectorAll('.ag-step-card'));
        var done = false;
        function revealSteps() {
            if (done) return;
            done = true;
            cards.forEach(function (card, i) {
                if (card.animate) {
                    card.animate([
                        { opacity: 0, transform: 'translateY(24px) scale(0.96)' },
                        { opacity: 1, transform: 'translateY(0) scale(1)' }
                    ], { duration: 520, delay: i * 120, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' });
                }
            });
        }
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) { revealSteps(); io.disconnect(); }
            }, { threshold: 0.18 });
            io.observe(grid);
        } else {
            revealSteps();
        }
    })();

    /* ================= 5. SLIDER HARGA & SLIDER VERTIKAL KATALOG ================= */
    (function initCatalogPage() {
        var mn = document.getElementById('rg-min');
        var mx = document.getElementById('rg-max');
        var lmn = document.getElementById('rg-min-l');
        var lmx = document.getElementById('rg-max-l');
        var fill = document.getElementById('rg-fill');

        if (mn && mx && lmn && lmx && fill) {
            var rp = function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); };
            var syncRange = function (src) {
                var a = +mn.value, b = +mx.value;
                if (a > b) {
                    if (src === mn) { mn.value = b; a = b; }
                    else { mx.value = a; b = a; }
                }
                var top = +mn.max || 1000000;
                fill.style.left = (a / top * 100) + '%';
                fill.style.width = ((b - a) / top * 100) + '%';
                lmn.textContent = rp(a);
                lmx.textContent = rp(b);
            };
            mn.addEventListener('input', function () { syncRange(mn); });
            mx.addEventListener('input', function () { syncRange(mx); });
            syncRange();
        }

        var slider = document.getElementById('kat-slider');
        if (slider) {
            var slides = [].slice.call(slider.querySelectorAll('.ag-kat-slide'));
            var dotsWrap = document.getElementById('kat-dots');
            var progressBar = document.getElementById('kat-progress');
            if (slides.length > 1) {
                var current = 0, duration = 4800, startTime = null, paused = false;
                var dots = slides.map(function (_, i) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'ag-kat-vdot' + (i === 0 ? ' is-active' : '');
                    btn.addEventListener('click', function () { showVerticalSlide(i); });
                    if (dotsWrap) dotsWrap.appendChild(btn);
                    return btn;
                });

                function animateUp(slideEl) {
                    if (slideEl.animate) {
                        slideEl.animate([
                            { opacity: 0, transform: 'translateY(32px)' },
                            { opacity: 1, transform: 'translateY(0)' }
                        ], { duration: 500, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' });
                    }
                    slideEl.querySelectorAll('.ag-v-stagger').forEach(function (el, idx) {
                        if (el.animate) {
                            el.animate([
                                { opacity: 0, transform: 'translateY(22px)' },
                                { opacity: 1, transform: 'translateY(0)' }
                            ], { duration: 520, delay: idx * 80, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'both' });
                        }
                    });
                }

                function showVerticalSlide(index) {
                    current = (index + slides.length) % slides.length;
                    var activeSlide = slides[current];
                    slider.setAttribute('data-active-theme', activeSlide.dataset.theme);
                    slides.forEach(function (s, i) { s.classList.toggle('is-active', i === current); });
                    dots.forEach(function (d, i) { d.classList.toggle('is-active', i === current); });
                    animateUp(activeSlide);
                    startTime = performance.now();
                }

                function tickKat(now) {
                    if (!startTime) startTime = now;
                    if (!paused) {
                        var elapsed = now - startTime;
                        if (progressBar) progressBar.style.width = Math.min((elapsed / duration) * 100, 100) + '%';
                        if (elapsed >= duration) showVerticalSlide(current + 1);
                    } else if (progressBar) {
                        startTime = now - ((parseFloat(progressBar.style.width) || 0) / 100) * duration;
                    }
                    requestAnimationFrame(tickKat);
                }

                slider.addEventListener('mouseenter', function () { paused = true; });
                slider.addEventListener('mouseleave', function () { paused = false; });
                var prevBtn = document.getElementById('kat-prev');
                var nextBtn = document.getElementById('kat-next');
                if (prevBtn) prevBtn.addEventListener('click', function () { showVerticalSlide(current - 1); });
                if (nextBtn) nextBtn.addEventListener('click', function () { showVerticalSlide(current + 1); });

                animateUp(slides[0]);
                requestAnimationFrame(tickKat);
            }
        }
    })();

    /* ================= 6. KALKULATOR PUPUK ================= */
    (function initFertilizerCalculator() {
        var fmt = function (n) { return Math.round(n).toLocaleString('id-ID'); };
        document.querySelectorAll('[data-kalk]').forEach(function (root) {
            var f = function (k) { return root.querySelector('[data-f="' + k + '"]'); };
            var o = function (k) { return root.querySelector('[data-o="' + k + '"]'); };
            var sakKg = parseFloat(root.dataset.sak) || 50;
            var cad = (parseFloat(root.dataset.cad) || 0) / 100;
            var presetBtns = [].slice.call(root.querySelectorAll('[data-set-luas]'));

            function hitung(animate) {
                var luas = Math.max(parseFloat(f('luas').value) || 0, 0);
                var pph = Math.max(parseFloat(f('pph').value) || 0, 0);
                var dosis = parseFloat(f('jenis').value) || 0;
                var pohon = luas * pph, murni = pohon * dosis, cadKg = murni * cad, total = murni + cadKg;
                var sak = Math.ceil(Math.round(total / sakKg * 1e6) / 1e6);

                o('pohon').textContent = fmt(pohon) + ' Pokok';
                o('murni').textContent = fmt(murni) + ' kg';
                o('cad').textContent = fmt(cadKg) + ' kg';
                o('sak').textContent = fmt(sak) + ' Sak';
                o('total').textContent = fmt(sak * sakKg) + ' kg';
                o('dosis').textContent = String(dosis).replace('.', ',');
                o('tombol').textContent = sak > 0 ? 'Cari ' + fmt(sak) + ' Sak Pupuk di Katalog' : 'Cari Pupuk di Katalog';

                presetBtns.forEach(function (btn) {
                    btn.classList.toggle('is-active', Math.abs(parseFloat(btn.dataset.setLuas) - luas) < 0.01);
                });
                if (animate) {
                    ['sak', 'total'].forEach(function (key) {
                        var el = o(key);
                        if (el && el.animate) {
                            el.animate([{ transform: 'scale(1.08)', color: '#ffffff' }, { transform: 'scale(1)', color: '#f7d586' }], { duration: 280 });
                        }
                    });
                }
            }

            presetBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    f('luas').value = parseFloat(btn.dataset.setLuas).toFixed(1);
                    hitung(true);
                });
            });
            root.addEventListener('input', function () { hitung(true); });
            hitung(false);
        });
    })();

    /* ================= 7. KERANJANG BELANJA & CHECKOUT ================= */
    (function initCartPage() {
        // A. Tombol Stepper (- / +)
        document.querySelectorAll('.ag-qty-stepper').forEach(function (stepper) {
            var input = stepper.querySelector('.ag-qty-input');
            if (!input) return;
            stepper.addEventListener('click', function (e) {
                var btn = e.target.closest('.ag-qty-btn');
                if (!btn) return;
                var delta = parseInt(btn.dataset.step, 10) || 0;
                var min = parseInt(input.min, 10) || 1;
                var max = parseInt(input.max, 10) || 9999;
                input.value = Math.min(Math.max((parseInt(input.value, 10) || min) + delta, min), max);
            });
        });

        // B. Metode Pembayaran (VA / QRIS / COD)
        var selMetode = document.getElementById('metodeBayar');
        if (selMetode) {
            var updateMetode = function () {
                var v = selMetode.value;
                var elTf = document.getElementById('infoTransfer');
                var elQris = document.getElementById('infoQris');
                var elCod = document.getElementById('infoCod');
                var elBkt = document.getElementById('blokBukti');
                if (elTf) elTf.style.display = (v === 'Transfer Bank') ? 'block' : 'none';
                if (elQris) elQris.style.display = (v === 'QRIS') ? 'block' : 'none';
                if (elCod) elCod.style.display = (v.indexOf('COD') !== -1) ? 'block' : 'none';
                if (elBkt) elBkt.style.display = (v.indexOf('COD') !== -1) ? 'none' : 'block';
            };
            selMetode.addEventListener('change', updateMetode);
            updateMetode();
        }

        // C. Tombol Salin Virtual Account
        var btnSalin = document.getElementById('btnSalinVa');
        var noVa = document.getElementById('noVaText');
        if (btnSalin && noVa) {
            btnSalin.addEventListener('click', function () {
                var teks = noVa.innerText.trim();
                if (navigator.clipboard) navigator.clipboard.writeText(teks);
                btnSalin.textContent = 'Tersalin!';
                setTimeout(function () { btnSalin.textContent = 'Salin'; }, 2000);
                var toast = document.getElementById('bz-toast');
                if (toast) {
                    toast.textContent = 'Nomor Virtual Account ' + teks + ' berhasil disalin!';
                    toast.classList.add('show');
                    clearTimeout(window.__agToastTimer);
                    window.__agToastTimer = setTimeout(function () { toast.classList.remove('show'); }, 2600);
                }
            });
        }

        // D. Preview Nama File Upload
        var fileInput = document.getElementById('proof_file');
        var fileNameEl = document.getElementById('ag-uz-name');
        if (fileInput && fileNameEl) {
            fileInput.addEventListener('change', function () {
                fileNameEl.textContent = (fileInput.files && fileInput.files[0])
                    ? fileInput.files[0].name
                    : 'Belum ada file dipilih (JPG/PNG)';
            });
        }

        // E. Pilih Item Keranjang (Checkbox) & Hitung Total Real-Time
        var cartApp = document.getElementById('ag-cart-app');
        if (cartApp) {
            var selectAllCb = document.getElementById('ag-select-all');
            var itemRows = [].slice.call(cartApp.querySelectorAll('.ag-cart-item'));
            var itemCbs = [].slice.call(cartApp.querySelectorAll('.ag-item-cb'));
            var selectedCountEl = document.getElementById('ag-selected-count');
            var coQtyEl = document.getElementById('co-item-qty');
            var coSubEl = document.getElementById('co-subtotal');
            var coFeeEl = document.getElementById('co-fee');
            var coTotEl = document.getElementById('co-total');
            var warnBox = document.getElementById('co-warn-box');
            var emptySelBox = document.getElementById('co-empty-select-box');
            var kurangText = document.getElementById('co-kurang-text');
            var hiddenWrap = document.getElementById('ag-selected-inputs');
            var submitBtn = document.getElementById('btnCheckoutSubmit');
            var qrisImg = document.getElementById('qrisImg');

            var feePct = parseFloat(cartApp.dataset.feePct) || 0;
            var minTx = parseFloat(cartApp.dataset.minTx) || 0;
            var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };

            function recalcSelected() {
                var selectedIds = [];
                var subtotal = 0;

                itemRows.forEach(function (row) {
                    var cb = row.querySelector('.ag-item-cb');
                    var checked = cb && cb.checked;
                    row.classList.toggle('is-selected', checked);
                    if (checked) {
                        selectedIds.push(cb.value);
                        subtotal += parseFloat(row.dataset.subtotal) || 0;
                    }
                });

                var count = selectedIds.length;
                var fee = Math.round(subtotal * (feePct / 100));
                var total = subtotal + fee;

                if (selectedCountEl) selectedCountEl.textContent = count;
                if (coQtyEl) coQtyEl.textContent = count;
                if (coSubEl) coSubEl.textContent = rp(subtotal);
                if (coFeeEl) coFeeEl.textContent = rp(fee);
                if (coTotEl) {
                    coTotEl.textContent = rp(total);
                    if (coTotEl.animate) {
                        coTotEl.animate([{ transform: 'scale(1.06)', color: '#ffffff' }, { transform: 'scale(1)', color: '#f7d586' }], { duration: 240 });
                    }
                }

                document.querySelectorAll('.js-dynamic-total').forEach(function (el) { el.textContent = rp(total); });
                if (qrisImg) qrisImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=170x170&data=SAWIT-SUPPLY-QRIS-' + Math.round(total);

                if (hiddenWrap) {
                    hiddenWrap.innerHTML = selectedIds.map(function (id) {
                        return '<input type="hidden" name="selected_ids[]" value="' + id + '">';
                    }).join('');
                }

                if (selectAllCb) selectAllCb.checked = (count > 0 && count === itemCbs.length);

                var valid = true;
                if (count === 0) {
                    valid = false;
                    if (emptySelBox) emptySelBox.style.display = 'block';
                    if (warnBox) warnBox.style.display = 'none';
                } else {
                    if (emptySelBox) emptySelBox.style.display = 'none';
                    if (subtotal < minTx) {
                        valid = false;
                        if (warnBox) warnBox.style.display = 'block';
                        if (kurangText) kurangText.textContent = rp(minTx - subtotal);
                    } else if (warnBox) {
                        warnBox.style.display = 'none';
                    }
                }

                if (submitBtn) {
                    submitBtn.disabled = !valid;
                    submitBtn.textContent = count > 0 ? 'Buat Pesanan Sekarang (' + count + ')' : 'Pilih Produk Dahulu';
                }
            }

            if (selectAllCb) {
                selectAllCb.addEventListener('change', function () {
                    var state = selectAllCb.checked;
                    itemCbs.forEach(function (cb) { cb.checked = state; });
                    recalcSelected();
                });
            }

            itemCbs.forEach(function (cb) { cb.addEventListener('change', recalcSelected); });
            recalcSelected();
        }
    })();
});

/* ================= 8. TOAST FITUR ================= */
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-soon]');
    var el = document.getElementById('bz-toast');
    if (!b || !el) return;
    el.textContent = b.dataset.soon;
    el.classList.add('show');
    clearTimeout(window.__agToastTimer);
    window.__agToastTimer = setTimeout(function () { el.classList.remove('show'); }, 2800);
});

/* ================= HALAMAN DETAIL PRODUK (BUYER) ================= */
document.addEventListener('DOMContentLoaded', function () {
    const qtyInput = document.getElementById('detailQty');
    if (!qtyInput) return;

    const hargaSatuan = parseInt(qtyInput.dataset.harga || '0', 10);
    const maxStok     = Math.max(1, parseInt(qtyInput.dataset.max || '1', 10));
    const qLangsung   = document.getElementById('qtyLangsung');
    const qKeranjang  = document.getElementById('qtyKeranjang');
    const liveSub     = document.getElementById('liveSubtotal');
    const btnMinus    = document.getElementById('btnQtyMinus');
    const btnPlus     = document.getElementById('btnQtyPlus');
    const mainImg     = document.getElementById('detailProductImg');
    const fallbackBox = document.getElementById('fallbackIconBox');

    function formatRupiah(angka) {
        return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function syncQty(val) {
        const clean = Math.min(maxStok, Math.max(1, parseInt(val || '1', 10)));
        qtyInput.value = clean;
        if (qLangsung) qLangsung.value = clean;
        if (qKeranjang) qKeranjang.value = clean;
        if (liveSub) liveSub.textContent = formatRupiah(hargaSatuan * clean);
    }

    if (btnMinus) {
        btnMinus.addEventListener('click', function () {
            syncQty((parseInt(qtyInput.value || '1', 10)) - 1);
        });
    }

    if (btnPlus) {
        btnPlus.addEventListener('click', function () {
            syncQty((parseInt(qtyInput.value || '1', 10)) + 1);
        });
    }

    qtyInput.addEventListener('input', function () {
        syncQty(this.value);
    });

    if (mainImg && fallbackBox) {
        mainImg.addEventListener('error', function () {
            mainImg.style.display = 'none';
            fallbackBox.classList.remove('is-hidden');
        });
    }
});