import Alpine from 'alpinejs';
import * as XLSX from 'xlsx';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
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

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
});
