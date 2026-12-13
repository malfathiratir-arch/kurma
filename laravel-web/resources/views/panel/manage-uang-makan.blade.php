@extends('layouts.panel')
@section('title', 'Rekap Uang Makan — Kurma')
@section('page_title', 'Rekap Uang Makan Kelas')

@section('content')
<div class="space-y-6" x-data="manageUangMakan(@js($uangMakanList), {{ $canDeleteAll ? 'true' : 'false' }})">
    <div class="surface-card p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">Total Terkumpul</p>
            <p class="font-display font-bold text-4xl tabular-nums text-[#C2600A] dark:text-amber-400" x-text="window.formatRupiah(total)"></p>
            <p class="text-xs text-[#6C726C]" x-text="items.length + ' entri kelas'"></p>
        </div>
        <div class="flex gap-2">
            <button type="button" x-show="canDeleteAll && items.length > 0" @click="hapusSemua()" class="k-btn-secondary !text-red-700 dark:!text-red-400 !text-xs">Kosongkan Semua</button>
            <button type="button" @click="exportExcel()" class="k-btn-primary !text-xs">
                <i data-lucide="download" class="w-4 h-4"></i> Export Excel
            </button>
        </div>
    </div>

    <div class="surface-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F3EFE6]/70 dark:bg-[#1A1E1A] border-b border-[#E8E3DA] dark:border-[#262C26] text-[#6C726C] uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 w-14 text-center">No</th>
                        <th class="px-4 py-3.5">Kelas</th>
                        <th class="px-4 py-3.5">Rincian Siswa</th>
                        <th class="px-4 py-3.5">Nominal</th>
                        <th class="px-4 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4] dark:divide-[#262C26]">
                    <template x-if="items.length === 0">
                        <tr><td colspan="5" class="p-12 text-center text-[#6C726C]">Belum ada data uang makan.</td></tr>
                    </template>
                    <template x-for="(item, idx) in items" :key="item.id">
                        <tr class="hover:bg-[#FBF9F5] dark:hover:bg-[#151915]">
                            <td class="px-5 py-3.5 text-center tabular-nums text-[#6C726C]" x-text="idx + 1"></td>
                            <td class="px-4 py-3.5 font-bold" x-text="item.kelas"></td>
                            <td class="px-4 py-3.5 whitespace-pre-line font-mono text-[11px]" x-text="item.nama"></td>
                            <td class="px-4 py-3.5 font-bold tabular-nums text-[#C2600A] dark:text-amber-400" x-text="window.formatRupiah(item.nominal)"></td>
                            <td class="px-4 py-3.5 text-center">
                                <button type="button" @click="hapus(item.id)" class="text-xs text-red-600 hover:underline">Hapus</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function manageUangMakan(initial, canDeleteAll) {
        return {
            items: initial || [],
            canDeleteAll,
            get total() { return this.items.reduce((s, x) => s + Number(x.nominal || 0), 0); },
            exportExcel() {
                if (!this.items.length) return window.kurmaToast('Tidak ada data untuk diexport', 'error');
                const rows = this.items.map((x, i) => ({
                    No: i + 1,
                    Tanggal: x.tanggal,
                    Kelas: x.kelas,
                    Nama_Siswa: x.nama,
                    Nominal: x.nominal,
                }));
                const ws = window.XLSX.utils.json_to_sheet(rows);
                const wb = window.XLSX.utils.book_new();
                window.XLSX.utils.book_append_sheet(wb, ws, 'Rekap Uang Makan');
                window.XLSX.writeFile(wb, `Laporan_Uang_Makan_${new Date().toISOString().slice(0,10)}.xlsx`);
            },
            async hapus(id) {
                if (!confirm('Hapus data ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/uang-makan/${id}`);
                    this.items = this.items.filter(x => x.id !== id);
                    window.kurmaToast('Data dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async hapusSemua() {
                const txt = prompt("Ketik 'HAPUS' untuk mengosongkan semua data uang makan:");
                if (txt !== 'HAPUS') return;
                try {
                    await window.kurmaApi('DELETE', '/uang-makan/all/bulk');
                    this.items = [];
                    window.kurmaToast('Semua data uang makan dikosongkan.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            }
        };
    }
</script>
@endpush
@endsection
