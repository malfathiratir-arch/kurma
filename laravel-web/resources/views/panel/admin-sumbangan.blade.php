@extends('layouts.panel')
@section('title', 'Uang Sumbangan — Kurma')
@section('page_title', 'Manajemen Uang Sumbangan')

@section('content')
@if(request()->attributes->get('kurmaDisconnected') || request()->attributes->get('kurmaFailed:/sumbangan'))
    <p class="container py-5 text-center" role="status">Laporan kas belum dapat dimuat. <a class="underline" href="{{ url()->current() }}">Muat ulang</a></p>
@else
<div class="grid lg:grid-cols-12 gap-6" x-data="adminSumbangan(@js($sumbanganList))">
    <div class="lg:col-span-5 surface-card p-6 space-y-5">
        <h2 class="font-bold text-base">Catat Sumbangan Masuk</h2>
        <form @submit.prevent="submit()" class="space-y-4">
            <div class="grid grid-cols-3 gap-2">
                @foreach(['Infaq', 'Takziah', 'Acara'] as $t)
                    <button type="button" @click="form.tipe = '{{ $t }}'"
                            :class="form.tipe === '{{ $t }}' ? 'bg-[#E07A16] text-white border-[#E07A16]' : 'surface-card'"
                            class="py-2.5 rounded-xl border text-xs font-bold">{{ $t }}</button>
                @endforeach
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Nama Pemberi *</label>
                <input type="text" x-model="form.nama" required placeholder="Contoh: Hamba Allah" class="k-input">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Nominal (Rp) *</label>
                <input type="number" x-model="form.nominal" required min="100" placeholder="50000" class="k-input tabular-nums">
            </div>
            <button type="submit" :disabled="saving" class="k-btn-primary w-full">
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Sumbangan'"></span>
            </button>
        </form>
    </div>

    <div class="lg:col-span-7 surface-card overflow-hidden">
        <div class="px-6 py-4 bg-emerald-950 text-white flex flex-wrap gap-3 justify-between items-center">
            <div>
                <p class="font-mono text-[10px] uppercase tracking-widest text-amber-400">Total Dana Terkumpul</p>
                <p class="text-xs text-zinc-400" x-text="items.length + ' transaksi'"></p>
            </div>
            <p class="font-display font-bold text-3xl tabular-nums tracking-[-0.02em]" x-text="window.formatRupiah(total)"></p>
        </div>

        <div class="divide-y divide-[#EFECE4] dark:divide-[#262C26] max-h-[540px] overflow-y-auto">
            <template x-if="items.length === 0">
                <div class="p-12 text-center text-sm text-[#6C726C]">Belum ada catatan sumbangan.</div>
            </template>
            <template x-for="item in items" :key="item.id">
                <div class="px-6 py-4 flex items-center justify-between gap-4">
                    <div>
                        <p class="font-bold text-sm" x-text="item.nama"></p>
                        <p class="text-xs text-[#6C726C]" x-text="item.tipe + ' · ' + window.formatTanggalID(item.tanggal)"></p>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="font-bold text-sm tabular-nums text-[#C2600A] dark:text-amber-400" x-text="window.formatRupiah(item.nominal)"></span>
                        <button type="button" @click="hapus(item.id)" class="text-xs text-red-600 hover:underline">Hapus</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

@endif
@push('scripts')
<script>
    function adminSumbangan(initial) {
        return {
            items: initial || [],
            saving: false,
            form: { nama: '', nominal: '', tipe: 'Infaq' },
            get total() { return this.items.reduce((s, x) => s + Number(x.nominal || 0), 0); },
            async submit() {
                this.saving = true;
                try {
                    const created = await window.kurmaApi('POST', '/sumbangan', {
                        nama: this.form.nama,
                        nominal: Number(this.form.nominal),
                        tipe: this.form.tipe,
                    });
                    this.items.unshift(created);
                    this.form = { nama: '', nominal: '', tipe: this.form.tipe };
                    window.kurmaToast('Sumbangan dicatat.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
                finally { this.saving = false; }
            },
            async hapus(id) {
                if (!confirm('Hapus catatan sumbangan ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/sumbangan/${id}`);
                    this.items = this.items.filter(x => x.id !== id);
                    window.kurmaToast('Sumbangan dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            }
        };
    }
</script>
@endpush
@endsection
