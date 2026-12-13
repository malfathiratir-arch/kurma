@extends('layouts.panel')
@section('title', 'Uang Makan Kelas — Kurma')
@section('page_title', 'Catat Uang Makan Kelas')

@section('content')
@php $user = session('kurma_user', []); @endphp
<div class="grid lg:grid-cols-12 gap-6" x-data="ketuaUangMakan(@js($uangMakanList), @js($user['kelas'] ?? ''))">
    <div class="lg:col-span-5 surface-card p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-base text-[#181A18] dark:text-white" x-text="editingId ? 'Edit Catatan Uang Makan' : 'Tambah Uang Makan'"></h2>
            <span class="text-xs font-semibold text-[#C2600A] dark:text-amber-400">Rp 18.000 / siswa</span>
        </div>

        <form @submit.prevent="submit()" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-[#4E544E] mb-1">Kelas / Rombel</label>
                <input type="text" x-model="form.kelas" required placeholder="Contoh: XII IPA 1" class="k-input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#4E544E] mb-1">Daftar Siswa (tekan Enter untuk nomor otomatis)</label>
                <textarea x-ref="namaBox" x-model="form.nama" @keydown.enter="autoNumber($event)" @input="recalc()" rows="6" required class="k-input font-mono text-xs"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#4E544E] mb-1">Total Nominal (Rp)</label>
                <input type="number" x-model="form.nominal" required min="0" class="k-input tabular-nums font-bold">
            </div>
            <div class="flex gap-2">
                <button type="submit" :disabled="saving" class="k-btn-primary flex-1">
                    <span x-text="saving ? 'Menyimpan...' : (editingId ? 'Perbarui Data' : 'Simpan Catatan')"></span>
                </button>
                <button type="button" x-show="editingId" @click="resetForm()" class="k-btn-secondary">Batal</button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-7 surface-card overflow-hidden">
        <div class="px-6 py-4 bg-[#17120E] text-white flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-widest text-amber-200/75">Riwayat Saya</p>
                <p class="text-xs text-zinc-300" x-text="items.length + ' catatan tersimpan'"></p>
            </div>
            <div class="text-right">
                <p class="font-mono text-[10px] uppercase tracking-wider text-amber-400">Total</p>
                <p class="font-display font-bold text-3xl tabular-nums tracking-[-0.02em]" x-text="formatRp(totalNominal)"></p>
            </div>
        </div>

        <div class="divide-y divide-[#EFECE4] dark:divide-[#262C26] max-h-[540px] overflow-y-auto">
            <template x-if="items.length === 0">
                <div class="p-12 text-center text-sm text-[#6C726C]">Belum ada catatan uang makan.</div>
            </template>
            <template x-for="item in items" :key="item.id">
                <div class="p-5 flex items-start justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 dark:bg-amber-500/15 text-[#C2600A] dark:text-amber-300" x-text="item.kelas"></span>
                            <span class="text-xs text-[#6C726C]" x-text="window.formatTanggalID(item.tanggal)"></span>
                        </div>
                        <p class="text-sm text-[#181A18] dark:text-zinc-200 whitespace-pre-line font-mono text-xs leading-relaxed" x-text="item.nama"></p>
                        <p class="text-sm font-bold tabular-nums text-[#C2600A] dark:text-amber-400" x-text="formatRp(item.nominal)"></p>
                    </div>
                    <div class="flex gap-1.5 shrink-0">
                        <button type="button" @click="startEdit(item)" class="k-btn-secondary !px-2.5 !py-1.5 !text-xs">Edit</button>
                        <button type="button" @click="hapus(item.id)" class="k-btn-secondary !px-2.5 !py-1.5 !text-xs !text-red-700">Hapus</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function ketuaUangMakan(list, defaultKelas) {
        const HARGA = 18000;
        return {
            items: list || [],
            editingId: null,
            saving: false,
            form: { kelas: defaultKelas || '', nama: '1. ', nominal: 0 },
            get totalNominal() { return this.items.reduce((s, x) => s + Number(x.nominal || 0), 0); },
            formatRp(v) { return window.formatRupiah(v); },
            countLines(txt) {
                return (txt || '').split('\n').filter(l => l.trim() && /^\d+\./.test(l.trim())).length;
            },
            recalc() {
                this.form.nominal = this.countLines(this.form.nama) * HARGA;
            },
            autoNumber(e) {
                e.preventDefault();
                const el = e.target;
                const start = el.selectionStart, end = el.selectionEnd;
                const val = this.form.nama;
                const prevLines = val.substring(0, start).split('\n');
                const m = prevLines[prevLines.length - 1].match(/^(\d+)\.\s*/);
                const next = `\n${m ? parseInt(m[1], 10) + 1 : 1}. `;
                this.form.nama = val.substring(0, start) + next + val.substring(end);
                this.recalc();
                this.$nextTick(() => {
                    el.selectionStart = el.selectionEnd = start + next.length;
                });
            },
            startEdit(item) {
                this.editingId = item.id;
                this.form = { kelas: item.kelas, nama: item.nama, nominal: item.nominal };
            },
            resetForm() {
                this.editingId = null;
                this.form = { kelas: defaultKelas || '', nama: '1. ', nominal: 0 };
            },
            async submit() {
                this.saving = true;
                try {
                    const payload = { kelas: this.form.kelas, nama: this.form.nama, nominal: Number(this.form.nominal) };
                    if (this.editingId) {
                        const updated = await window.kurmaApi('PUT', `/uang-makan/${this.editingId}`, payload);
                        this.items = this.items.map(x => x.id === updated.id ? updated : x);
                        window.kurmaToast('Catatan uang makan diperbarui.');
                    } else {
                        const created = await window.kurmaApi('POST', '/uang-makan', payload);
                        this.items.unshift(created);
                        window.kurmaToast('Catatan uang makan disimpan.');
                    }
                    this.resetForm();
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                } finally {
                    this.saving = false;
                }
            },
            async hapus(id) {
                if (!confirm('Hapus catatan ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/uang-makan/${id}`);
                    this.items = this.items.filter(x => x.id !== id);
                    window.kurmaToast('Catatan dihapus.');
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                }
            }
        };
    }
</script>
@endpush
@endsection
