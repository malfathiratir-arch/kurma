@extends('layouts.public')
@section('title', 'Monitoring Absensi Siswa — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-8 sm:py-10" x-data="guestAbsensi(@js($absensiList), @js($tanggalList))">
    <div class="glass-title-band p-5 sm:p-6 mb-8">
        <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Rekap Kehadiran</span>
        <h1 class="font-display text-2xl sm:text-5xl font-bold tracking-[-0.03em] text-[#1A120C] dark:text-white mt-1.5">Monitoring Absensi Siswa</h1>
        <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 mt-1.5">Pantau kehadiran pengajian per kelas dan rombel untuk sesi H1 hingga H5.</p>
    </div>

    {{-- Filters --}}
    <div class="surface-card p-5 mb-8 space-y-4">
        <div class="grid sm:grid-cols-2 gap-3">
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-[#787E78] absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="searchRombel" placeholder="Cari rombel (misal: PPLG 1)..." class="k-input pl-10">
            </div>
            <div class="relative">
                <i data-lucide="user-search" class="w-4 h-4 text-[#787E78] absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="searchNama" placeholder="Cari nama siswa..." class="k-input pl-10">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <template x-for="k in ['Semua', 'X', 'XI', 'XII']" :key="k">
                <button type="button" @click="kelas = k"
                        :class="kelas === k ? 'bg-[#E07A16] text-white border-[#E07A16]' : 'bg-[#F3EFE6] dark:bg-zinc-800 text-[#4E544E] dark:text-zinc-300 border-transparent'"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors"
                        x-text="k === 'Semua' ? 'Semua Kelas' : 'Kelas ' + k"></button>
            </template>

            <span class="h-4 w-px bg-[#E2DCD0] dark:bg-zinc-700 mx-1"></span>

            <template x-for="g in [{v:'Semua',l:'L + P'},{v:'L',l:'Laki-laki'},{v:'P',l:'Perempuan'}]" :key="g.v">
                <button type="button" @click="gender = g.v"
                        :class="gender === g.v ? 'bg-[#181A18] dark:bg-white text-white dark:text-[#181A18]' : 'bg-[#F3EFE6] dark:bg-zinc-800 text-[#4E544E] dark:text-zinc-300'"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors"
                        x-text="g.l"></button>
            </template>
        </div>
    </div>

    <template x-if="groups.length === 0">
        <div class="surface-card p-16 text-center text-sm text-[#6C726C]">Tidak ada data siswa untuk filter ini.</div>
    </template>

    <div class="space-y-6">
        <template x-for="g in groups" :key="g.kelas + '-' + g.rombel">
            <div class="surface-card overflow-hidden">
                <div class="px-6 py-4 bg-[#F3EFE6]/70 dark:bg-[#1A1E1A] border-b border-[#E8E3DA] dark:border-[#262C26] flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-base text-[#181A18] dark:text-white" x-text="'Kelas ' + g.kelas + ' — ' + g.rombel"></h2>
                        <p class="text-xs text-[#6C726C]" x-text="g.students.length + ' siswa terdaftar'"></p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#FBF9F5] dark:bg-[#141714] border-b border-[#EFECE4] dark:border-[#262C26] text-[#6C726C] uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3 w-12 text-center">No</th>
                                <th class="px-4 py-3">Nama Siswa</th>
                                <th class="px-4 py-3">Rayon</th>
                                <th class="px-4 py-3 text-center">L/P</th>
                                <template x-for="(tgl, idx) in tanggal" :key="idx">
                                    <th class="px-3 py-3 text-center">
                                        <span x-text="'H' + (idx + 1)"></span>
                                        <span class="block text-[10px] font-normal text-[#C2600A] dark:text-amber-400" x-show="tgl" x-text="shortDate(tgl)"></span>
                                    </th>
                                </template>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EFECE4] dark:divide-[#242924]">
                            <template x-for="(s, idx) in g.students" :key="s.id">
                                <tr class="hover:bg-[#FBF9F5] dark:hover:bg-[#151915]">
                                    <td class="px-5 py-3 text-center tabular-nums text-[#8A908A]" x-text="idx + 1"></td>
                                    <td class="px-4 py-3 font-semibold text-[#181A18] dark:text-white" x-text="s.nama"></td>
                                    <td class="px-4 py-3 text-[#595F59] dark:text-zinc-400" x-text="s.rayon"></td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                              :class="s.gender === 'L' ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'"
                                              x-text="s.gender"></span>
                                    </td>
                                    <template x-for="(checked, h) in s.absensi" :key="h">
                                        <td class="px-3 py-3 text-center">
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-[11px] font-bold"
                                                  :class="checked ? 'bg-amber-500/15 text-[#C2600A] dark:bg-amber-500/20 dark:text-amber-300' : 'bg-stone-100 text-stone-400 dark:bg-zinc-800 dark:text-zinc-500'"
                                                  x-text="checked ? '✓' : '—'"></span>
                                        </td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </div>
</div>

@push('scripts')
<script>
    function guestAbsensi(rows, tanggal) {
        const order = { X: 0, XI: 1, XII: 2 };
        return {
            rows: rows || [],
            tanggal: (tanggal && tanggal.length === 5) ? tanggal : ['', '', '', '', ''],
            kelas: 'Semua',
            gender: 'Semua',
            searchRombel: '',
            searchNama: '',
            get groups() {
                const map = {};
                this.rows.forEach(r => {
                    const key = `${r.kelas}||${r.rombel}`;
                    if (!map[key]) map[key] = { kelas: r.kelas, rombel: r.rombel, students: [] };
                    map[key].students.push(r);
                });
                const qr = this.searchRombel.trim().toLowerCase();
                const qn = this.searchNama.trim().toLowerCase();
                return Object.values(map)
                    .sort((a, b) => ((order[a.kelas] ?? 9) - (order[b.kelas] ?? 9)) || a.rombel.localeCompare(b.rombel))
                    .filter(g => (this.kelas === 'Semua' || g.kelas === this.kelas) && (!qr || g.rombel.toLowerCase().includes(qr)))
                    .map(g => ({
                        ...g,
                        students: g.students.filter(s =>
                            (this.gender === 'Semua' || s.gender === this.gender) &&
                            (!qn || s.nama.toLowerCase().includes(qn))
                        )
                    }))
                    .filter(g => g.students.length > 0);
            },
            shortDate(d) {
                if (!d) return '';
                const dt = new Date(d);
                return Number.isNaN(dt.getTime()) ? d : dt.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
            }
        };
    }
</script>
@endpush
@endsection
