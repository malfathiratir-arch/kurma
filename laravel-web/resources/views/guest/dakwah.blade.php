@extends('layouts.public')
@section('title', 'Dakwah dan Al-Quran — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
<div x-data="guestDakwah()">
    <section class="page-header">
        <div class="container stack-2">
            <h1>Dakwah dan Al-Quran</h1>
            <p class="caption prose">Mushaf Al-Quran 30 juz beserta terjemahan bahasa Indonesia serta catatan kajian.</p>
        </div>
    </section>

    {{-- Mushaf Digital --}}
    <section class="page-section" data-block aria-labelledby="heading-mushaf">
        <div class="container stack-4">
            <div class="page-header-row">
                <div class="stack-1">
                    <h2 id="heading-mushaf">Mushaf Al-Quran 30 juz</h2>
                    <p class="caption">Sumber teks Arab dan terjemahan: equran.id</p>
                </div>

                <div class="btn-row" style="align-items: end;">
                    <div class="field" style="min-width: 240px;">
                        <label class="field-label" for="pilih-surat">Pilih surat</label>
                        <select id="pilih-surat" x-model="selectedSurat" @change="loadSurat()" class="field-select">
                            <template x-if="listSurat.length === 0">
                                <option value="1">1. Al-Fatihah</option>
                            </template>
                            <template x-for="s in listSurat" :key="s.nomor">
                                <option :value="s.nomor" x-text="s.nomor + '. ' + s.namaLatin + ' (' + s.nama + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div class="btn-row" role="group" aria-label="Atur ukuran huruf Arab">
                        <button type="button" class="btn-secondary" @click="arabicSize = Math.max(22, arabicSize - 2)" aria-label="Perkecil huruf Arab">A-</button>
                        <button type="button" class="btn-secondary" @click="arabicSize = Math.min(44, arabicSize + 2)" aria-label="Perbesar huruf Arab">A+</button>
                    </div>
                </div>
            </div>

            <div class="card card-brass stack-4">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: var(--sp-3); padding-bottom: var(--sp-3); border-bottom: var(--border-w) solid var(--border);">
                    <div class="stack-1">
                        <h3 x-text="quranData ? (quranData.namaLatin + ' — ' + quranData.arti) : 'Al-Fatihah'"></h3>
                        <p class="caption tabular" x-text="quranData ? (quranData.tempatTurun + ' · ' + quranData.jumlahAyat + ' ayat') : 'Memuat data surat...'"></p>
                    </div>
                    <p class="arabic" dir="rtl" lang="ar" style="font-size: 28px; color: var(--ink);" x-text="quranData?.nama || ''"></p>
                </div>

                <div x-show="loadingQuran" role="status" style="padding: var(--sp-5) 0; text-align: center;">
                    <p class="caption">Memuat ayat surat...</p>
                </div>

                <div x-show="!loadingQuran && quranError" x-cloak class="stack-3">
                    <p class="alert-error" role="alert" x-text="quranError"></p>
                    <div>
                        <button type="button" class="btn-secondary" @click="loadSurat()">Muat ulang surat</button>
                    </div>
                </div>

                <div x-show="!loadingQuran && !quranError && quranData" x-cloak class="stack-4">
                    <div x-show="page === 0 && Number(selectedSurat) !== 1 && Number(selectedSurat) !== 9"
                         style="text-align: center; padding-bottom: var(--sp-3); border-bottom: var(--border-w) solid var(--border);">
                        <p class="arabic" dir="rtl" lang="ar" style="font-size: 28px;">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                    </div>

                    <div>
                        <template x-for="ayat in pageAyats" :key="ayat.nomorAyat">
                            <div class="ayat-row">
                                <p class="ayat-arab" dir="rtl" lang="ar" :style="'font-size:' + arabicSize + 'px'">
                                    <span x-text="ayat.teksArab"></span>
                                    <span style="margin-right: var(--sp-2); color: var(--muted);" x-text="'(' + toArabicNum(ayat.nomorAyat) + ')'"></span>
                                </p>
                                <p class="prose caption" x-text="ayat.nomorAyat + '. ' + ayat.teksIndonesia"></p>
                            </div>
                        </template>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: var(--sp-2); padding-top: var(--sp-3); border-top: var(--border-w) solid var(--border);">
                        <button type="button" class="btn-secondary" @click="if (page > 0) page--" :disabled="page === 0">Halaman sebelumnya</button>
                        <span class="caption tabular" x-text="'Halaman ' + (page + 1) + ' dari ' + Math.max(1, totalPages)"></span>
                        <button type="button" class="btn-secondary" @click="if (page + 1 < totalPages) page++" :disabled="page + 1 >= totalPages">Halaman berikutnya</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Catatan Kajian --}}
    <section class="page-section is-subtle has-double-rule" data-block aria-labelledby="heading-kajian">
        <div class="container stack-4">
            <h2 id="heading-kajian">Catatan kajian</h2>

            @if(count($dakwahList) > 0)
                <div class="grid-2">
                    @foreach($dakwahList as $d)
                        <article class="card-flush">
                            @if(!empty($d['youtubeId']))
                                <iframe class="video-frame"
                                        src="https://www.youtube.com/embed/{{ $d['youtubeId'] }}"
                                        title="{{ $d['judul'] }}"
                                        loading="lazy"
                                        allowfullscreen></iframe>
                            @endif
                            <div style="padding: var(--sp-4);" class="stack-2">
                                <div class="agenda-meta-row tabular">
                                    <span>{{ $d['pemateri'] ?: 'Tim Dakwah Kurma' }}</span>
                                    <span>{{ \App\Support\KurmaFormat::tanggalPendek($d['tanggal'] ?? null) }}</span>
                                </div>
                                <h3>{{ $d['judul'] }}</h3>
                                @if(!empty($d['deskripsi']))
                                    <p class="caption prose">{{ $d['deskripsi'] }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="empty-state">Belum ada catatan kajian.</p>
            @endif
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
            quranError: '',
            page: 0,
            perPage: 5,
            arabicSize: 28,
            async init() {
                try {
                    const res = await fetch('https://equran.id/api/v2/surat');
                    if (res.ok) {
                        const json = await res.json();
                        this.listSurat = json.data || [];
                    }
                } catch {}
                await this.loadSurat();
            },
            async loadSurat() {
                this.loadingQuran = true;
                this.quranError = '';
                this.page = 0;
                try {
                    const res = await fetch(`https://equran.id/api/v2/surat/${this.selectedSurat}`);
                    if (!res.ok) throw new Error('Gagal memuat surat.');
                    const json = await res.json();
                    this.quranData = json.data || null;
                    if (!this.quranData) throw new Error('Data surat tidak tersedia.');
                } catch {
                    this.quranData = null;
                    this.quranError = 'Gagal memuat teks surat. Periksa koneksi lalu coba muat ulang.';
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
