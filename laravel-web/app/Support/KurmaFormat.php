<?php

namespace App\Support;

use Carbon\Carbon;

class KurmaFormat
{
    public static function tanggal(?string $dateStr): string
    {
        if (!$dateStr) {
            return '—';
        }
        try {
            Carbon::setLocale('id');
            return Carbon::parse($dateStr)->translatedFormat('l, d F Y');
        } catch (\Throwable) {
            return $dateStr;
        }
    }

    public static function tanggalPendek(?string $dateStr): string
    {
        if (!$dateStr) {
            return '—';
        }
        try {
            Carbon::setLocale('id');
            return Carbon::parse($dateStr)->translatedFormat('d M Y');
        } catch (\Throwable) {
            return $dateStr;
        }
    }

    public static function rupiah(int|float|string|null $amount): string
    {
        $n = (float) ($amount ?? 0);
        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            'upcoming' => 'Akan datang',
            'ongoing' => 'Berlangsung',
            'selesai' => 'Selesai',
            default => ucfirst((string) $status),
        };
    }

    public static function statusClass(?string $status): string
    {
        return match ($status) {
            'upcoming' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60',
            'ongoing' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60',
            'selesai' => 'bg-stone-100 text-stone-600 border-stone-200 dark:bg-zinc-800 dark:text-zinc-300 dark:border-zinc-700',
            default => 'bg-stone-100 text-stone-600 border-stone-200',
        };
    }

    public static function roleLabel(?string $role): string
    {
        return match ($role) {
            'admin' => 'Super Admin',
            'panitia' => 'Panitia Kurma',
            'ketua_kelas' => 'Ketua Kelas',
            default => 'Tamu',
        };
    }
}
