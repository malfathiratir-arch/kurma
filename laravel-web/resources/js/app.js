import Alpine from 'alpinejs';
import Lenis from 'lenis';
import * as XLSX from 'xlsx';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.XLSX = XLSX;
window.refreshLucideIcons = () => createIcons({ icons });

// Global CSRF-aware BFF request helper
window.kurmaApi = async function (method, path, body = null) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isFormData = body instanceof FormData;
    const headers = {
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json',
    };
    if (!isFormData && body !== null) {
        headers['Content-Type'] = 'application/json';
    }

    const opts = { method: method.toUpperCase(), headers };
    if (body !== null && method.toUpperCase() !== 'GET') {
        opts.body = isFormData ? body : JSON.stringify(body);
    }

    const res = await fetch('/bff' + path, opts);
    const rawText = await res.text();
    let data = {};
    try {
        data = rawText ? JSON.parse(rawText) : {};
    } catch {
        data = {};
    }
    if (!res.ok) {
        if (res.status === 401) {
            window.location.href = '/login';
        }
        throw new Error(data.message || (rawText && rawText.slice(0, 140)) || `Permintaan gagal (${res.status})`);
    }
    return data;
};

// Lightweight editorial toast helper
window.kurmaToast = function (message, type = 'success') {
    const root = document.getElementById('kurma-toast-root');
    if (!root) return;

    const item = document.createElement('div');
    const isError = type === 'error';
    item.className = `pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-2xl border backdrop-blur-xl text-sm font-medium shadow-2xl transition-all duration-300 translate-y-2 opacity-0 ${
        isError
            ? 'bg-red-950/90 text-red-100 border-red-500/40'
            : 'bg-[#120C08]/92 text-[#FFF7ED] border-orange-400/35'
    }`;

    const dot = document.createElement('span');
    dot.className = `w-2 h-2 rounded-full flex-shrink-0 ${isError ? 'bg-red-400' : 'bg-orange-400 shadow-[0_0_8px_rgba(251,146,60,0.9)]'}`;
    const txt = document.createElement('span');
    txt.textContent = message;

    item.appendChild(dot);
    item.appendChild(txt);
    root.appendChild(item);

    requestAnimationFrame(() => {
        item.classList.remove('translate-y-2', 'opacity-0');
    });

    setTimeout(() => {
        item.classList.add('translate-y-2', 'opacity-0');
        setTimeout(() => item.remove(), 260);
    }, 3400);
};

// Format date in Indonesian on client side
window.formatTanggalID = function (dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};

window.formatRupiah = function (num) {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
};

Alpine.start();

