import Alpine from 'alpinejs';
import * as XLSX from 'xlsx';
import {
    createIcons, LayoutDashboard, MoonStar, Tent, Wallet, Images, Users, HandCoins, ClipboardCheck,
    UserCheck, Building2, SlidersHorizontal, X, ExternalLink, LogOut, Menu, Search,
    Sun, Moon, Image, CalendarDays, ArrowRight, Settings, BookOpen, Inbox, UserRoundPlus,
    Download, PenLine, Plus, Shuffle, Upload, ArrowUpRight, ChevronLeft, ChevronRight, Clock, MapPin,
} from 'lucide';

const icons = {
    LayoutDashboard, MoonStar, Tent, Wallet, Images, Users, HandCoins, ClipboardCheck,
    UserCheck, Building2, SlidersHorizontal, X, ExternalLink, LogOut, Menu, Search,
    Sun, Moon, Image, CalendarDays, ArrowRight, Settings, BookOpen, Inbox, UserRoundPlus,
    Download, PenLine, Plus, Shuffle, Upload, ArrowUpRight, ChevronLeft, ChevronRight, Clock, MapPin,
};

import agendaCalendar from './calendar';

window.Alpine = Alpine;
Alpine.data('agendaCalendar', agendaCalendar);
window.XLSX = XLSX;
window.refreshLucideIcons = () => createIcons({ icons });

window.kurmaApi = async function (method, path, body = null) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isFormData = body instanceof FormData;
    const headers = {
        'X-CSRF-TOKEN': token,
        Accept: 'application/json',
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

window.kurmaToast = function (message, type = 'success') {
    const root = document.getElementById('kurma-toast-root');
    if (!root) return;

    const item = document.createElement('div');
    const isError = type === 'error';
    item.setAttribute('role', isError ? 'alert' : 'status');
    item.className = `pointer-events-auto px-4 py-3 rounded border text-sm font-semibold ${
        isError
            ? 'bg-[#9B2C2C] text-white border-[#9B2C2C]'
            : 'bg-[#1F4D3A] text-white border-[#1F4D3A]'
    }`;
    item.textContent = message;
    root.appendChild(item);

    setTimeout(() => item.remove(), 3600);
};

window.initialAgenda = (events) => {
    const id = new URLSearchParams(location.search).get('agenda');
    return events?.find(item => String(item.id) === id) ?? events?.[0] ?? null;
};

const bogorDate = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit',
});
window.todayInBogor = () => bogorDate.format(new Date());

window.formatTanggalID = function (dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('id-ID', {
        timeZone: 'Asia/Jakarta',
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

window.refreshLucideIcons();
