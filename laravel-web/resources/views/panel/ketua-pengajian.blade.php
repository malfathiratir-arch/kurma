@extends('layouts.panel')
@section('title', 'Pengajian & Komentar — Kurma')
@section('page_title', 'Pengajian Malam & Komentar')

@section('content')
@php $user = session('kurma_user', []); @endphp
<div class="grid lg:grid-cols-12 gap-6" x-data="ketuaPengajian(@js($pengajianList), {{ (int) ($user['id'] ?? 0) }})">
    <div class="lg:col-span-4 space-y-2.5">
        <template x-for="p in list" :key="p.id">
            <button type="button" @click="selected = p"
                    :class="selected?.id === p.id ? 'bg-orange-500/20 border-orange-400 shadow-md' : 'surface-card'"
                    class="w-full text-left p-4 rounded-2xl border transition-all cursor-pointer">
                <p class="font-bold text-sm text-[#1A120C] dark:text-white" x-text="p.tema"></p>
                <p class="text-xs text-[#6B5748] dark:text-zinc-300 mt-1" x-text="formatDate(p.tanggal)"></p>
                <p class="text-[11px] text-orange-600 dark:text-amber-300 mt-1" x-text="(p.komentar || []).length + ' komentar'"></p>
            </button>
        </template>
    </div>

    <div class="lg:col-span-8 space-y-5" x-show="selected" id="rincian-pengajian">
        <div class="surface-card p-5 sm:p-6 space-y-4">
            <h2 class="font-display font-bold text-2xl sm:text-3xl tracking-[-0.02em] text-[#1A120C] dark:text-white" x-text="selected?.tema"></h2>
            <p class="text-sm text-[#6B5748] dark:text-zinc-300" x-text="formatDate(selected?.tanggal) + ' · ' + (selected?.lokasi || '')"></p>
            <div class="flex flex-wrap gap-2" x-show="(selected?.daftarKelas || []).length > 0">
                <template x-for="(k, i) in (selected?.daftarKelas || [])" :key="i">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-orange-500/15 border border-orange-400/25 text-[#1A120C] dark:text-amber-100" x-text="k"></span>
                </template>
            </div>
            <div class="pt-3 border-t border-black/10 dark:border-orange-400/15 space-y-2" x-show="(selected?.pembagianRuang || []).length > 0">
                <p class="text-xs font-bold uppercase tracking-wider text-orange-600 dark:text-amber-300">Pembagian Ruang, Pemateri &amp; Pendamping</p>
                <div class="grid sm:grid-cols-2 gap-2.5 text-xs">
                    <template x-for="(rm, idx) in (selected?.pembagianRuang || [])" :key="idx">
                        <div class="p-3 rounded-xl surface-muted space-y-1">
                            <p class="font-mono font-bold text-orange-600 dark:text-amber-300" x-text="'R. ' + rm.namaRuang + ' · ' + (rm.kelas || []).join(', ')"></p>
                            <p class="font-semibold text-[#1A120C] dark:text-white" x-show="rm.pemateri" x-text="'Pemateri: ' + rm.pemateri"></p>
                            <p class="text-[11px] text-[#5C493A] dark:text-zinc-300" x-show="rm.pendamping || (rm.pendampingList && rm.pendampingList.length)" x-text="'Pendamping: ' + ((rm.pendampingList && rm.pendampingList.length) ? rm.pendampingList.join(', ') : rm.pendamping)"></p>
                        </div>
                    </template>
                </div>
            </div>
            <div class="pt-3 border-t border-black/10 dark:border-orange-400/15" x-show="(selected?.jadwal || []).length > 0">
                <p class="text-xs font-bold uppercase tracking-wider text-[#6C726C] mb-2">Rundown Acara</p>
                <div class="space-y-2">
                    <template x-for="(j, i) in (selected?.jadwal || [])" :key="i">
                        <div class="flex items-start gap-3 text-sm">
                            <span class="px-2.5 py-0.5 rounded-full bg-gradient-to-r from-orange-500 to-amber-500 text-white text-xs font-bold tabular-nums shrink-0" x-text="j.waktu"></span>
                            <div>
                                <p class="font-semibold text-[#1A120C] dark:text-white" x-text="j.kegiatan"></p>
                                <p class="text-xs text-[#6B5748] dark:text-zinc-400" x-show="j.keterangan" x-text="j.keterangan"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Komentar --}}
        <div class="surface-card p-6 space-y-4">
            <h3 class="font-bold text-sm text-[#181A18] dark:text-white">Komentar &amp; Pertanyaan ke Panitia</h3>
            <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                <template x-if="(selected?.komentar || []).length === 0">
                    <p class="text-xs text-[#6C726C] py-4 text-center">Belum ada komentar. Ajukan pertanyaan untuk pengajian ini.</p>
                </template>
                <template x-for="k in (selected?.komentar || [])" :key="k.id">
                    <div :class="k.userId === currentUserId ? 'flex justify-end' : 'flex justify-start'">
                        <div :class="k.userId === currentUserId ? 'bg-[#144534] text-white' : 'bg-[#F3EFE6] dark:bg-zinc-800 text-[#181A18] dark:text-white'"
                             class="px-4 py-2.5 rounded-2xl max-w-md text-sm space-y-1">
                            <p x-text="k.isi"></p>
                            <p class="text-[10px] opacity-75" x-text="k.nama + (k.kelas ? ' · ' + k.kelas : '')"></p>
                        </div>
                    </div>
                </template>
            </div>

            <form @submit.prevent="sendKomentar()" class="flex gap-2 pt-2 border-t border-[#EFECE4] dark:border-[#262C26]">
                <input type="text" x-model="komentarText" required placeholder="Tulis pertanyaan atau catatan kelas..." class="k-input flex-1">
                <button type="submit" :disabled="sending" class="k-btn-primary">
                    <span x-text="sending ? 'Mengirim...' : 'Kirim'"></span>
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function ketuaPengajian(list, uid) {
        return {
            list: list || [],
            currentUserId: uid,
            selected: window.initialAgenda(list),
            komentarText: '',
            sending: false,
            formatDate(d) { return window.formatTanggalID(d); },
            async sendKomentar() {
                if (!this.selected || !this.komentarText.trim()) return;
                this.sending = true;
                try {
                    const res = await window.kurmaApi('POST', `/pengajian/${this.selected.id}/komentar`, { isi: this.komentarText });
                    if (!this.selected.komentar) this.selected.komentar = [];
                    this.selected.komentar.push(res.komentar);
                    this.komentarText = '';
                    window.kurmaToast('Komentar terkirim ke panitia.');
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                } finally {
                    this.sending = false;
                }
            }
        };
    }
</script>
@endpush
@endsection
