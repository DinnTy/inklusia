/*!
 * INKLUSIA — lapisan gerak & interaksi ("Neo Ceria")
 * - Lenis: smooth scroll
 * - GSAP + ScrollTrigger: judul muncul per kata saat digulir, parallax hero, kartu peran bertumpuk
 * - Motion (motion.dev): animasi masuk kartu + hover pegas, tombol magnet
 * - Skeleton shimmer: saat berpindah halaman & saat gambar dimuat
 *
 * Prinsip: progressive enhancement. Tanpa pustaka CDN (offline) semua konten tetap tampil
 * dan memakai animasi CSS ringan. Mode "Kurangi animasi" (a11y) & prefers-reduced-motion dihormati.
 * Skrip ini tidak mengubah data, form, atau rute apa pun.
 */
(function () {
    'use strict';

    var html = document.documentElement;
    var mq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
    function reduced() { return html.classList.contains('a11y-reduce-motion') || mq.matches; }
    function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
    function isTouch() { return window.matchMedia && window.matchMedia('(hover: none)').matches; }

    var G = window.gsap;
    var ST = window.ScrollTrigger;
    var M = window.Motion && typeof window.Motion.animate === 'function' ? window.Motion : null;
    if (G && ST) { try { G.registerPlugin(ST); } catch (e) { ST = null; } }
    var hasGsap = !!(G && ST);
    if (!hasGsap || !M) html.classList.add('ik-css-anim');
    html.classList.add('ik-js');

    var EXCLUDE = '.modal, .offcanvas, .dropdown-menu, .a11y-panel, [data-no-motion]';

    /* ------------------------------------------------------------------ Lenis */
    var lenis = null;
    var lenisTick = null;
    function startLenis() {
        if (lenis || reduced() || typeof window.Lenis !== 'function') return;
        try {
            lenis = new window.Lenis({
                duration: 1.15,
                easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
                smoothWheel: true,
                prevent: function (node) {
                    return !!(node && node.closest && node.closest('[data-lenis-prevent], .modal, .offcanvas, .dropdown-menu, .table-responsive, .ik-carousel-track, .inko-log, textarea, select'));
                }
            });
        } catch (e) { lenis = null; return; }
        if (hasGsap) {
            lenis.on('scroll', ST.update);
            lenisTick = function (time) { if (lenis) lenis.raf(time * 1000); };
            G.ticker.add(lenisTick);
            G.ticker.lagSmoothing(0);
        } else {
            var loop = function (t) { if (!lenis) return; lenis.raf(t); requestAnimationFrame(loop); };
            requestAnimationFrame(loop);
        }
    }
    function stopLenis() {
        if (!lenis) return;
        if (hasGsap && lenisTick) G.ticker.remove(lenisTick);
        try { lenis.destroy(); } catch (e) { /* abaikan */ }
        lenis = null;
        html.classList.remove('lenis', 'lenis-smooth', 'lenis-stopped');
    }
    function lenisPreventAreas() {
        $all('.modal, .offcanvas, .dropdown-menu, .table-responsive, .ik-carousel-track, .inko-log, .chat-thread, textarea')
            .forEach(function (el) { el.setAttribute('data-lenis-prevent', ''); });
    }
    function bindLenisPause() {
        ['show.bs.modal', 'show.bs.offcanvas'].forEach(function (ev) {
            document.addEventListener(ev, function () { if (lenis) lenis.stop(); });
        });
        ['hidden.bs.modal', 'hidden.bs.offcanvas'].forEach(function (ev) {
            document.addEventListener(ev, function () { if (lenis) lenis.start(); });
        });
        // Tautan jangkar (#fitur) ikut halus; skip-link tetap memakai perilaku bawaan.
        document.addEventListener('click', function (e) {
            var a = e.target.closest && e.target.closest('a[href^="#"]');
            if (!a || !lenis || a.classList.contains('skip-link') || a.hasAttribute('data-bs-toggle')) return;
            var id = a.getAttribute('href');
            if (id.length < 2) return;
            var target = document.querySelector(id);
            if (!target) return;
            e.preventDefault();
            lenis.scrollTo(target, { offset: -90 });
            if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
            setTimeout(function () { target.focus({ preventScroll: true }); }, 900);
        });
    }

    /* ------------------------------------------------------------- Pecah judul */
    var SPLIT_SELECTOR = '[data-split], .ik-page-title, .ik-section-title, .section-title, .ik-hello-title, .hello-banner h1, .ik-auth-art h2';

    function splitWords(el) {
        if (el.getAttribute('data-split-done')) return [];
        var text = (el.textContent || '').replace(/\s+/g, ' ').trim();
        if (!text) return [];
        var interactive = el.querySelector('a, button, input, select, textarea');
        if (!interactive && !el.hasAttribute('aria-label')) el.setAttribute('aria-label', text);
        var i = 0;
        var words = [];
        (function walk(node) {
            Array.prototype.slice.call(node.childNodes).forEach(function (n) {
                if (n.nodeType === 3) {
                    var parts = n.textContent.split(/(\s+)/);
                    if (parts.join('').trim() === '') return;
                    var frag = document.createDocumentFragment();
                    parts.forEach(function (p) {
                        if (!p) return;
                        if (/^\s+$/.test(p)) { frag.appendChild(document.createTextNode(' ')); return; }
                        var w = document.createElement('span');
                        w.className = 'ik-w';
                        if (!interactive) w.setAttribute('aria-hidden', 'true');
                        var inner = document.createElement('span');
                        inner.className = 'ik-wi';
                        inner.style.setProperty('--i', i++);
                        inner.textContent = p;
                        w.appendChild(inner);
                        frag.appendChild(w);
                        words.push(inner);
                    });
                    n.parentNode.replaceChild(frag, n);
                } else if (n.nodeType === 1 && !n.matches('i, svg, .badge, .ik-w, .visually-hidden, script, style')) {
                    walk(n);
                }
            });
        })(el);
        el.setAttribute('data-split-done', '1');
        el.classList.add('ik-split');
        return words;
    }

    function initHeadings() {
        var heads = $all(SPLIT_SELECTOR).filter(function (el) { return !el.closest(EXCLUDE); });
        if (reduced()) { heads.forEach(function (h) { h.classList.add('ik-split'); }); return; }

        heads.forEach(function (el) {
            var scrub = el.getAttribute('data-split') === 'scrub';
            var words = splitWords(el);
            if (!words.length) return;
            if (scrub) el.classList.add('ik-split-scrub');

            if (hasGsap) {
                if (scrub) {
                    G.fromTo(words, { opacity: 0.14 }, {
                        opacity: 1, ease: 'none', stagger: 0.08,
                        scrollTrigger: { trigger: el, start: 'top 82%', end: 'bottom 42%', scrub: 0.6 }
                    });
                } else {
                    G.from(words, {
                        yPercent: 115, rotate: 5, opacity: 0, duration: 0.9, ease: 'expo.out',
                        stagger: Math.min(0.07, 0.9 / words.length),
                        scrollTrigger: { trigger: el, start: 'top 90%', once: true }
                    });
                }
            } else {
                observeOnce(el, function () { el.classList.add('is-in'); }, scrub ? '0px 0px -30% 0px' : '0px 0px -8% 0px');
            }
        });

        // Sorotan kuning di judul hero "digambar" dari kiri.
        $all('.lp-hl').forEach(function (hl) {
            if (hasGsap) {
                G.fromTo(hl, { '--hl-scale': 0 }, { '--hl-scale': 1, duration: 0.9, delay: 0.55, ease: 'expo.out' });
            }
        });
    }

    function observeOnce(el, cb, margin) {
        if (!('IntersectionObserver' in window)) { cb(); return; }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) { if (en.isIntersecting) { cb(); io.disconnect(); } });
        }, { rootMargin: margin || '0px 0px -10% 0px' });
        io.observe(el);
    }

    /* ------------------------------------------------------ Kartu: masuk + hover */
    var CARD_SELECTOR = [
        '.card', '.topic-tile', '.ik-slide', '.lp-feature', '.lp-stat', '.lp-principle', '.lp-tips li',
        '.badge-card', '.hello-banner', '.empty-state', '.lp-cta-box', '[data-reveal]', '.alert:not(.alert-dismissible)'
    ].join(',');
    var HOVER_SELECTOR = '.card-hover, .material-card, .stat-card, .topic-tile, .ik-slide, .lp-feature, .lp-stat, .rec-card, .badge-card, .lp-role .role-art';

    function initCards() {
        if (reduced()) return;
        var els = $all(CARD_SELECTOR).filter(function (el) {
            if (el.closest(EXCLUDE)) return false;
            if (el.parentElement && el.parentElement.closest('.card, [data-reveal], .lp-role')) return false; // hanya level teratas
            if (el.closest('.lp-role')) return false;
            return true;
        });
        var queue = [];
        var flushScheduled = false;
        function flush() {
            flushScheduled = false;
            queue.sort(function (a, b) {
                var ra = a.getBoundingClientRect(), rb = b.getBoundingClientRect();
                return (ra.top - rb.top) || (ra.left - rb.left);
            });
            queue.forEach(function (el, idx) { enter(el, Math.min(idx, 8) * 0.07); });
            queue = [];
        }
        function enter(el, delay) {
            if (M) {
                try {
                    M.animate(el, { opacity: [0, 1], y: [38, 0], scale: [0.96, 1], rotate: [-1.2, 0] },
                        { duration: 0.75, delay: delay, ease: [0.22, 1, 0.36, 1] });
                } catch (err) { el.style.opacity = ''; }
            } else {
                el.style.setProperty('--d', Math.round(delay * 1000) + 'ms');
                el.classList.add('ik-in');
            }
        }
        if (!('IntersectionObserver' in window)) return;
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) return;
                io.unobserve(en.target);
                queue.push(en.target);
                if (!flushScheduled) { flushScheduled = true; requestAnimationFrame(flush); }
            });
        }, { rootMargin: '0px 0px -6% 0px', threshold: 0.01 });

        els.forEach(function (el) {
            if (M) el.style.opacity = '0'; else el.classList.add('ik-pre');
            io.observe(el);
        });
        // Pengaman: jangan pernah biarkan kartu tersembunyi.
        setTimeout(function () {
            els.forEach(function (el) {
                if (M && el.style.opacity === '0' && el.getBoundingClientRect().top < window.innerHeight) enter(el, 0);
            });
        }, 2500);
    }

    function initHover() {
        if (reduced() || isTouch()) return;
        $all(HOVER_SELECTOR).forEach(function (el) {
            if (el.closest(EXCLUDE)) return;
            var tilt = (Math.random() > 0.5 ? 1 : -1) * (0.5 + Math.random() * 0.6);
            el.addEventListener('pointerenter', function () {
                if (reduced()) return;
                if (M) M.animate(el, { rotate: tilt, scale: 1.015 }, { type: 'spring', stiffness: 380, damping: 18 });
            });
            el.addEventListener('pointerleave', function () {
                if (M) M.animate(el, { rotate: 0, scale: 1 }, { type: 'spring', stiffness: 300, damping: 20 });
            });
        });
    }

    /* -------------------------------------------------------------- Tombol */
    function initButtons() {
        // Riak saat ditekan (semua tombol)
        document.addEventListener('pointerdown', function (e) {
            if (reduced()) return;
            var btn = e.target.closest && e.target.closest('.btn:not(.btn-link):not(.btn-close)');
            if (!btn || btn.disabled) return;
            var wrap = btn.querySelector(':scope > .ik-ripple-wrap');
            if (!wrap) {
                wrap = document.createElement('span');
                wrap.className = 'ik-ripple-wrap';
                wrap.setAttribute('aria-hidden', 'true');
                btn.appendChild(wrap);
            }
            var r = btn.getBoundingClientRect();
            var size = Math.max(r.width, r.height);
            var dot = document.createElement('span');
            dot.className = 'ik-ripple';
            dot.style.width = dot.style.height = size + 'px';
            dot.style.left = (e.clientX - r.left - size / 2) + 'px';
            dot.style.top = (e.clientY - r.top - size / 2) + 'px';
            wrap.appendChild(dot);
            setTimeout(function () { dot.remove(); }, 650);
        }, { passive: true });

        // Label berguling untuk tombol landing bertanda data-roll
        $all('.btn[data-roll]').forEach(function (btn) {
            var label = btn.querySelector('.btn-label');
            if (!label || label.querySelector('.ik-roll')) return;
            var t = label.textContent;
            label.innerHTML = '';
            var roll = document.createElement('span');
            roll.className = 'ik-roll';
            var a = document.createElement('span'); a.textContent = t;
            var b = document.createElement('span'); b.textContent = t; b.setAttribute('aria-hidden', 'true');
            roll.appendChild(a); roll.appendChild(b);
            label.appendChild(roll);
        });

        // Efek magnet pada tombol besar
        if (isTouch()) return;
        $all('.btn-lg, .btn[data-magnetic]').forEach(function (btn) {
            if (btn.closest(EXCLUDE)) return;
            btn.addEventListener('pointermove', function (e) {
                if (reduced()) return;
                var r = btn.getBoundingClientRect();
                var x = ((e.clientX - r.left) / r.width - 0.5) * 10;
                var y = ((e.clientY - r.top) / r.height - 0.5) * 8;
                if (M) M.animate(btn, { x: x, y: y }, { type: 'spring', stiffness: 260, damping: 16 });
                else if (G) G.to(btn, { x: x, y: y, duration: 0.3, ease: 'power3.out' });
            });
            btn.addEventListener('pointerleave', function () {
                if (M) M.animate(btn, { x: 0, y: 0 }, { type: 'spring', stiffness: 260, damping: 14 });
                else if (G) G.to(btn, { x: 0, y: 0, duration: 0.5, ease: 'elastic.out(1, .4)' });
            });
        });
    }

    /* ------------------------------------------------------------- Landing */
    function initLanding() {
        var scene = document.querySelector('[data-parallax-scene]');
        if (!scene || reduced()) return;
        var layers = $all('.lp-layer', scene);

        if (hasGsap) {
            layers.forEach(function (layer) {
                var depth = parseFloat(layer.getAttribute('data-depth')) || 0.3;
                G.to(layer, {
                    yPercent: (1 - depth) * 14, ease: 'none',
                    scrollTrigger: { trigger: scene, start: 'top top+=80', end: 'bottom top', scrub: true }
                });
            });
            G.to('.lp-art .lp-sticker', {
                y: function (i) { return -40 - i * 18; }, ease: 'none',
                scrollTrigger: { trigger: scene, start: 'top top+=80', end: 'bottom top', scrub: true }
            });

            // Masuknya hero
            var tl = G.timeline({ defaults: { ease: 'expo.out' } });
            tl.fromTo(scene, { clipPath: 'inset(12% 12% 12% 12% round 32px)', scale: 0.94 }, { clipPath: 'inset(0% 0% 0% 0% round 32px)', scale: 1, duration: 1.2, clearProps: 'clipPath' })
              .from($all('.lp-layer-kids .lp-kid', scene), { y: 140, duration: 1.1, stagger: 0.12 }, '-=0.9')
              .from('.lp-art .lp-sticker', { scale: 0, rotate: -20, duration: 0.7, stagger: 0.08, ease: 'back.out(2)' }, '-=0.7')
              .from('.lp-hero .lp-kicker, .lp-hero .lp-lead, .lp-hero .lp-cta > *, .lp-hero .lp-quote', { y: 26, opacity: 0, duration: 0.8, stagger: 0.08 }, 0.25);

            // Kartu peran bertumpuk: kartu sebelumnya mengecil saat kartu berikutnya menutupinya.
            var roles = $all('.lp-role');
            roles.forEach(function (card, i) {
                var next = roles[i + 1];
                if (!next || window.innerWidth < 576) return;
                G.to(card, {
                    scale: 0.94, opacity: 0.55, ease: 'none',
                    scrollTrigger: { trigger: next, start: 'top bottom', end: 'top 25%', scrub: true }
                });
            });
            $all('.lp-role .role-art svg').forEach(function (svg) {
                G.from(svg, { y: 60, rotate: -6, scale: 0.9, ease: 'none', scrollTrigger: { trigger: svg, start: 'top bottom', end: 'center center', scrub: true } });
            });

            // Marquee ikut kecepatan gulir
            $all('.lp-marquee').forEach(function (m, i) {
                G.fromTo(m, { xPercent: i % 2 ? -3 : 3 }, { xPercent: i % 2 ? 3 : -3, ease: 'none', scrollTrigger: { trigger: m, start: 'top bottom', end: 'bottom top', scrub: true } });
            });

            // CTA muncul membesar
            var cta = document.querySelector('.lp-cta-box');
            if (cta) G.from(cta, { scale: 0.9, rotate: -2, ease: 'none', scrollTrigger: { trigger: cta, start: 'top bottom', end: 'top 40%', scrub: true } });
        }

        // Parallax pointer
        if (!isTouch()) {
            scene.addEventListener('pointermove', function (e) {
                if (reduced()) return;
                var r = scene.getBoundingClientRect();
                var px = (e.clientX - r.left) / r.width - 0.5;
                var py = (e.clientY - r.top) / r.height - 0.5;
                layers.forEach(function (layer) {
                    var d = parseFloat(layer.getAttribute('data-depth')) || 0.3;
                    if (hasGsap) G.to(layer, { x: px * d * 26, y: py * d * 16, duration: 0.8, ease: 'power3.out' });
                    else layer.style.translate = (px * d * 26) + 'px ' + (py * d * 16) + 'px';
                });
            });
            scene.addEventListener('pointerleave', function () {
                layers.forEach(function (layer) {
                    if (hasGsap) G.to(layer, { x: 0, y: 0, duration: 1, ease: 'elastic.out(1, .5)' });
                    else layer.style.translate = '';
                });
            });
        }
    }

    /* ---------------------------------------------------------- Hitung angka */
    function initCounters() {
        var fmt = window.Intl ? new Intl.NumberFormat('id-ID') : null;
        $all('[data-count]').forEach(function (el) {
            var target = parseInt(el.getAttribute('data-count'), 10);
            if (!isFinite(target) || target <= 0 || reduced()) return;
            observeOnce(el, function () {
                var start = performance.now();
                var dur = Math.min(1800, 700 + target * 20);
                el.setAttribute('aria-live', 'off');
                (function tick(now) {
                    var p = Math.min(1, (now - start) / dur);
                    var v = Math.round(target * (1 - Math.pow(1 - p, 4)));
                    el.textContent = fmt ? fmt.format(v) : String(v);
                    if (p < 1) requestAnimationFrame(tick);
                })(start);
            }, '0px 0px -10% 0px');
        });
    }

    /* ------------------------------------------------------- Skeleton shimmer */
    function skeletonMarkup() {
        var cards = '';
        for (var i = 0; i < 4; i++) cards += '<div class="sk-card"><div class="ik-skel b"></div><div class="ik-skel l"></div><div class="ik-skel l short"></div></div>';
        return '<div class="ik-skel t"></div><div class="ik-skel s"></div>' +
            '<div class="sk-row">' + cards + '</div>' +
            '<div class="sk-row"><div class="sk-card"><div class="ik-skel big"></div></div><div class="sk-card"><div class="ik-skel l"></div><div class="ik-skel l"></div><div class="ik-skel l short"></div><div class="ik-skel l"></div></div></div>';
    }
    function showPageSkeleton() {
        var main = document.getElementById('main-content');
        if (!main || main.classList.contains('ik-is-loading')) return;
        var line = document.querySelector('.ik-topline');
        if (!line) { line = document.createElement('div'); line.className = 'ik-topline'; line.setAttribute('aria-hidden', 'true'); document.body.appendChild(line); }
        requestAnimationFrame(function () { line.classList.add('go'); });
        var sk = document.createElement('div');
        sk.className = 'ik-page-skeleton';
        sk.setAttribute('role', 'status');
        sk.innerHTML = '<span class="visually-hidden">Memuat halaman…</span>' + skeletonMarkup();
        main.appendChild(sk);
        main.classList.add('ik-is-loading');
        main.setAttribute('aria-busy', 'true');
    }
    function hidePageSkeleton() {
        var main = document.getElementById('main-content');
        if (!main) return;
        main.classList.remove('ik-is-loading');
        main.removeAttribute('aria-busy');
        $all('.ik-page-skeleton', main).forEach(function (n) { n.remove(); });
        var line = document.querySelector('.ik-topline');
        if (line) line.remove();
    }
    function initSkeleton() {
        var timer = null;
        // Hanya untuk halaman aplikasi (dashboard) agar landing tetap terasa instan.
        if (!document.querySelector('.app-shell')) return;
        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            var a = e.target.closest && e.target.closest('a[href]');
            if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle') || a.hasAttribute('data-no-skeleton')) return;
            var href = a.getAttribute('href');
            if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) return;
            var url;
            try { url = new URL(a.href, location.href); } catch (err) { return; }
            if (url.origin !== location.origin) return;
            if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
            if (/\.(pdf|zip|docx?|xlsx?|pptx?|mp3|mp4|png|jpe?g)$/i.test(url.pathname)) return;
            clearTimeout(timer);
            timer = setTimeout(showPageSkeleton, 140);
        });
        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (e.defaultPrevented || !f || (f.method || 'get').toLowerCase() !== 'get' || f.target === '_blank') return;
            clearTimeout(timer);
            timer = setTimeout(showPageSkeleton, 140);
        });
        window.addEventListener('pageshow', function () { clearTimeout(timer); hidePageSkeleton(); });
        window.addEventListener('pagehide', function () { clearTimeout(timer); });
    }
    function initImageShimmer() {
        $all('main img').forEach(function (img) {
            if (img.complete && img.naturalWidth) return;
            img.classList.add('ik-img-loading');
            var done = function () { img.classList.remove('ik-img-loading'); };
            img.addEventListener('load', done, { once: true });
            img.addEventListener('error', done, { once: true });
        });
    }

    /* ---------------------------------------------------------- Navbar publik */
    function initNav() {
        var wrap = document.querySelector('.ik-nav-wrap');
        if (!wrap) return;
        var on = function () { wrap.classList.toggle('is-scrolled', window.scrollY > 24); };
        window.addEventListener('scroll', on, { passive: true });
        on();
    }

    /* ---------------------------------------------- Ikuti perubahan mode a11y */
    function watchA11y() {
        var last = reduced();
        var mo = new MutationObserver(function () {
            var now = reduced();
            if (now === last) return;
            last = now;
            if (now) {
                stopLenis();
                if (hasGsap) { ST.getAll().forEach(function (t) { t.kill(true); }); G.globalTimeline.progress(1); }
                $all('[style*="opacity"]').forEach(function (el) { if (el.style.opacity === '0') el.style.opacity = ''; });
                $all('.ik-pre').forEach(function (el) { el.classList.add('ik-in'); });
                $all('.ik-wi').forEach(function (w) { w.style.transform = ''; w.style.opacity = ''; });
            } else {
                startLenis();
            }
        });
        mo.observe(html, { attributes: true, attributeFilter: ['class'] });
    }

    /* ----------------------------------------------------------------- Mulai */
    function boot() {
        try { lenisPreventAreas(); startLenis(); bindLenisPause(); } catch (e) { /* lanjutkan tanpa Lenis */ }
        try { initHeadings(); } catch (e) { $all(SPLIT_SELECTOR).forEach(function (h) { h.classList.add('ik-split'); }); }
        try { initCards(); } catch (e) { /* konten tetap tampil */ }
        try { initHover(); } catch (e) {}
        try { initButtons(); } catch (e) {}
        try { initLanding(); } catch (e) {}
        try { initCounters(); } catch (e) {}
        try { initSkeleton(); initImageShimmer(); } catch (e) {}
        try { initNav(); watchA11y(); } catch (e) {}
        html.classList.add('ik-ready');
        if (hasGsap) {
            window.addEventListener('load', function () { ST.refresh(); });
            if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { ST.refresh(); });
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
