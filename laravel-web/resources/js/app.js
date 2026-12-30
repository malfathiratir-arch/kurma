import Alpine from 'alpinejs';
import {
    createIcons, ChevronDown, ChevronLeft, ChevronRight, Menu, X, LogIn, Search,
    BookOpen, Tent, ClipboardCheck, CalendarDays, Images, ArrowRight,
    MapPin, Wallet, CalendarOff, BookOpenText, Eye, EyeOff, AudioLines, Map as MapIcon, Box, Table2,
} from 'lucide';

createIcons({ icons: {
    ChevronDown, ChevronLeft, ChevronRight, Menu, X, LogIn, Search,
    BookOpen, Tent, ClipboardCheck, CalendarDays, Images, ArrowRight,
    MapPin, Wallet, CalendarOff, BookOpenText, Eye, EyeOff, AudioLines, Map: MapIcon, Box, Table2,
} });

import agendaCalendar from './calendar';

window.Alpine = Alpine;
Alpine.data('agendaCalendar', agendaCalendar);

window.kurmaToast = function (message, type = 'success') {
    const root = document.getElementById('kurma-toast-root');
    if (!root || !message) return;

    const item = document.createElement('div');
    const isError = type === 'error';
    item.setAttribute('role', isError ? 'alert' : 'status');
    item.className = isError ? 'toast-item is-error' : 'toast-item';
    item.textContent = message;
    root.appendChild(item);

    setTimeout(() => item.remove(), 3600);
};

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

window.formatTanggalPendekID = function (dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

window.formatRupiah = function (num) {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
};

Alpine.start();

/**
 * Gerak halus editorial via IntersectionObserver saja (tanpa listener scroll).
 * - Fade + geser 10px, 240ms cubic-bezier(0.22, 1, 0.36, 1).
 * - Masuk dari bawah maupun atas, reset hanya setelah benar-benar keluar layar.
 * - Konten tetap terlihat bila JS gagal atau prefers-reduced-motion aktif.
 */
function initBlockReveal() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    if (!('IntersectionObserver' in window)) {
        return;
    }

    const blocks = Array.from(document.querySelectorAll('[data-block]'));
    if (blocks.length === 0) return;

    const vh = window.innerHeight || 800;

    blocks.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < vh && rect.bottom > 0) {
            el.classList.add('is-in');
        } else if (rect.bottom <= 0) {
            el.classList.add('is-off-above');
        } else {
            el.classList.add('is-off-below');
        }
    });

    document.documentElement.classList.add('js-reveal');

    const enterObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    el.classList.remove('is-off-below', 'is-off-above');
                    el.classList.add('is-in');
                }
            });
        },
        { threshold: 0.04 }
    );

    const exitObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    const el = entry.target;
                    const rootH = entry.rootBounds ? entry.rootBounds.height : window.innerHeight;
                    el.classList.remove('is-in', 'is-off-below', 'is-off-above');
                    if (entry.boundingClientRect.bottom <= 0) {
                        el.classList.add('is-off-above');
                    } else if (entry.boundingClientRect.top >= rootH) {
                        el.classList.add('is-off-below');
                    }
                }
            });
        },
        { threshold: 0 }
    );

    blocks.forEach((el) => {
        enterObserver.observe(el);
        exitObserver.observe(el);
    });
}

document.addEventListener('DOMContentLoaded', initBlockReveal);
