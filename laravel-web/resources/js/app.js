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

    // 5. Architectural Scroll-Driven Box Motion (Zero-Idle-CPU Self-Stopping Spring Engine)
    if (!prefersReduced) {
        const mainStage = document.getElementById('kurma-main-stage') || document.querySelector('main');
        const boxStateMap = new WeakMap();
        let boxes = [];
        let mediaLayers = [];
        let scrollRafId = null;
        let lastScrollY = window.scrollY;
        let scrollVel = 0;

        const DEPTH_PATTERNS = {
            1: [0.48],
            2: [-0.88, 0.96],
            3: [-0.88, 0.95, -0.68],
            4: [-1.02, -0.34, 0.42, 1.05],
            5: [-0.96, 0.58, -0.46, 0.98, -0.76],
        };

        const clamp = (v, min, max) => (v < min ? min : v > max ? max : v);

        // Natural document offsetTop ignoring active CSS transforms (zero feedback jitter!)
        const getNaturalTop = (el) => {
            let top = 0;
            let cur = el;
            while (cur) {
                top += cur.offsetTop;
                cur = cur.offsetParent;
            }
            return top;
        };

        const isExcluded = (el) =>
            !el ||
            Boolean(
                el.closest(
                    '#kurma-intro-curtain, .fixed, footer, .overflow-y-auto, [data-scroll-ignore], [x-show*="mode === \'3d\'"]'
                )
            );

        const computeColumnSlot = (el, siblings) => {
            if (!siblings || siblings.length <= 1) return { colIdx: 0, cols: 1 };
            const parentWidth = el.parentElement ? el.parentElement.clientWidth : window.innerWidth;
            const elWidth = el.offsetWidth || parentWidth;
            const estCols = clamp(Math.round(parentWidth / Math.max(120, elWidth)), 1, 5);
            const sibIdx = siblings.indexOf(el);
            return {
                colIdx: sibIdx >= 0 ? sibIdx % estCols : 0,
                cols: estCols,
            };
        };

        const discoverAndMeasure = (snapToRest = false) => {
            if (!mainStage) return;

            const autoSelectors = [
                '[data-scroll-box]',
                'main .glass-title-band',
                'main .surface-card',
                'main section .grid > a',
                'main .kurma-hover-card',
                'main .kurma-room-card',
            ];

            const candidates = Array.from(document.querySelectorAll(autoSelectors.join(', ')));
            const seen = new Set();
            const eligible = [];

            for (const el of candidates) {
                if (seen.has(el) || isExcluded(el)) continue;
                seen.add(el);
                if (el.offsetHeight < 28 || el.offsetWidth < 40) continue;
                eligible.push(el);
            }

            // Avoid double-animating nested children except `.kurma-room-card` inside spatial map
            const eligibleSet = new Set(eligible);
            const filtered = eligible.filter((el) => {
                if (el.classList.contains('kurma-room-card') || el.hasAttribute('data-scroll-box')) {
                    return true;
                }
                let p = el.parentElement;
                while (p && p !== mainStage) {
                    if (eligibleSet.has(p)) return false;
                    p = p.parentElement;
                }
                return true;
            });

            // Group siblings by parentElement for multi-column cascade assignment
            const byParent = new Map();
            for (const el of filtered) {
                const p = el.parentElement;
                if (!byParent.has(p)) byParent.set(p, []);
                byParent.get(p).push(el);
            }

            const nextBoxes = [];
            for (const el of filtered) {
                if (!el.hasAttribute('data-scroll-box')) {
                    el.setAttribute('data-scroll-box', '');
                }

                const siblings = byParent.get(el.parentElement) || [el];
                const { colIdx, cols } = computeColumnSlot(el, siblings);
                const pattern = DEPTH_PATTERNS[cols] || DEPTH_PATTERNS[1];

                const explicitDepth = parseFloat(el.getAttribute('data-scroll-depth') || '');
                const explicitStrength = parseFloat(el.getAttribute('data-scroll-strength') || '');
                const depth = Number.isFinite(explicitDepth)
                    ? explicitDepth
                    : pattern[colIdx % pattern.length];
                const strength = Number.isFinite(explicitStrength) ? explicitStrength : 1;
                const isHero = el.hasAttribute('data-scroll-hero');
                const isFlat =
                    el.hasAttribute('data-scroll-flat') ||
                    el.offsetHeight > 540 ||
                    el.classList.contains('glass-title-band');

                // Subtle per-column spring weight creates organic staggered liquid settle
                const lerp = clamp(0.125 + (colIdx % 4) * 0.014, 0.115, 0.17);
                const lagFactor = 0.22 + (colIdx % 4) * 0.095;

                const prev = boxStateMap.get(el);
                const state = prev || {
                    el,
                    curY: 0,
                    curScale: 1,
                    curRx: 0,
                    curOp: 1,
                    curSheenOp: 0,
                    curSheenX: 0.3,
                    lastWrittenY: null,
                    lastWrittenScale: null,
                    lastWrittenRx: null,
                    lastWrittenOp: null,
                };

                state.baseTop = getNaturalTop(el);
                state.height = el.offsetHeight;
                state.depth = depth;
                state.strength = strength;
                state.isHero = isHero;
                state.isFlat = isFlat;
                state.lerp = lerp;
                state.lagFactor = lagFactor;

                boxStateMap.set(el, state);
                nextBoxes.push(state);
            }
            boxes = nextBoxes;

            mediaLayers = Array.from(document.querySelectorAll('[data-scroll-media]'))
                .filter((el) => !isExcluded(el))
                .map((el) => ({
                    el,
                    baseTop: getNaturalTop(el),
                    height: el.offsetHeight || 360,
                    isHero: el.hasAttribute('data-scroll-hero'),
                    curY: 0,
                }));

            document.documentElement.classList.add('kurma-motion-ready');

            if (snapToRest) {
                stepBoxes(true);
            } else {
                wakeScrollEngine();
            }
        };

        const computeBoxTarget = (b, scrollY, vh, maxScroll, isMobile, vel) => {
            if (b.isHero) {
                const hp = clamp(scrollY / Math.max(400, vh * 0.82), 0, 1);
                const amp = (isMobile ? 16 : 30) * b.strength;
                const targetY = hp * b.depth * amp + clamp(vel * b.lagFactor * 0.5, -10, 10);
                const targetScale = 1 - hp * (isMobile ? 0.015 : 0.028) * b.strength;
                const targetOp = 1 - Math.max(0, hp - 0.7) * 0.55;
                const targetSheenOp = Math.max(0.15, (1 - hp) * 0.7);
                return {
                    y: targetY,
                    scale: targetScale,
                    rx: 0,
                    op: targetOp,
                    sheenOp: targetSheenOp,
                    sheenX: 0.45 + (1 - hp) * 0.55,
                };
            }

            const elTop = b.baseTop - scrollY;
            const elCenter = elTop + b.height * 0.5;
            const p = clamp((elCenter - vh * 0.5) / (vh * 0.68), -1.35, 1.35);

            // 1. Continuous staggered multi-column parallax glide
            const parallaxAmp = (isMobile ? 11 : 21) * b.strength;
            const parallaxY = p * b.depth * parallaxAmp;

            // 2. Smooth sculptural entry lift from bottom edge (auto-settles at page bottom)
            let entryY = 0;
            let entryScale = 1;
            let entryRx = 0;
            let entryOp = 1;
            const bottomRelease = clamp((maxScroll - scrollY) / 140, 0, 1);
            const entryStart = vh * 0.68;
            if (elTop > entryStart && bottomRelease > 0) {
                const raw = clamp((elTop - entryStart) / (vh * 0.42), 0, 1) * bottomRelease;
                const eased = raw * raw * (3 - 2 * raw);
                entryY = eased * (isMobile ? 26 : 42) * b.strength;
                entryScale = 1 - eased * (isMobile ? 0.03 : 0.05) * b.strength;
                entryRx = isMobile || b.isFlat ? 0 : eased * 4.5 * b.strength;
                entryOp = 1 - eased * 0.72;
            }

            // 3. Gentle top-edge settle when scrolling past
            let exitScale = 1;
            let exitOp = 1;
            const bottomY = elTop + b.height;
            if (bottomY < vh * 0.24) {
                const rawExit = clamp((vh * 0.24 - bottomY) / (vh * 0.34), 0, 1);
                exitScale = 1 - rawExit * 0.022 * b.strength;
                exitOp = 1 - rawExit * 0.14;
            }

            // 4. Elastic scroll-momentum wave
            const momentumY = clamp(vel * b.lagFactor * b.strength, -14, 14);
            const momentumRx = isMobile || b.isFlat ? 0 : clamp(vel * 0.045 * b.strength, -2.2, 2.2);

            // 5. Center-focus optical rim sheen
            const focus = Math.max(0, 1 - Math.abs(p) * 1.12);

            return {
                y: parallaxY + entryY + momentumY,
                scale: entryScale * exitScale,
                rx: entryRx + momentumRx,
                op: Math.min(entryOp, exitOp),
                sheenOp: focus * 0.85,
                sheenX: 0.28 + focus * 0.72,
            };
        };

        const stepBoxes = (immediate = false) => {
            const scrollY = window.scrollY;
            const vh = window.innerHeight || 800;
            const maxScroll = Math.max(0, document.documentElement.scrollHeight - vh);
            const isMobile = window.innerWidth < 768;

            let maxDelta = 0;

            for (let i = 0; i < boxes.length; i++) {
                const b = boxes[i];
                const elTop = b.baseTop - scrollY;
                const nearView = b.isHero
                    ? scrollY < vh * 1.25
                    : elTop < vh + 260 && elTop + b.height > -260;

                if (!nearView && !immediate) continue;

                const t = computeBoxTarget(b, scrollY, vh, maxScroll, isMobile, immediate ? 0 : scrollVel);

                if (immediate) {
                    b.curY = t.y;
                    b.curScale = t.scale;
                    b.curRx = t.rx;
                    b.curOp = t.op;
                    b.curSheenOp = t.sheenOp;
                    b.curSheenX = t.sheenX;
                } else {
                    const k = b.lerp;
                    b.curY += (t.y - b.curY) * k;
                    b.curScale += (t.scale - b.curScale) * k;
                    b.curRx += (t.rx - b.curRx) * k;
                    b.curOp += (t.op - b.curOp) * 0.18;
                    b.curSheenOp += (t.sheenOp - b.curSheenOp) * 0.15;
                    b.curSheenX += (t.sheenX - b.curSheenX) * 0.15;

                    const dy = Math.abs(t.y - b.curY);
                    const ds = Math.abs(t.scale - b.curScale) * 200;
                    const dr = Math.abs(t.rx - b.curRx) * 4;
                    if (dy > maxDelta) maxDelta = dy;
                    if (ds > maxDelta) maxDelta = ds;
                    if (dr > maxDelta) maxDelta = dr;
                }

                const wY = Math.round(b.curY * 100) / 100;
                const wScale = Math.round(b.curScale * 10000) / 10000;
                const wRx = Math.round(b.curRx * 100) / 100;
                const wOp = Math.round(b.curOp * 1000) / 1000;

                if (wY !== b.lastWrittenY) {
                    b.el.style.setProperty('--s-y', `${wY}px`);
                    b.lastWrittenY = wY;
                }
                if (wScale !== b.lastWrittenScale) {
                    b.el.style.setProperty('--s-scale', String(wScale));
                    b.lastWrittenScale = wScale;
                }
                if (wRx !== b.lastWrittenRx) {
                    b.el.style.setProperty('--s-rx', `${wRx}deg`);
                    b.lastWrittenRx = wRx;
                }
                if (wOp !== b.lastWrittenOp) {
                    b.el.style.setProperty('--s-op', String(wOp));
                    b.lastWrittenOp = wOp;
                }
                b.el.style.setProperty('--s-sheen-op', b.curSheenOp.toFixed(3));
                b.el.style.setProperty('--s-sheen-x', b.curSheenX.toFixed(3));
            }

            // Subtle counter-drift for photo backdrops inside Hero & Bento cards
            for (let i = 0; i < mediaLayers.length; i++) {
                const m = mediaLayers[i];
                const elTop = m.baseTop - scrollY;
                if (!immediate && (elTop > vh + 200 || elTop + m.height < -200)) continue;

                let targetMediaY = 0;
                if (m.isHero) {
                    const hp = clamp(scrollY / Math.max(420, vh * 0.85), 0, 1);
                    targetMediaY = hp * (isMobile ? 20 : 38);
                } else {
                    const p = clamp((elTop + m.height * 0.5 - vh * 0.5) / (vh * 0.7), -1, 1);
                    targetMediaY = p * (isMobile ? -12 : -22);
                }

                if (immediate) {
                    m.curY = targetMediaY;
                } else {
                    m.curY += (targetMediaY - m.curY) * 0.14;
                    const dm = Math.abs(targetMediaY - m.curY);
                    if (dm > maxDelta) maxDelta = dm;
                }

                m.el.style.setProperty('--m-y', `${m.curY.toFixed(2)}px`);
            }

            // Decay scroll velocity smoothly to zero
            scrollVel *= 0.84;
            if (Math.abs(scrollVel) < 0.06) scrollVel = 0;

            return maxDelta;
        };

        const runLoop = () => {
            const maxDelta = stepBoxes(false);
            if (scrollVel !== 0 || maxDelta > 0.08) {
                scrollRafId = requestAnimationFrame(runLoop);
            } else {
                scrollRafId = null;
            }
        };

        const wakeScrollEngine = () => {
            if (!scrollRafId) {
                scrollRafId = requestAnimationFrame(runLoop);
            }
        };

        window.addEventListener(
            'scroll',
            () => {
                const nowY = window.scrollY;
                const delta = clamp(nowY - lastScrollY, -46, 46);
                lastScrollY = nowY;
                scrollVel = scrollVel * 0.45 + delta * 0.55;
                wakeScrollEngine();
            },
            { passive: true }
        );

        let resizeTimer = null;
        const scheduleRemeasure = () => {
            if (resizeTimer) clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => discoverAndMeasure(false), 90);
        };

        window.addEventListener('resize', scheduleRemeasure, { passive: true });
        window.addEventListener('load', () => discoverAndMeasure(false), { once: true });

        if (mainStage && 'ResizeObserver' in window) {
            const ro = new ResizeObserver(scheduleRemeasure);
            ro.observe(mainStage);
        }

        if (mainStage && 'MutationObserver' in window) {
            const mo = new MutationObserver((mutations) => {
                for (const mut of mutations) {
                    if (mut.addedNodes.length > 0 || mut.removedNodes.length > 0) {
                        scheduleRemeasure();
                        break;
                    }
                }
            });
            mo.observe(mainStage, { childList: true, subtree: true });
        }

        // Initial pass + post-Alpine hydration pass
        discoverAndMeasure(true);
        requestAnimationFrame(() => discoverAndMeasure(true));
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
    initKurmaMotion();
});
