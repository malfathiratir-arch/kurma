@extends('layouts.public')
@section('title', 'Dakwah & Al-Quran — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-12" x-data="guestDakwah(@js($dakwahList))">
    <div class="glass-title-band p-5 sm:p-6">
        <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Pustaka &amp; Mushaf</span>
        <h1 class="font-display text-2xl sm:text-5xl font-bold tracking-[-0.03em] text-[#1A120C] dark:text-white mt-1.5">Dakwah &amp; Al-Quran Digital</h1>
        <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 mt-1.5">Baca Al-Quran 30 juz beserta terjemahan, catatan kajian, dan video pengingat.</p>
    </div>

    {{-- Mushaf Digital --}}
    <section class="space-y-5">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <h2 class="font-display font-bold text-2xl sm:text-3xl tracking-[-0.02em] text-[#0D0F0E] dark:text-white">Mushaf Al-Quran 30 Juz</h2>
                <p class="text-xs text-[#6C726C] mt-0.5">Sumber teks Arab &amp; terjemahan Kemenag RI via equran.id</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <select x-model="selectedSurat" @change="loadSurat()" class="k-input !w-auto min-w-[230px]">
                    <template x-for="s in listSurat" :key="s.nomor">
                        <option :value="s.nomor" x-text="s.nomor + '. ' + s.namaLatin + ' (' + s.nama + ')'"></option>
                    </template>
                </select>
                <div class="inline-flex rounded-xl border border-[#DCD6CA] dark:border-[#2E342E] overflow-hidden">
                    <button type="button" @click="arabicSize = Math.max(22, arabicSize - 2)" class="px-3 py-2 text-xs font-bold bg-white dark:bg-[#1B1F1B] hover:bg-[#F3EFE6]">A-</button>
                    <button type="button" @click="arabicSize = Math.min(44, arabicSize + 2)" class="px-3 py-2 text-xs font-bold bg-white dark:bg-[#1B1F1B] hover:bg-[#F3EFE6] border-l border-[#DCD6CA] dark:border-[#2E342E]">A+</button>
                </div>
            </div>
        </div>

        <div class="surface-card overflow-hidden">
            {{-- Mushaf Header --}}
            <div class="bg-[#10241C] text-[#F5F1E8] px-6 py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] uppercase tracking-[0.2em] text-[#D4B475]" x-text="quranData ? (quranData.tempatTurun + ' · ' + quranData.jumlahAyat + ' Ayat') : 'Memuat...'"></p>
                    <h3 class="font-editorial text-3xl mt-0.5" x-text="quranData ? (quranData.namaLatin + ' — ' + quranData.arti) : 'Al-Fatihah'"></h3>
                </div>
                <p class="font-arabic text-3xl text-[#D4B475]" x-text="quranData?.nama || ''"></p>
            </div>

            <div class="p-6 sm:p-8 bg-[#FDF9EE] dark:bg-[#141714]" x-show="loadingQuran">
                <p class="text-center py-14 text-sm text-[#6C726C]">Menyiapkan lembaran mushaf...</p>
            </div>

            <div class="p-5 sm:p-8 bg-[#FDF9EE] dark:bg-[#141714] space-y-6" x-show="!loadingQuran && quranData">
                <div class="text-center pb-4 border-b border-[#E5DEC9] dark:border-[#262C26]" x-show="page === 0 && Number(selectedSurat) !== 1 && Number(selectedSurat) !== 9">
                    <p class="font-arabic text-3xl text-[#181A18] dark:text-[#F5F1E8]">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                </div>

                <div class="divide-y divide-[#EAE2CC] dark:divide-[#252A25]">
                    <template x-for="ayat in pageAyats" :key="ayat.nomorAyat">
                        <div class="py-5 space-y-3">
                            <p dir="rtl" class="font-arabic leading-[2.3] text-[#181A18] dark:text-[#F2EFE8] text-right" :style="'font-size:' + arabicSize + 'px'">
                                <span x-text="ayat.teksArab"></span>
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full border border-[#B3833A] text-[#8D682B] dark:text-[#D4B475] text-sm mx-1.5 align-middle" x-text="toArabicNum(ayat.nomorAyat)"></span>
                            </p>
                            <p class="text-xs sm:text-sm text-[#595F59] dark:text-zinc-400 leading-relaxed" x-text="ayat.nomorAyat + '. ' + ayat.teksIndonesia"></p>
                        </div>
                    </template>
                </div>

                {{-- Page controls --}}
                <div class="pt-4 border-t border-[#E5DEC9] dark:border-[#262C26] flex items-center justify-between">
                    <button type="button" @click="if (page > 0) page--" :disabled="page === 0" class="k-btn-secondary !text-xs disabled:opacity-40">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i> Halaman Sebelumnya
                    </button>
                    <span class="text-xs font-semibold tabular-nums text-[#6C726C]" x-text="'Halaman ' + (page + 1) + ' / ' + Math.max(1, totalPages)"></span>
                    <button type="button" @click="if (page + 1 < totalPages) page++" :disabled="page + 1 >= totalPages" class="k-btn-secondary !text-xs disabled:opacity-40">
                        Halaman Berikutnya <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Materi Kajian dari DB --}}
    <section class="space-y-5">
        <h2 class="font-editorial text-3xl text-[#181A18] dark:text-white">Catatan Kajian &amp; Video Inspirasi</h2>
        <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-6">
            @forelse($dakwahList as $d)
                <div class="surface-card overflow-hidden flex flex-col">
                    @if(!empty($d['youtubeId']))
                        <div class="aspect-video bg-black">
                            <iframe class="w-full h-full" src="https://www.youtube.com/embed/{{ $d['youtubeId'] }}" title="{{ $d['judul'] }}" allowfullscreen></iframe>
                        </div>
                    @endif
                    <div class="p-6 space-y-2 flex-1">
                        <div class="flex items-center justify-between text-xs text-[#6C726C]">
                            <span class="font-semibold text-[#C2600A] dark:text-amber-400">{{ $d['pemateri'] ?: 'Tim Dakwah Kurma' }}</span>
                            <span>{{ \App\Support\KurmaFormat::tanggalPendek($d['tanggal'] ?? null) }}</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#181A18] dark:text-white">{{ $d['judul'] }}</h3>
                        <p class="text-sm text-[#4E544E] dark:text-zinc-300 leading-relaxed">{{ $d['deskripsi'] }}</p>
                    </div>
                </div>
            @empty
                <div class="surface-card p-10 text-center text-sm text-[#6C726C] md:col-span-2">Belum ada materi kajian tersimpan.</div>
            @endforelse
        </div>
    </section>
