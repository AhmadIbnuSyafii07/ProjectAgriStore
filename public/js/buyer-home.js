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
            btn.addEventListener('click', function () {
                showSlide(i);
            });
            dotsWrap.appendChild(btn);
            return btn;
        });

        function animateSlideElements(slideEl) {
            var items = slideEl.querySelectorAll('.ag-stagger');
            items.forEach(function (el, index) {
                if (el.animate) {
                    el.animate([
                        { opacity: 0, transform: 'translateY(14px)' },
                        { opacity: 1, transform: 'translateY(0)' }
                    ], {
                        duration: 480,
                        delay: index * 75,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        fill: 'both'
                    });
                }
            });
        }

        function showSlide(index) {
            current = (index + slides.length) % slides.length;
            var activeSlide = slides[current];

            slider.setAttribute('data-active-theme', activeSlide.dataset.theme);

            slides.forEach(function (s, i) {
                s.classList.toggle('is-active', i === current);
            });
            dots.forEach(function (d, i) {
                d.classList.toggle('is-active', i === current);
            });

            animateSlideElements(activeSlide);
            startTime = performance.now();
        }

        function tick(now) {
            if (!startTime) startTime = now;
            if (!paused) {
                var elapsed = now - startTime;
                var pct = Math.min((elapsed / duration) * 100, 100);
                if (progressBar) progressBar.style.width = pct + '%';

                if (elapsed >= duration) {
                    showSlide(current + 1);
                }
            } else if (progressBar) {
                startTime = now - ((parseFloat(progressBar.style.width) || 0) / 100) * duration;
            }
            requestAnimationFrame(tick);
        }

        slider.addEventListener('mousemove', function (e) {
            var rect = slider.getBoundingClientRect();
            var relX = (e.clientX - rect.left) / rect.width - 0.5;
            var relY = (e.clientY - rect.top) / rect.height - 0.5;

            var activeSlide = slides[current];
            var bg = activeSlide.querySelector('.ag-parallax-bg');
            var fg = activeSlide.querySelector('.ag-parallax-fg');

            if (bg) bg.style.transform = 'translate3d(' + (relX * -22) + 'px, ' + (relY * -14) + 'px, 0)';
            if (fg) fg.style.transform = 'translate3d(' + (relX * 12) + 'px, ' + (relY * 8) + 'px, 0)';
        });

        slider.addEventListener('mouseleave', function () {
            paused = false;
            var activeSlide = slides[current];
            var bg = activeSlide.querySelector('.ag-parallax-bg');
            var fg = activeSlide.querySelector('.ag-parallax-fg');
            if (bg) bg.style.transform = '';
            if (fg) fg.style.transform = '';
        });

        slider.addEventListener('mouseenter', function () {
            paused = true;
        });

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
                    ], {
                        duration: 520,
                        delay: i * 85,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        fill: 'both'
                    });
                }
            });
        }

        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) {
                    runReveal();
                    io.disconnect();
                }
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

            card.addEventListener('mouseleave', function () {
                card.style.transform = '';
            });
        });
    })();

    /* ================= 3. CAROUSEL & REVEAL PRODUK ================= */
    (function initProductSections() {
        var track = document.getElementById('track-terlaris');
        var nav = document.getElementById('terlaris-nav');
        if (track && nav) {
            var totalItems = track.querySelectorAll('.ag-prod-item').length;
            if (totalItems <= 4) {
                nav.style.display = 'none';
            }
            nav.addEventListener('click', function (e) {
                var btn = e.target.closest('.ag-cbtn');
                if (!btn) return;
                var dir = parseInt(btn.dataset.dir, 10) || 1;
                var step = track.clientWidth * 0.78;
                track.scrollBy({ left: dir * step, behavior: 'smooth' });
            });
        }

        var sections = document.querySelectorAll('.ag-prod-sec');
        sections.forEach(function (sec) {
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
                        ], {
                            duration: 460,
                            delay: Math.min(idx, 5) * 75,
                            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                            fill: 'both'
                        });
                    }
                });
            }

            if ('IntersectionObserver' in window) {
                var obs = new IntersectionObserver(function (entries) {
                    if (entries[0].isIntersecting) {
                        reveal();
                        obs.disconnect();
                    }
                }, { threshold: 0.12 });
                obs.observe(sec);
            } else {
                reveal();
            }
        });
    })();

        document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-soon]');
        var el = document.getElementById('bz-toast');
        if (!b || !el) return;
        el.textContent = b.dataset.soon;
        el.classList.add('show');
        clearTimeout(window.__agToastTimer);
        window.__agToastTimer = setTimeout(function () {
            el.classList.remove('show');
        }, 2800);
    });

    /* ================= 5. ANIMASI 3 LANGKAH BELANJA ================= */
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
                    ], {
                        duration: 520,
                        delay: i * 120,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        fill: 'both'
                    });
                }
            });
        }

        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) {
                    revealSteps();
                    io.disconnect();
                }
            }, { threshold: 0.18 });
            io.observe(grid);
        } else {
            revealSteps();
        }
    })();

    /* ================= 6. SLIDER HARGA & ANIMASI KATALOG ================= */
    (function initCatalogPage() {
        // A. Sinkronisasi Dual Range Slider Harga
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

        // B. Animasi Staggered Reveal Kartu Produk di Katalog
        var katGrid = document.getElementById('ag-kat-grid');
        if (katGrid) {
            var items = [].slice.call(katGrid.querySelectorAll('.ag-prod-item'));
            items.forEach(function (el, idx) {
                if (el.animate) {
                    el.animate([
                        { opacity: 0, transform: 'translateY(18px) scale(0.98)' },
                        { opacity: 1, transform: 'translateY(0) scale(1)' }
                    ], {
                        duration: 440,
                        delay: Math.min(idx, 11) * 55,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        fill: 'both'
                    });
                }
            });
        }
    })();

    /* ================= 7. SLIDER VERTIKAL NAIK KE ATAS (KATALOG) ================= */
    (function initCatalogVerticalSlider() {
        var slider = document.getElementById('kat-slider');
        if (!slider) return;

        var slides = [].slice.call(slider.querySelectorAll('.ag-kat-slide'));
        var dotsWrap = document.getElementById('kat-dots');
        var progressBar = document.getElementById('kat-progress');
        if (slides.length <= 1) return;

        var current = 0;
        var duration = 4800;
        var startTime = null;
        var paused = false;

        var dots = slides.map(function (_, i) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ag-kat-vdot' + (i === 0 ? ' is-active' : '');
            btn.setAttribute('aria-label', 'Banner ' + (i + 1));
            btn.addEventListener('click', function () {
                showVerticalSlide(i);
            });
            dotsWrap.appendChild(btn);
            return btn;
        });

        function animateUp(slideEl) {
            // Slide keseluruhan meluncur naik dari bawah ke posisi normal
            if (slideEl.animate) {
                slideEl.animate([
                    { opacity: 0, transform: 'translateY(32px)' },
                    { opacity: 1, transform: 'translateY(0)' }
                ], {
                    duration: 500,
                    easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                    fill: 'both'
                });
            }

            // Elemen di dalamnya naik berurutan (staggered upward)
            var parts = slideEl.querySelectorAll('.ag-v-stagger');
            parts.forEach(function (el, idx) {
                if (el.animate) {
                    el.animate([
                        { opacity: 0, transform: 'translateY(22px)' },
                        { opacity: 1, transform: 'translateY(0)' }
                    ], {
                        duration: 520,
                        delay: idx * 80,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        fill: 'both'
                    });
                }
            });
        }

        function showVerticalSlide(index) {
            current = (index + slides.length) % slides.length;
            var activeSlide = slides[current];

            slider.setAttribute('data-active-theme', activeSlide.dataset.theme);

            slides.forEach(function (s, i) {
                s.classList.toggle('is-active', i === current);
            });
            dots.forEach(function (d, i) {
                d.classList.toggle('is-active', i === current);
            });

            animateUp(activeSlide);
            startTime = performance.now();
        }

        function tick(now) {
            if (!startTime) startTime = now;
            if (!paused) {
                var elapsed = now - startTime;
                var pct = Math.min((elapsed / duration) * 100, 100);
                if (progressBar) progressBar.style.width = pct + '%';

                if (elapsed >= duration) {
                    showVerticalSlide(current + 1);
                }
            } else if (progressBar) {
                startTime = now - ((parseFloat(progressBar.style.width) || 0) / 100) * duration;
            }
            requestAnimationFrame(tick);
        }

        slider.addEventListener('mouseenter', function () { paused = true; });
        slider.addEventListener('mouseleave', function () { paused = false; });

        var prevBtn = document.getElementById('kat-prev');
        var nextBtn = document.getElementById('kat-next');
        if (prevBtn) prevBtn.addEventListener('click', function () { showVerticalSlide(current - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { showVerticalSlide(current + 1); });

        animateUp(slides[0]);
        requestAnimationFrame(tick);
    })();
});