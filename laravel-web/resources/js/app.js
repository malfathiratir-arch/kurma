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

    // 1. Bespoke Two-Leaf Architectural Opening Shutter + Choreographed Hero Entrance
    let stageEntered = false;
    const onStageEnterCallbacks = [];
    const triggerStageEnter = () => {
        if (stageEntered) return;
        stageEntered = true;
        document.documentElement.classList.add('kurma-stage-entered');
        while (onStageEnterCallbacks.length > 0) {
            const fn = onStageEnterCallbacks.shift();
            if (typeof fn === 'function') fn();
        }
        setTimeout(() => {
            document.documentElement.classList.remove('kurma-hero-armed');
        }, 1150);
    };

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
            // Immediate handoff to Hero kinetic choreography right as the split shutters begin parting
            triggerStageEnter();
            setTimeout(() => {
                curtain.classList.remove('is-leaving');
                curtain.style.display = 'none';
            }, 720);
        };

        curtain.addEventListener('click', dismissCurtain, { once: true });
        setTimeout(dismissCurtain, 760);
        setTimeout(dismissCurtain, 2000);
    } else {
        requestAnimationFrame(triggerStageEnter);
    }
    // Failsafe so Hero content is always visible even in throttled background tabs
    setTimeout(triggerStageEnter, 1900);

    // 2. Silky Scroll UI Sync (Top Progress, Navbar Morph & Back-to-Top)
    const ringCircumference = 125.66;
    let cachedDocHeight = document.documentElement.scrollHeight;
    let cachedVh = window.innerHeight || 800;
    let cachedIsMobile = window.innerWidth < 768;

    function syncScrollChrome(y) {
        const maxScroll = Math.max(1, cachedDocHeight - cachedVh);
        const ratio = Math.min(1, Math.max(0, y / maxScroll));

        if (progressEl) progressEl.style.transform = `scaleX(${ratio.toFixed(4)})`;
        if (navEl) navEl.classList.toggle('is-scrolled', y > 24);
        if (backTopBtn) backTopBtn.classList.toggle('is-shown', y > 360);
        if (backTopRing) backTopRing.style.strokeDashoffset = String((ringCircumference * (1 - ratio)).toFixed(2));
    }

    if (prefersReduced) {
        let ticking = false;
        window.addEventListener(
            'scroll',
            () => {
                if (!ticking) {
                    ticking = true;
                    requestAnimationFrame(() => {
                        ticking = false;
                        syncScrollChrome(window.scrollY);
                    });
                }
            },
            { passive: true }
        );
    }
    syncScrollChrome(window.scrollY);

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
            }, 220);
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

        // 4B. Fluid Sliding Frosted Glass Pill Inside Top Navigation Bar
        const glideNav = document.querySelector('[data-nav-glide]');
        const glidePill = glideNav?.querySelector('.kurma-nav-glide');
        if (glideNav && glidePill) {
            const glideTargets = Array.from(glideNav.querySelectorAll('.kurma-dock-item'));
            const getOffsetInNav = (el) => {
                let x = 0;
                let cur = el;
                while (cur && cur !== glideNav) {
                    x += cur.offsetLeft;
                    cur = cur.offsetParent;
                }
                return x;
            };
            const movePill = (target) => {
                const x = getOffsetInNav(target);
                glidePill.style.width = `${target.offsetWidth}px`;
                glidePill.style.transform = `translate3d(${x}px, 0, 0)`;
                glidePill.classList.add('is-visible');
            };
            glideTargets.forEach((el) => {
                el.addEventListener('pointerenter', () => movePill(el));
                el.addEventListener('focus', () => movePill(el));
            });
            glideNav.addEventListener('pointerleave', () => {
                glidePill.classList.remove('is-visible');
            });
        }

        // 4C. Zero-Recalc Physical Optical Glass Cursor Reflection (Lazy Empty Leaf Layer)
        const glintSelector = '.kurma-room-card, main a.surface-card, main section .grid > a.relative, main .kurma-hover-card, main .glass-haram[data-scroll-hero]';
        let activeGlintCard = null;
        let activeGlintWrap = null;
        let activeGlintSpot = null;

        const ensureGlintLayer = (card) => {
            let wrap = card.querySelector(':scope > .kurma-glint-wrap');
            if (!wrap) {
                wrap = document.createElement('span');
                wrap.className = 'kurma-glint-wrap';
                wrap.setAttribute('aria-hidden', 'true');
                const spot = document.createElement('span');
                spot.className = 'kurma-glint-spot';
                wrap.appendChild(spot);
                card.appendChild(wrap);
            }
            return { wrap, spot: wrap.firstElementChild };
        };

        document.addEventListener(
            'pointermove',
            (ev) => {
                const card = ev.target && ev.target.closest ? ev.target.closest(glintSelector) : null;
                if (card !== activeGlintCard) {
                    if (activeGlintWrap) activeGlintWrap.classList.remove('is-lit');
                    activeGlintCard = card;
                    if (card && !card.closest('.fixed, #kurma-intro-curtain, [x-show*="mode === \'3d\'"]')) {
                        const layer = ensureGlintLayer(card);
                        activeGlintWrap = layer.wrap;
                        activeGlintSpot = layer.spot;
                        activeGlintWrap.classList.add('is-lit');
                    } else {
                        activeGlintWrap = null;
                        activeGlintSpot = null;
                    }
                }
                if (activeGlintCard && activeGlintSpot) {
                    const rect = activeGlintCard.getBoundingClientRect();
                    const x = ev.clientX - rect.left;
                    const y = ev.clientY - rect.top;
                    activeGlintSpot.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0)`;
                }
            },
            { passive: true }
        );

        document.addEventListener('pointerleave', () => {
            if (activeGlintWrap) activeGlintWrap.classList.remove('is-lit');
            activeGlintCard = null;
            activeGlintWrap = null;
            activeGlintSpot = null;
        });

        // 4D. Precision Magnetic Capsule Buttons (Excludes dock items so zero conflict)
        const magSelector = '.k-btn-primary:not(.kurma-dock-item), .k-btn-gold:not(.kurma-dock-item), .k-btn-secondary:not(.kurma-dock-item)';
        let activeMagBtn = null;

        document.addEventListener(
            'pointermove',
            (ev) => {
                const btn = ev.target && ev.target.closest ? ev.target.closest(magSelector) : null;
                if (btn !== activeMagBtn) {
                    if (activeMagBtn) {
                        activeMagBtn.classList.remove('kurma-magnetic-active');
                        activeMagBtn.style.translate = '';
                    }
                    activeMagBtn = btn;
                    if (activeMagBtn) {
                        activeMagBtn.classList.add('kurma-magnetic-active');
                    }
                }
                if (activeMagBtn && !activeMagBtn.disabled) {
                    const rect = activeMagBtn.getBoundingClientRect();
                    const dx = (ev.clientX - (rect.left + rect.width / 2)) / (rect.width / 2);
                    const dy = (ev.clientY - (rect.top + rect.height / 2)) / (rect.height / 2);
                    const mx = Math.max(-1, Math.min(1, dx)) * 4.5;
                    const my = Math.max(-1, Math.min(1, dy)) * 3.2 - 1.5;
                    activeMagBtn.style.translate = `${mx.toFixed(2)}px ${my.toFixed(2)}px`;
                }
            },
            { passive: true }
        );
    }

    // 4E. Editorial Section Title Reveals (Parent-Observed) & Tactile Rolling Metric Counters
    if (!prefersReduced && 'IntersectionObserver' in window) {
        const titleBands = Array.from(document.querySelectorAll('main .glass-title-band'));
        titleBands.forEach((band) => {
            const items = band.querySelectorAll('h1, h2, p');
            if (items.length === 0) return;
            band.classList.add('kurma-title-armed');
            items.forEach((el, idx) => {
                el.classList.add('kurma-title-target');
                el.style.setProperty('--title-delay', `${Math.min(idx, 3) * 75}ms`);
            });
        });

        const revealBand = (band) => band.classList.add('is-title-revealed');

        if (titleBands.length > 0) {
            const titleObs = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            revealBand(entry.target);
                            titleObs.unobserve(entry.target);
                        }
                    });
                },
                { threshold: 0.01, rootMargin: '80px 0px 40px 0px' }
            );

            titleBands.forEach((band) => {
                const rect = band.getBoundingClientRect();
                if (rect.top < window.innerHeight * 0.98) {
                    if (stageEntered) {
                        requestAnimationFrame(() => revealBand(band));
                    } else {
                        onStageEnterCallbacks.push(() => revealBand(band));
                    }
                } else {
                    titleObs.observe(band);
                }
            });

            // Failsafe: ensure any band currently in/above viewport can never stay hidden
            setTimeout(() => {
                titleBands.forEach((band) => {
                    if (band.getBoundingClientRect().top < window.innerHeight * 1.1) {
                        revealBand(band);
                    }
                });
            }, 1600);
        }

        const countEls = Array.from(document.querySelectorAll('[data-countup]'));
        if (countEls.length > 0) {
            const animateCount = (el) => {
                const target = parseInt(el.getAttribute('data-countup') || '0', 10);
                // Keep tiny single-digit counts (< 5) crisp & immediate so they never flash "0"
                if (!Number.isFinite(target) || target < 5) return;
                const fmt = el.getAttribute('data-countup-format') || 'int';
                const startVal = Math.floor(target * 0.45);
                const duration = target >= 1000 ? 820 : 620;
                const startTime = performance.now();

                const formatVal = (v) =>
                    fmt === 'rupiah' ? 'Rp ' + Math.round(v).toLocaleString('id-ID') : String(Math.round(v));

                const step = (now) => {
                    const t = Math.min(1, (now - startTime) / duration);
                    const eased = 1 - Math.pow(1 - t, 4);
                    el.textContent = formatVal(startVal + (target - startVal) * eased);
                    if (t < 1) {
                        requestAnimationFrame(step);
                    } else {
                        el.textContent = formatVal(target);
                    }
                };
                requestAnimationFrame(step);
            };

            const startCountObserver = () => {
                const countObs = new IntersectionObserver(
                    (entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                animateCount(entry.target);
                                countObs.unobserve(entry.target);
                            }
                        });
                    },
                    { threshold: 0.15 }
                );
                countEls.forEach((el) => countObs.observe(el));
            };

            if (stageEntered) {
                startCountObserver();
            } else {
                onStageEnterCallbacks.push(() => setTimeout(startCountObserver, 180));
            }
        }
    }

    // 5. Ultra-Smooth Frame-Rate-Independent Scroll Box Motion (Zero Subtree Recalc, Zero Idle CPU)
    if (!prefersReduced) {
        const mainStage = document.getElementById('kurma-main-stage') || document.querySelector('main');
        const boxStateMap = new WeakMap();
        const mediaStateMap = new WeakMap();
        let boxes = [];
        let mediaLayers = [];
        let scrollRafId = null;
        let lastFrameTime = 0;
        let targetScrollY = window.scrollY;
        let smoothY = window.scrollY;
        let isPromoted = false;

        const DEPTH_PATTERNS = {
            1: [0.46],
            2: [-0.88, 0.96],
            3: [-0.88, 0.95, -0.68],
            4: [-1.02, -0.34, 0.42, 1.05],
            5: [-0.96, 0.58, -0.46, 0.98, -0.76],
        };

        const clamp = (v, min, max) => (v < min ? min : v > max ? max : v);
        // C2-continuous Perlin smootherstep: zero velocity/acceleration kink at entry edges
        const smootherstep = (t) => t * t * t * (t * (t * 6 - 15) + 10);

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

        const setLayerPromotion = (active) => {
            if (isPromoted === active) return;
            isPromoted = active;
            if (!active) {
                for (let i = 0; i < boxes.length; i++) {
                    if (boxes[i].promoted) {
                        boxes[i].el.style.willChange = '';
                        boxes[i].promoted = false;
                    }
                }
                for (let i = 0; i < mediaLayers.length; i++) {
                    if (mediaLayers[i].promoted) {
                        mediaLayers[i].el.style.willChange = '';
                        mediaLayers[i].promoted = false;
                    }
                }
            }
        };

        const discoverAndMeasure = (snapToRest = false) => {
            if (!mainStage) return;

            cachedDocHeight = document.documentElement.scrollHeight;
            cachedVh = window.innerHeight || 800;
            cachedIsMobile = window.innerWidth < 768;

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
                const mobileWave = [0.35, 0.68, 0.45, 0.80, 0.52];
                const waveSlot = (nextBoxes.length + colIdx) % 5;
                const depth = Number.isFinite(explicitDepth)
                    ? cachedIsMobile && cols === 1 && !el.hasAttribute('data-scroll-hero')
                        ? mobileWave[waveSlot]
                        : explicitDepth
                    : cols === 1
                        ? mobileWave[waveSlot]
                        : pattern[colIdx % pattern.length];
                const strength = Number.isFinite(explicitStrength) ? explicitStrength : 1;
                const isHero = el.hasAttribute('data-scroll-hero');

                // Stagger spring chase rates & rubber-band lag by visual card order (works in 1-col mobile stack & multi-col desktop!)
                const speed = 6.2 + waveSlot * 0.68;
                const lagFactor = 0.34 + waveSlot * 0.13;

                const prev = boxStateMap.get(el);
                const state = prev || {
                    el,
                    curY: 0,
                    curScale: 1,
                    curOp: 1,
                    lastTf: '',
                    lastOp: '',
                    inZone: false,
                    promoted: false,
                };

                state.baseTop = getNaturalTop(el);
                state.height = el.offsetHeight;
                state.depth = depth;
                state.strength = strength;
                state.isHero = isHero;
                state.speed = speed;
                state.lagFactor = lagFactor;
                state.waveSlot = waveSlot;

                boxStateMap.set(el, state);
                nextBoxes.push(state);
            }
            boxes = nextBoxes;

            mediaLayers = Array.from(document.querySelectorAll('[data-scroll-media]'))
                .filter((el) => !isExcluded(el))
                .map((el) => {
                    const prev = mediaStateMap.get(el);
                    const m = prev || { el, curY: 0, lastTf: '', inZone: false, promoted: false };
                    m.baseTop = getNaturalTop(el);
                    m.height = el.offsetHeight || 360;
                    m.isHero = el.hasAttribute('data-scroll-hero');
                    mediaStateMap.set(el, m);
                    return m;
                });

            document.documentElement.classList.add('kurma-motion-ready');

            if (snapToRest) {
                targetScrollY = window.scrollY;
                smoothY = targetScrollY;
                stepBoxes(true, 1 / 60);
            } else {
                wakeScrollEngine();
            }
        };

        const computeBoxTarget = (b, sy, vh, maxScroll, isMobile, smoothVel) => {
            if (b.isHero) {
                const hp = clamp(sy / Math.max(380, vh * 0.82), 0, 1);
                const amp = (isMobile ? 24 : 34) * b.strength;
                const targetY = hp * b.depth * amp + clamp(smoothVel * b.lagFactor * 0.45, -18, 18);
                const targetScale = 1 - hp * (isMobile ? 0.032 : 0.03) * b.strength;
                const targetOp = 1 - Math.max(0, hp - 0.68) * 0.48;
                return { y: targetY, scale: targetScale, op: targetOp };
            }

            const elTop = b.baseTop - sy;
            const bottomY = elTop + b.height;
            const elCenter = elTop + b.height * 0.5;
            const p = clamp((elCenter - vh * 0.5) / (vh * 0.68), -1.35, 1.35);

            // 1. Continuous bidirectional architectural parallax (desktop multi-col + mobile wave)
            const parallaxAmp = (isMobile ? 16 : 24) * b.strength;
            const parallaxY = p * b.depth * parallaxAmp;

            // 2. Symmetrical iOS Bottom Entry/Exit (active when scrolling DOWN into view & UP out of bottom)
            let bottomYOffset = 0;
            let bottomScale = 1;
            let bottomOp = 1;
            const bottomRelease = clamp((maxScroll - sy) / 150, 0, 1);
            const bottomZoneStart = vh * (isMobile ? 0.64 : 0.68);
            if (elTop > bottomZoneStart && bottomRelease > 0) {
                const raw = clamp((elTop - bottomZoneStart) / (vh * 0.44), 0, 1) * bottomRelease;
                const eased = smootherstep(raw);
                bottomYOffset = eased * (isMobile ? 42 : 48) * b.strength;
                bottomScale = 1 - eased * (isMobile ? 0.072 : 0.058) * b.strength;
                bottomOp = 1 - eased * (isMobile ? 0.55 : 0.58);
            }

            // 3. Symmetrical iOS Top Entry/Exit (active when scrolling UP back into view & DOWN out of top!)
            let topYOffset = 0;
            let topScale = 1;
            let topOp = 1;
            const topRelease = clamp(sy / 140, 0, 1);
            const topZoneEnd = vh * (isMobile ? 0.36 : 0.32);
            if (bottomY < topZoneEnd && topRelease > 0) {
                const rawTop = clamp((topZoneEnd - bottomY) / (vh * 0.44), 0, 1) * topRelease;
                const easedTop = smootherstep(rawTop);
                topYOffset = -easedTop * (isMobile ? 38 : 42) * b.strength;
                topScale = 1 - easedTop * (isMobile ? 0.068 : 0.052) * b.strength;
                topOp = 1 - easedTop * (isMobile ? 0.48 : 0.46);
            }

            // 4. Bidirectional iOS Card-Stack Rubber-Band Momentum (flows smoothly both DOWN and UP!)
            const maxMom = isMobile ? 22 : 20;
            const momentumY = clamp(smoothVel * b.lagFactor * b.strength, -maxMom, maxMom);
            // Tiny elastic breath scale proportional to scroll impulse (Apple Wallet / iOS stack feel)
            const momentumScale = 1 - Math.min(0.018, Math.abs(smoothVel) * 0.00075 * b.strength);

            return {
                y: parallaxY + bottomYOffset + topYOffset + momentumY,
                scale: bottomScale * topScale * momentumScale,
                op: Math.min(bottomOp, topOp),
            };
        };

        const stepBoxes = (immediate, dt) => {
            const vh = cachedVh;
            const maxScroll = Math.max(0, cachedDocHeight - vh);
            const isMobile = cachedIsMobile;

            if (immediate) {
                smoothY = targetScrollY;
            } else {
                // Slightly tighter touch-tracking on mobile, velvety silk glide on desktop
                const chaseRate = isMobile ? 10.6 : 8.6;
                const scrollFollow = 1 - Math.exp(-chaseRate * dt);
                smoothY += (targetScrollY - smoothY) * scrollFollow;
            }

            const scrollGap = targetScrollY - smoothY;
            const smoothVel = immediate ? 0 : clamp(scrollGap * (isMobile ? 0.21 : 0.17), -24, 24);

            syncScrollChrome(smoothY);

            const opFollow = 1 - Math.exp(-11.5 * dt);
            const mediaFollow = 1 - Math.exp(-8.2 * dt);
            let maxDelta = Math.abs(scrollGap);

            for (let i = 0; i < boxes.length; i++) {
                const b = boxes[i];
                const elTop = b.baseTop - smoothY;
                const inZone = b.isHero
                    ? smoothY < vh * 1.35
                    : elTop < vh + 380 && elTop + b.height > -380;

                b.inZone = inZone;
                if (!inZone && !immediate) {
                    if (b.promoted) {
                        b.el.style.willChange = '';
                        b.promoted = false;
                    }
                    continue;
                }
                if (isPromoted && !b.promoted) {
                    b.el.style.willChange = 'transform';
                    b.promoted = true;
                }

                const t = computeBoxTarget(b, smoothY, vh, maxScroll, isMobile, smoothVel);

                if (immediate) {
                    b.curY = t.y;
                    b.curScale = t.scale;
                    b.curOp = t.op;
                } else {
                    const boxFollow = 1 - Math.exp(-b.speed * dt);
                    b.curY += (t.y - b.curY) * boxFollow;
                    b.curScale += (t.scale - b.curScale) * boxFollow;
                    b.curOp += (t.op - b.curOp) * opFollow;

                    const dy = Math.abs(t.y - b.curY);
                    const ds = Math.abs(t.scale - b.curScale) * 220;
                    const dop = Math.abs(t.op - b.curOp) * 40;
                    if (dy > maxDelta) maxDelta = dy;
                    if (ds > maxDelta) maxDelta = ds;
                    if (dop > maxDelta) maxDelta = dop;
                }

                // Pure 2D affine GPU transform written directly (zero inherited custom property recalc!)
                const wY = b.curY.toFixed(2);
                const wScale = b.curScale.toFixed(4);
                const tf = `translate3d(0,${wY}px,0) scale(${wScale})`;
                if (tf !== b.lastTf) {
                    b.el.style.transform = tf;
                    b.lastTf = tf;
                }

                // Preserve Alpine search dimming (opacity-30) cleanly
                if (!b.el.classList.contains('opacity-30')) {
                    const opStr = b.curOp >= 0.996 ? '' : b.curOp.toFixed(3);
                    if (opStr !== b.lastOp) {
                        b.el.style.opacity = opStr;
                        b.lastOp = opStr;
                    }
                }
            }

            // Smooth photo parallax inside Hero & Bento frames
            for (let i = 0; i < mediaLayers.length; i++) {
                const m = mediaLayers[i];
                const elTop = m.baseTop - smoothY;
                const inZone = m.isHero
                    ? smoothY < vh * 1.35
                    : elTop < vh + 320 && elTop + m.height > -320;

                m.inZone = inZone;
                if (!inZone && !immediate) {
                    if (m.promoted) {
                        m.el.style.willChange = '';
                        m.promoted = false;
                    }
                    continue;
                }
                if (isPromoted && !m.promoted) {
                    m.el.style.willChange = 'transform';
                    m.promoted = true;
                }

                let targetMediaY = 0;
                if (m.isHero) {
                    const hp = clamp(smoothY / Math.max(420, vh * 0.85), 0, 1);
                    targetMediaY = hp * (isMobile ? 20 : 38);
                } else {
                    const p = clamp((elTop + m.height * 0.5 - vh * 0.5) / (vh * 0.72), -1, 1);
                    targetMediaY = p * (isMobile ? -12 : -22);
                }

                if (immediate) {
                    m.curY = targetMediaY;
                } else {
                    m.curY += (targetMediaY - m.curY) * mediaFollow;
                    const dm = Math.abs(targetMediaY - m.curY);
                    if (dm > maxDelta) maxDelta = dm;
                }

                const mTf = `translate3d(0,${m.curY.toFixed(2)}px,0) scale(1.08)`;
                if (mTf !== m.lastTf) {
                    m.el.style.transform = mTf;
                    m.lastTf = mTf;
                }
            }

            return maxDelta;
        };

        const runLoop = (now) => {
            const dt = lastFrameTime ? clamp((now - lastFrameTime) / 1000, 0.001, 0.04) : 1 / 60;
            lastFrameTime = now;

            const maxDelta = stepBoxes(false, dt);
            if (maxDelta > 0.025) {
                scrollRafId = requestAnimationFrame(runLoop);
            } else {
                // Clean sub-pixel final settle & release GPU will-change (0% idle CPU / VRAM)
                stepBoxes(true, 1 / 60);
                setLayerPromotion(false);
                scrollRafId = null;
                lastFrameTime = 0;
            }
        };

        const wakeScrollEngine = () => {
            if (!scrollRafId) {
                lastFrameTime = 0;
                setLayerPromotion(true);
                scrollRafId = requestAnimationFrame(runLoop);
            }
        };

        window.addEventListener(
            'scroll',
            () => {
                targetScrollY = window.scrollY;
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
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', scheduleRemeasure, { passive: true });
        }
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