function initKurmaMotion() {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const curtain = document.getElementById('kurma-intro-curtain');
    const veil = document.getElementById('kurma-page-veil');
    const progressEl = document.getElementById('kurma-scroll-progress');
    const backTopBtn = document.getElementById('kurma-back-top');
    const backTopRing = document.getElementById('kurma-back-top-ring');
    const navEl = document.querySelector('header.liquid-nav');

    // Clear silk veil cleanly on bfcache back/forward restoration
    window.addEventListener('pageshow', () => {
        if (veil) veil.classList.remove('is-active');
    });

    // 1. Lenis Buttery Smooth Scroll Engine
    let lenis = null;
    if (!prefersReduced) {
        // Prevent outer smooth scroll from hijacking nested scrollable panels/modals
        document.querySelectorAll('.overflow-y-auto, .overflow-x-auto, [role="dialog"]').forEach((el) => {
            if (!el.hasAttribute('data-lenis-prevent')) {
                el.setAttribute('data-lenis-prevent', '');
            }
        });

        lenis = new Lenis({
            duration: 1.15,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            orientation: 'vertical',
            gestureOrientation: 'vertical',
            smoothWheel: true,
            wheelMultiplier: 0.95,
            touchMultiplier: 1.4,
        });
        window.kurmaLenis = lenis;

        function raf(time) {
            lenis.raf(time);
            requestAnimationFrame(raf);
        }
        requestAnimationFrame(raf);
    }

    // 2. Scroll Progress, Navbar Morph, Back-to-Top Ring & GPU Parallax
    const parallaxNodes = Array.from(document.querySelectorAll('[data-parallax]'));
    const ringCircumference = 125.66; // 2 * pi * 20

    function updateScrollEffects(scrollY) {
        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        const ratio = Math.min(1, Math.max(0, scrollY / maxScroll));

        if (progressEl) {
            progressEl.style.transform = `scaleX(${ratio.toFixed(4)})`;
        }
        if (navEl) {
            navEl.classList.toggle('is-scrolled', scrollY > 24);
        }
        if (backTopBtn) {
            backTopBtn.classList.toggle('is-shown', scrollY > 380);
        }
        if (backTopRing) {
            backTopRing.style.strokeDashoffset = String((ringCircumference * (1 - ratio)).toFixed(2));
        }

        if (!prefersReduced && parallaxNodes.length > 0 && window.innerWidth >= 640) {
            for (const node of parallaxNodes) {
                const speed = parseFloat(node.getAttribute('data-parallax') || '0.12');
                const rect = node.parentElement ? node.parentElement.getBoundingClientRect() : node.getBoundingClientRect();
                if (rect.bottom > -120 && rect.top < window.innerHeight + 120) {
                    const offset = Math.max(-90, Math.min(90, -rect.top * speed));
                    node.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0) scale(1.08)`;
                }
            }
        }
    }

    if (lenis) {
        lenis.on('scroll', ({ scroll }) => updateScrollEffects(scroll));
    } else {
        window.addEventListener('scroll', () => updateScrollEffects(window.scrollY), { passive: true });
    }
    updateScrollEffects(window.scrollY);

    if (backTopBtn) {
        backTopBtn.addEventListener('click', () => {
            if (lenis) {
                lenis.scrollTo(0, { duration: 1.25 });
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }

    // Smooth Lenis same-page #anchor links (e.g. "Buka Denah 2D / 3D")
    document.addEventListener('click', (e) => {
        const anchor = e.target.closest('a[href]');
        if (!anchor) return;
        const href = anchor.getAttribute('href') || '';
        if (href.startsWith('#') && href.length > 1) {
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                if (lenis) {
                    lenis.scrollTo(target, { offset: -88, duration: 1.2 });
                } else {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            }
            return;
        }

        // Smooth Silk-Veil transition on internal page navigation
        if (
            !veil ||
            prefersReduced ||
            e.defaultPrevented ||
            e.metaKey ||
            e.ctrlKey ||
            e.shiftKey ||
            e.altKey ||
            anchor.target === '_blank' ||
            anchor.hasAttribute('download') ||
            href.startsWith('mailto:') ||
            href.startsWith('tel:') ||
            href.startsWith('javascript:')
        ) {
            return;
        }

        try {
            const dest = new URL(anchor.href, window.location.origin);
            if (dest.origin !== window.location.origin) return;
            if (dest.pathname.startsWith('/download/')) return;
            if (dest.pathname === window.location.pathname && dest.search === window.location.search) return;

            e.preventDefault();
            veil.classList.add('is-active');
            setTimeout(() => {
                window.location.href = dest.href;
            }, 220);
        } catch {
            // Ignore malformed URLs
        }
    });

    // 3. Staggered Scroll-Reveal Choreography (IntersectionObserver)
    if (!prefersReduced && 'IntersectionObserver' in window) {
        const autoSelectors = [
            'main .glass-title-band',
            'main section > .surface-card',
            'main section .grid > .surface-card',
            'main section .grid > a',
            'main .surface-card',
        ];
        const autoNodes = document.querySelectorAll(autoSelectors.join(', '));
        autoNodes.forEach((el) => {
            if (!el.hasAttribute('data-reveal') && !el.closest('#kurma-intro-curtain, .fixed')) {
                el.setAttribute('data-reveal', '');
            }
        });

        const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
        // Compute clean sibling stagger delays
        const parentMap = new Map();
        revealEls.forEach((el) => {
            const p = el.parentElement;
            const idx = parentMap.get(p) || 0;
            parentMap.set(p, idx + 1);
            if (!el.style.getPropertyValue('--reveal-delay')) {
                el.style.setProperty('--reveal-delay', `${Math.min(idx, 5) * 65}ms`);
            }
        });

        document.documentElement.classList.add('kurma-motion-ready');

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.08, rootMargin: '0px 0px -36px 0px' }
        );

        revealEls.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.94) {
                el.classList.add('is-visible');
            } else {
                observer.observe(el);
            }
        });
    }

    // 4. Grand Cinematic Opening Curtain Orchestration
    if (curtain && document.documentElement.classList.contains('kurma-intro-active')) {
        if (lenis) lenis.stop();
        const bar = document.getElementById('kurma-intro-bar');
        const pct = document.getElementById('kurma-intro-pct');
        const ring = document.getElementById('kurma-intro-ring-stroke');
        const skipBtn = document.getElementById('kurma-intro-skip');
        const ringLen = 364.42; // 2 * pi * 58
        const duration = 1520;
        const start = performance.now();
        let dismissed = false;

        function dismissCurtain() {
            if (dismissed) return;
            dismissed = true;
            try {
                sessionStorage.setItem('kurma_entered_v1', '1');
            } catch {
                // Ignore storage quota/privacy restrictions
            }
            curtain.classList.add('is-leaving');
            document.documentElement.classList.remove('kurma-intro-active');
            if (lenis) lenis.start();
            setTimeout(() => {
                curtain.style.display = 'none';
            }, 900);
        }

        if (skipBtn) {
            skipBtn.addEventListener('click', (ev) => {
                ev.stopPropagation();
                dismissCurtain();
            });
        }
        curtain.addEventListener('click', () => {
            if (performance.now() - start > 350) dismissCurtain();
        });

        function tickIntro(now) {
            if (dismissed) return;
            const raw = Math.min(1, (now - start) / duration);
            // Smooth quartic ease-out
            const eased = 1 - Math.pow(1 - raw, 3.2);
            if (bar) bar.style.transform = `scaleX(${eased.toFixed(4)})`;
            if (pct) pct.textContent = `${String(Math.round(eased * 100)).padStart(2, '0')}%`;
            if (ring) ring.style.strokeDashoffset = String((ringLen * (1 - eased)).toFixed(2));

            if (raw < 1) {
                requestAnimationFrame(tickIntro);
            } else {
                setTimeout(dismissCurtain, 240);
            }
        }
        requestAnimationFrame(tickIntro);

        // Hard safety fail-safe so curtain never gets stuck
        setTimeout(dismissCurtain, 3200);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
    initKurmaMotion();
});