</div>

@push('scripts')
<script>
    function guestDakwah() {
        return {
            listSurat: [],
            selectedSurat: 1,
            quranData: null,
            loadingQuran: true,
            page: 0,
            perPage: 5,
            arabicSize: 28,
            async init() {
                try {
                    const res = await fetch('https://equran.id/api/v2/surat');
                    const json = await res.json();
                    this.listSurat = json.data || [];
                } catch {}
                await this.loadSurat();
            },
            async loadSurat() {
                this.loadingQuran = true;
                this.page = 0;
                try {
                    const res = await fetch(`https://equran.id/api/v2/surat/${this.selectedSurat}`);
                    const json = await res.json();
                    this.quranData = json.data || null;
                } catch {
                    this.quranData = null;
                } finally {
                    this.loadingQuran = false;
                }
            },
            get totalPages() {
                const len = this.quranData?.ayat?.length || 0;
                return Math.ceil(len / this.perPage);
            },
            get pageAyats() {
                if (!this.quranData?.ayat) return [];
                const start = this.page * this.perPage;
                return this.quranData.ayat.slice(start, start + this.perPage);
            },
            toArabicNum(n) {
                return String(n).replace(/\d/g, d => '٠١٢٣٤٥٦٧٨٩'[d]);
            }
        };
    }
</script>
@endpush
@endsection
