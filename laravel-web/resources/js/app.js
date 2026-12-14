import Alpine from 'alpinejs';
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
    item.className = `pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-2xl border backdrop-blur-md text-sm font-medium shadow-2xl transition-all duration-300 translate-y-2 opacity-0 ${
        isError
            ? 'bg-red-950/92 text-red-100 border-red-500/40'
            : 'bg-[#120C08]/94 text-[#FFF7ED] border-orange-400/35'
    }`;

    const dot = document.createElement('span');
    dot.className = `w-2 h-2 rounded-full flex-shrink-0 ${isError ? 'bg-red-400' : 'bg-orange-400'}`;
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
    const isFinePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    const curtain = document.getElementById('kurma-intro-curtain');
    const veil = document.getElementById('kurma-page-veil');
    const progressEl = document.getElementById('kurma-scroll-progress');
    const backTopBtn = document.getElementById('kurma-back-top');
    const backTopRing = document.getElementById('kurma-back-top-ring');
    const navEl = document.querySelector('header.liquid-nav');

    // Always clear veil on browser Back/Forward bfcache restore
    window.addEventListener('pageshow', () => {
        if (veil) veil.classList.remove('is-active');
    });

    // 1. Minimal Editorial Opening Shutter (~950ms, zero AI spinner)
    if (curtain && document.documentElement.classList.contains('kurma-intro-active')) {
        let dismissed = false;
        const dismissCurtain = () => {
            if (dismissed) return;
            dismissed = true;
            try {
                sessionStorage.setItem('kurma_entered_v2', '1');
            } catch {
                // Ignore privacy storage blocks
            }
            curtain.classList.add('is-leaving');
            document.documentElement.classList.remove('kurma-intro-active');
            setTimeout(() => {
                curtain.style.display = 'none';
            }, 600);
        };

        curtain.addEventListener('click', dismissCurtain, { once: true });
        setTimeout(dismissCurtain, 920);
        setTimeout(dismissCurtain, 2200);
    }

    // 2. Zero-Idle-CPU Passive Scroll Handler (Top Progress, Navbar Morph & Back-to-Top)
    const ringCircumference = 125.66;
    let ticking = false;

    function syncScrollUi() {
        ticking = false;
        const y = window.scrollY;
        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        const ratio = Math.min(1, Math.max(0, y / maxScroll));

        if (progressEl) progressEl.style.transform = `scaleX(${ratio.toFixed(4)})`;
        if (navEl) navEl.classList.toggle('is-scrolled', y > 24);
        if (backTopBtn) backTopBtn.classList.toggle('is-shown', y > 360);
        if (backTopRing) backTopRing.style.strokeDashoffset = String((ringCircumference * (1 - ratio)).toFixed(2));
    }

    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(syncScrollUi);
            }
        },
        { passive: true }
    );
    syncScrollUi();

    if (backTopBtn) {
        backTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: prefersReduced ? 'auto' : 'smooth' });
        });
    }

    // 3. Featherweight Link Navigation Transition & Smooth #Anchor Scroll
    document.addEventListener('click', (e) => {
        const anchor = e.target.closest('a[href]');
        if (!anchor) return;
        const href = anchor.getAttribute('href') || '';

        if (href.startsWith('#') && href.length > 1) {
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                const top = target.getBoundingClientRect().top + window.scrollY - 84;
                window.scrollTo({ top: Math.max(0, top), behavior: prefersReduced ? 'auto' : 'smooth' });
            }
            return;
        }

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
            }, 160);
        } catch {
            // Ignore malformed URLs
        }
    });

    // 4. macOS Dock Proximity Magnification on Desktop Mouse Hover
    if (isFinePointer && !prefersReduced) {
        document.querySelectorAll('[data-dock]').forEach((dock) => {
            const maxScale = parseFloat(dock.getAttribute('data-dock-scale') || '1.16');
            const radius = parseFloat(dock.getAttribute('data-dock-radius') || '135');

            const getItems = () => Array.from(dock.querySelectorAll('.kurma-dock-item'));

            const resetDock = () => {
                getItems().forEach((item) => {
                    item.style.removeProperty('--dock-scale');
                    item.style.removeProperty('--dock-y');
                    item.style.removeProperty('--dock-z');
                });
            };

            dock.addEventListener('pointermove', (ev) => {
                const items = getItems();
                if (items.length === 0) return;

                for (const item of items) {
                    const rect = item.getBoundingClientRect();
                    const cx = rect.left + rect.width / 2;
                    const dist = Math.abs(ev.clientX - cx);

                    if (dist < radius) {
                        const influence = Math.cos((dist / radius) * (Math.PI / 2));
                        const smooth = influence * influence;
                        const scale = 1 + (maxScale - 1) * smooth;
                        const liftY = -2.5 * smooth;
                        item.style.setProperty('--dock-scale', scale.toFixed(3));
                        item.style.setProperty('--dock-y', `${liftY.toFixed(2)}px`);
                        item.style.setProperty('--dock-z', smooth > 0.5 ? '10' : '5');
                    } else {
                        item.style.setProperty('--dock-scale', '1');
                        item.style.setProperty('--dock-y', '0px');
                        item.style.setProperty('--dock-z', '1');
                    }
                }
            });

            dock.addEventListener('pointerleave', resetDock);
        });
    }

    // 5. Crisp Lightweight Scroll-Reveal Choreography
    if (!prefersReduced && 'IntersectionObserver' in window) {
        const autoSelectors = [
            'main .glass-title-band',
            'main section > .surface-card',
            'main section .grid > .surface-card',
            'main section .grid > a',
            'main .surface-card',
        ];
        document.querySelectorAll(autoSelectors.join(', ')).forEach((el) => {
            if (!el.hasAttribute('data-reveal') && !el.closest('#kurma-intro-curtain, .fixed')) {
                el.setAttribute('data-reveal', '');
            }
        });

        const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
        const parentMap = new Map();
        revealEls.forEach((el) => {
            const p = el.parentElement;
            const idx = parentMap.get(p) || 0;
            parentMap.set(p, idx + 1);
            if (!el.style.getPropertyValue('--reveal-delay')) {
                el.style.setProperty('--reveal-delay', `${Math.min(idx, 4) * 50}ms`);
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
            { threshold: 0.06, rootMargin: '0px 0px -24px 0px' }
        );

        revealEls.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.96) {
                el.classList.add('is-visible');
            } else {
                observer.observe(el);
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
    initKurmaMotion();
});
