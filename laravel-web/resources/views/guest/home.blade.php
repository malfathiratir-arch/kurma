@extends('layouts.public')
@section('title', ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma') . ' — Beranda')

@section('content')
@php
    $orgName = $dashboard['namaOrganisasi'] ?? 'Organisasi Kurma';
    $showMasukan = (bool) ($dashboard['showMasukan'] ?? true);

    $haramainScenes = [
        [
            'url' => '/media/makkah-hero.jpg',
            'label' => 'Makkah Senja',
            'location' => 'Masjidil Haram, Makkah Al-Mukarramah',
            'caption' => 'Pelataran Ka\'bah pada waktu maghrib.',
        ],
        [
            'url' => '/media/makkah-night.jpg',
            'label' => 'Ka\'bah Malam',
            'location' => 'Pelataran Mataf, Masjidil Haram',
            'caption' => 'Suasana malam di pelataran Masjidil Haram.',
        ],
        [
            'url' => '/media/madinah-courtyard.jpg',
            'label' => 'Madinah Pagi',
            'location' => 'Masjid Nabawi, Madinah Al-Munawwarah',
            'caption' => 'Pelataran payung dan Kubah Hijau Masjid Nabawi.',
        ],
        [
            'url' => '/media/makkah-colonnade.jpg',
            'label' => 'Serambi Fajar',
            'location' => 'Serambi Marmer, Masjidil Haram',
            'caption' => 'Cahaya pagi di serambi Masjidil Haram.',
        ],
    ];

    foreach (($dashboard['fotoBanner'] ?? []) as $bf) {
        if (!empty($bf['url']) && count($haramainScenes) < 6) {
            $haramainScenes[] = [
                'url' => $bf['url'],
                'label' => $bf['caption'] ?: 'Dokumentasi',
                'location' => $bf['caption'] ?? 'Dokumentasi kegiatan',
                'caption' => $bf['caption'] ?? 'Dokumentasi kegiatan organisasi.',
            ];
        }
    }

    $featuredPengajian = collect($pengajianList)
        ->filter(fn ($p) => in_array($p['status'] ?? '', ['ongoing', 'upcoming'], true))
        ->sortBy('tanggal')
        ->first() ?? ($pengajianList[0] ?? null);

    $recentPengajian = array_slice($pengajianList, 0, 5);

    $firstTimeOf = function ($p): string {
        $j = $p['jadwal'][0]['waktu'] ?? null;
        return $j ? (string) $j : '—';
    };

    $firstSpeakerOf = function ($p): string {
        if (!empty($p['pembimbing'][0]['nama'])) {
            return (string) $p['pembimbing'][0]['nama'];
        }
        foreach (($p['pembagianRuang'] ?? []) as $rm) {
            if (!empty($rm['pemateri'])) {
                return (string) $rm['pemateri'];
            }
        }
        return '';
    };
@endphp

<div x-data="homeDashboard(@js($featuredPengajian), @js($pengajianList), @js($haramainScenes))">
    {{-- Hero Editorial Asimetris (Desktop 7:5, HP stack rapi — Agenda Terdekat langsung terlihat) --}}
    <section class="home-hero">
        <div class="container hero-grid">
            <div>
                <p class="bismillah" dir="rtl" lang="ar">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                <h1 class="hero-headline">{{ $orgName }}</h1>
                <p class="hero-lead">
                    Pusat jadwal pengajian malam, peta pembagian ruangan, kegiatan masjid, dan catatan kas untuk jamaah serta pengurus.
                </p>

                {{-- Satu Bar Kontrol Terpadu: Cek Cepat & Pilihan Foto Makkah --}}
                <div class="hero-control-bar">
                    <div class="field">
                        <label class="field-label" for="cek-cepat-ruangan">Cek cepat ruangan</label>
                        <div class="pass-row">
                            <input id="cek-cepat-ruangan"
                                   type="search"
                                   x-model="quickClass"
                                   placeholder="Kelas, nomor ruang, atau pemateri"
                                   class="field-input">
                            <button type="button"
                                    class="btn-secondary"
                                    x-show="quickClass.trim().length > 0"
                                    x-cloak
                                    @click="quickClass = ''">Hapus</button>
                        </div>
                    </div>

                    <div class="field">
                        <label class="field-label" for="pilih-haramain-hero">Tampilan foto Haramain</label>
                        <select id="pilih-haramain-hero"
                                class="field-select"
                                :value="idx"
                                @change="idx = Number($event.target.value)">
                            <template x-for="(scene, i) in scenes" :key="i">
                                <option :value="i" x-text="scene.label"></option>
                            </template>
                        </select>
                    </div>
                </div>

                {{-- Hasil Cek Cepat Langsung di Bawah Bar Kontrol --}}
                <div x-show="quickClass.trim().length > 0" x-cloak style="margin-top: var(--sp-3);">
                    <template x-if="quickMatches.length > 0">
                        <ul class="lined-list" aria-live="polite">
                            <template x-for="(rm, i) in quickMatches.slice(0, 5)" :key="i">
                                <li class="lined-item is-interactive" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: var(--sp-2);">
                                    <div>
                                        <span class="serif-title tabular" x-text="'R. ' + rm.namaRuang"></span>
                                        <span class="caption" x-text="' (' + detectFloor(rm) + ') — ' + ((rm.kelas || []).join(', ') || 'Belum ada kelas')"></span>
                                        <span class="caption" x-show="rm.pemateri" x-text="' · ' + rm.pemateri"></span>
                                    </div>
                                    <a href="#denah-ruangan" class="btn-link">Lihat di denah</a>
                                </li>
                            </template>
                        </ul>
                    </template>
                    <template x-if="quickMatches.length === 0">
                        <p class="caption" role="status">Tidak ditemukan ruangan yang sesuai pada jadwal aktif.</p>
                    </template>
                </div>
            </div>

            {{-- Papan Warta Institusi: Agenda Terdekat --}}
            <aside class="notice-board stack-3" aria-labelledby="heading-agenda-terdekat">
                <div class="notice-board-head">
                    <h2 id="heading-agenda-terdekat" style="font-size: var(--fs-h3);">Agenda terdekat</h2>
                    @if($featuredPengajian)
                        @php $isOngoing = ($featuredPengajian['status'] ?? '') === 'ongoing'; @endphp
                        <span class="status-badge {{ $isOngoing ? 'is-accent' : '' }}">
                            <span class="{{ $isOngoing ? 'geo-dot' : 'geo-diamond' }}" aria-hidden="true"></span>
                            <span>{{ \App\Support\KurmaFormat::statusLabel($featuredPengajian['status'] ?? '') }}</span>
                        </span>
                    @endif
                </div>

                @if($featuredPengajian)
                    <div class="stack-2">
                        <div class="stack-1">
                            <p class="notice-date-hero">{{ \App\Support\KurmaFormat::tanggal($featuredPengajian['tanggal'] ?? null) }}</p>
                            @if($firstTimeOf($featuredPengajian) !== '—')
                                <p class="caption tabular fw-600" style="color: var(--accent);">Mulai pukul {{ $firstTimeOf($featuredPengajian) }}</p>
                            @endif
                        </div>

                        <p class="serif-title" style="font-size: 20px;">{{ $featuredPengajian['tema'] }}</p>

                        <div class="agenda-meta-row">
                            @if($firstSpeakerOf($featuredPengajian) !== '')
                                <span>Pemateri: {{ $firstSpeakerOf($featuredPengajian) }}</span>
                            @endif
                            @if(!empty($featuredPengajian['lokasi']))
                                <span>Tempat: {{ $featuredPengajian['lokasi'] }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="notice-metrics">
                        <div>
                            <span class="notice-metric-val">{{ count($featuredPengajian['pembagianRuang'] ?? []) }}</span>
                            <span class="caption">Ruang</span>
                        </div>
                        <div>
                            <span class="notice-metric-val">{{ count($featuredPengajian['daftarKelas'] ?? []) }}</span>
                            <span class="caption">Kelas</span>
                        </div>
                        <div>
                            <span class="notice-metric-val">{{ count($featuredPengajian['jadwal'] ?? []) }}</span>
                            <span class="caption">Sesi</span>
                        </div>
                    </div>

                    <div class="btn-row" style="justify-content: space-between;">
                        <a href="#denah-ruangan" class="btn-primary">Buka peta ruangan</a>
                        <a href="/pengajian" class="btn-link">Lihat rincian</a>
                    </div>
                @else
                    <p class="text-muted">Belum ada agenda.</p>
                @endif
            </aside>
        </div>
    </section>

    {{-- Bingkai Editorial Foto Haramain (Rasio tetap 21:9 desktop / 16:9 HP, keterangan di bawah foto) --}}
    <section class="page-section is-subtle" data-block aria-labelledby="heading-haramain">
        <div class="container stack-3">
            <div class="section-head" style="margin-bottom: 0;">
                <h2 id="heading-haramain" style="font-size: var(--fs-h3);">Arsip foto Masjidil Haram dan Masjid Nabawi</h2>
                <a href="/galeri" class="btn-link">Lihat galeri kegiatan</a>
            </div>

            <figure class="editorial-figure is-wide">
                <img :src="scenes[idx]?.url"
                     :alt="scenes[idx]?.location || 'Masjidil Haram'"
                     width="1280"
                     height="548"
                     loading="lazy">
                <figcaption>
                    <span class="fw-600" style="color: var(--ink);" x-text="scenes[idx]?.location || ''"></span>
                    <span x-text="scenes[idx]?.caption || ''"></span>
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- 01. Peta Pembagian Ruangan (Gaya Denah Arsitektural) --}}
    @if($featuredPengajian && !empty($featuredPengajian['pembagianRuang']))
    <section id="denah-ruangan" class="page-section has-double-rule" data-block
             x-data="{ featured: @js($featuredPengajian), spatialSource() { return this.featured; } }"
             aria-labelledby="heading-peta-ruangan">
        <div class="container stack-4">
            <div class="section-head" style="margin-bottom: 0;">
                <div>
                    <span class="section-index">01</span>
                    <h2 id="heading-peta-ruangan">Peta pembagian ruangan</h2>
                </div>
                <a href="/pengajian" class="btn-link">Lihat semua jadwal pengajian</a>
            </div>
            @include('components.room-spatial-map')
        </div>
    </section>
    @endif

    {{-- 02. Daftar Agenda Pengajian (Gaya Jadwal Museum / Institusi) --}}
    <section class="page-section is-subtle" data-block aria-labelledby="heading-daftar-agenda">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="section-index">02</span>
                    <h2 id="heading-daftar-agenda">Jadwal pengajian terkini</h2>
                </div>
                <a href="/pengajian" class="btn-link">Buka seluruh jadwal</a>
            </div>

            @if(count($recentPengajian) > 0)
                <ul class="lined-list">
                    @foreach($recentPengajian as $p)
                        @php
                            $jam = $firstTimeOf($p);
                            $pemateri = $firstSpeakerOf($p);
                            $isOngoing = ($p['status'] ?? '') === 'ongoing';
                        @endphp
                        <li class="lined-item is-interactive museum-row">
                            <div class="stack-1">
                                <p class="museum-date">{{ \App\Support\KurmaFormat::tanggalPendek($p['tanggal'] ?? null) }}</p>
                                <p class="caption tabular">{{ $jam !== '—' ? 'Pukul ' . $jam : 'Waktu menyusul' }}</p>
                            </div>

                            <div class="stack-1">
                                <a href="/pengajian" class="museum-title">{{ $p['tema'] }}</a>
                                <p class="caption tabular">{{ count($p['pembagianRuang'] ?? []) }} ruang &middot; {{ count($p['daftarKelas'] ?? []) }} kelas</p>
                            </div>

                            <div class="stack-1 caption">
                                @if($pemateri !== '')
                                    <p style="color: var(--ink);">{{ $pemateri }}</p>
                                @endif
                                @if(!empty($p['lokasi']))
                                    <p>{{ $p['lokasi'] }}</p>
                                @endif
                            </div>

                            <span class="status-badge {{ $isOngoing ? 'is-accent' : '' }}">
                                <span class="{{ $isOngoing ? 'geo-dot' : 'geo-square' }}" aria-hidden="true"></span>
                                <span>{{ \App\Support\KurmaFormat::statusLabel($p['status'] ?? '') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="empty-state">Belum ada agenda.</p>
            @endif
        </div>
    </section>

    {{-- 03. Ringkasan Kas & Direktori Layanan Masjid --}}
    <section class="page-section has-double-rule" data-block aria-labelledby="heading-kas-layanan">
        <div class="container grid-2">
            <div class="card card-accent stack-3">
                <div>
                    <span class="section-index">03</span>
                    <h2 id="heading-kas-layanan">Transparansi kas</h2>
                </div>
                <div class="stack-1">
                    <p class="caption">Saldo tercatat saat ini</p>
                    <p class="ledger-balance">{{ \App\Support\KurmaFormat::rupiah($totalSumbangan) }}</p>
                </div>
                <p class="caption prose">Mencakup pemasukan infaq, dana takziah, dan dana kegiatan organisasi yang dapat dipantau secara terbuka.</p>
                <div>
                    <a href="/uang-sumbangan" class="btn-secondary">Lihat laporan kas lengkap</a>
                </div>
            </div>

            <div class="stack-3">
                <h2>Direktori kegiatan dan layanan</h2>
                <ul class="lined-list">
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/terpal" class="fw-600">Gelar terpal</a>
                        <span class="caption tabular">{{ $totalTerpal }} penempatan</span>
                    </li>
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/absen" class="fw-600">Rekap absensi siswa</a>
                        <span class="caption tabular">{{ $totalSiswa }} siswa tercatat</span>
                    </li>
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/piket" class="fw-600">Jadwal piket masjid</a>
                        <span class="caption">Masjid Al-Ikram</span>
                    </li>
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/organisasi" class="fw-600">Struktur organisasi</a>
                        <span class="caption tabular">{{ count($pengurusList) }} personil</span>
                    </li>
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/dakwah" class="fw-600">Dakwah dan Al-Quran 30 juz</a>
                        <span class="caption">Mushaf &amp; kajian</span>
                    </li>
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/aplikasi" class="fw-600">Aplikasi Android Kurma</a>
                        <span class="caption">Unduh APK</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    {{-- 04. Kotak Masukan Jamaah --}}
    @if($showMasukan)
    <section class="page-section is-subtle" data-block aria-labelledby="heading-masukan" x-data="masukanForm(@js($masukanList))">
        <div class="container grid-2">
            <div class="card stack-3">
                <div>
                    <span class="section-index">04</span>
                    <h2 id="heading-masukan">Kotak masukan jamaah</h2>
                </div>
                <p class="caption prose">Sampaikan saran atau catatan terkait pelaksanaan pengajian dan kegiatan masjid.</p>

                <form @submit.prevent="submit()" class="stack-3" novalidate>
                    <div class="field">
                        <label class="field-label" for="masukan-nama">Nama lengkap</label>
                        <input id="masukan-nama" type="text" x-model="form.nama" required
                               :aria-invalid="Boolean(errors.nama).toString()"
                               class="field-input">
                        <p class="field-error" x-show="errors.nama" x-text="errors.nama" x-cloak></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="masukan-rombel">Kelas atau rombel</label>
                        <input id="masukan-rombel" type="text" x-model="form.rombel" required
                               placeholder="Contoh: X PPLG 1"
                               :aria-invalid="Boolean(errors.rombel).toString()"
                               class="field-input">
                        <p class="field-error" x-show="errors.rombel" x-text="errors.rombel" x-cloak></p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="masukan-isi">Isi masukan</label>
                        <textarea id="masukan-isi" x-model="form.masukan" required rows="3"
                                  :aria-invalid="Boolean(errors.masukan).toString()"
                                  class="field-textarea"></textarea>
                        <p class="field-error" x-show="errors.masukan" x-text="errors.masukan" x-cloak></p>
                    </div>

                    <p class="alert-error" role="alert" x-show="submitError" x-text="submitError" x-cloak></p>
                    <p class="alert-status" role="status" x-show="submitSuccess" x-text="submitSuccess" x-cloak></p>

                    <div>
                        <button type="submit" :disabled="sending" class="btn-primary">
                            <span x-text="sending ? 'Mengirim masukan...' : 'Kirim masukan'">Kirim masukan</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="stack-3">
                <h3>Catatan masukan terbaru</h3>
                <template x-if="items.length === 0">
                    <p class="empty-state">Belum ada masukan.</p>
                </template>
                <ul class="lined-list" x-show="items.length > 0">
                    <template x-for="m in items.slice(0, 4)" :key="m.id">
                        <li class="lined-item stack-1">
                            <p class="prose" x-text="m.masukan"></p>
                            <p class="caption" x-text="m.nama + ' — ' + m.rombel"></p>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </section>
    @endif
</div>

@push('scripts')
<script>
    function homeDashboard(featured, allPengajian, scenes) {
        return {
            featured,
            allPengajian: allPengajian || [],
            scenes: scenes || [],
            idx: 0,
            quickClass: '',
            pendampingTags(rm) {
                if (!rm) return [];
                if (Array.isArray(rm.pendampingList) && rm.pendampingList.length > 0) return rm.pendampingList;
                return String(rm.pendamping || '').split(/[,;\n]/).map(s => s.trim()).filter(Boolean);
            },
            detectFloor(rm) {
                if (rm.lantai && rm.lantai.trim()) return rm.lantai.trim();
                const m = String(rm.namaRuang || '').trim().match(/^(\d)/);
                return m ? `Lantai ${m[1]}` : 'Area Masjid';
            },
            get quickMatches() {
                const q = this.quickClass.trim().toLowerCase();
                if (!q) return [];
                const sources = this.featured
                    ? [this.featured, ...this.allPengajian.filter(p => p.id !== this.featured.id)]
                    : this.allPengajian;
                const hits = [];
                sources.forEach(p => {
                    (p.pembagianRuang || []).forEach(rm => {
                        const match = String(rm.namaRuang || '').toLowerCase().includes(q)
                            || String(rm.pemateri || '').toLowerCase().includes(q)
                            || this.pendampingTags(rm).some(pd => pd.toLowerCase().includes(q))
                            || (rm.kelas || []).some(c => String(c).toLowerCase().includes(q));
                        if (match) hits.push({ ...rm, _tema: p.tema });
                    });
                });
                return hits;
            }
        };
    }

    function masukanForm(initial) {
        return {
            items: initial || [],
            form: { nama: '', rombel: '', masukan: '' },
            errors: { nama: '', rombel: '', masukan: '' },
            submitError: '',
            submitSuccess: '',
            sending: false,
            async submit() {
                this.errors = { nama: '', rombel: '', masukan: '' };
                this.submitError = '';
                this.submitSuccess = '';

                if (!this.form.nama.trim()) this.errors.nama = 'Nama lengkap wajib diisi.';
                if (!this.form.rombel.trim()) this.errors.rombel = 'Kelas atau rombel wajib diisi.';
                if (!this.form.masukan.trim()) this.errors.masukan = 'Isi masukan wajib diisi.';
                if (this.errors.nama || this.errors.rombel || this.errors.masukan) return;

                this.sending = true;
                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch('/bff/public/masukan', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(this.form)
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Gagal mengirim masukan.');
                    this.items.unshift(data);
                    this.form = { nama: '', rombel: '', masukan: '' };
                    this.submitSuccess = 'Masukan Anda telah dicatat.';
                    window.kurmaToast('Masukan Anda telah dicatat.');
                } catch (err) {
                    this.submitError = err.message || 'Gagal mengirim masukan.';
                } finally {
                    this.sending = false;
                }
            }
        };
    }
</script>
@endpush
@endsection
