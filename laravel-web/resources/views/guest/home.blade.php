@extends('layouts.public')
@section('title', ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma') . ' — Beranda')

@section('content')
@php
    $orgName = $dashboard['namaOrganisasi'] ?? 'Organisasi Kurma';
    $offline = request()->attributes->get('kurmaDisconnected');
    $agendaUnavailable = $offline || request()->attributes->get('kurmaFailed:/pengajian');
    $cashUnavailable = $offline || request()->attributes->get('kurmaFailed:/sumbangan');
    $showMasukan = !$offline && !request()->attributes->get('kurmaFailed:/dashboard') && (bool) ($dashboard['showMasukan'] ?? true);

    $haramainScenes = [
        [
            'url' => '/media/senja-bogor.webp',
            'label' => 'Senja di Bogor',
            'location' => 'Bogor, Jawa Barat',
            'caption' => 'Ilustrasi masjid di perbukitan Bogor saat senja.',
        ],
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
        if (!empty($bf['url']) && count($haramainScenes) < 7) {
            $haramainScenes[] = [
                'url' => $bf['url'],
                'label' => $bf['caption'] ?? 'Dokumentasi',
                'location' => $bf['caption'] ?? 'Dokumentasi kegiatan',
                'caption' => $bf['caption'] ?? 'Dokumentasi kegiatan organisasi.',
            ];
        }
    }

    $featuredPengajian = collect($pengajianList)
        ->filter(fn ($p) => in_array($p['status'] ?? '', ['ongoing', 'upcoming'], true))
        ->sortBy('tanggal')
        ->first();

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
    <section class="home-hero" :class="{ 'has-photo': idx !== 0 }" aria-label="Beranda">
        <img class="hero-scene" fetchpriority="high" src="{{ $haramainScenes[0]['url'] }}"
             :src="scenes[idx].url" :alt="scenes[idx].caption">
        <x-senja-motion />
        <div class="container hero-inner">
            <div class="hero-copy">
                <p class="bismillah" dir="rtl" lang="ar">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                <h1>@if($orgName === 'Organisasi Kurma')Organisasi <span>Kurma</span>@else{{ $orgName }}@endif</h1>
                <p class="hero-lead">Jadwal pengajian, pembagian ruang, dan kegiatan Masjid Al-Ikram di SMK Wikrama Bogor.</p>

                <div class="room-search" @click.outside="showResults = false" @keydown.escape="showResults = false">
                    <form role="search" @submit.prevent="showResults = true; $refs.query.focus()">
                        <i data-lucide="search"></i>
                        <input type="search" x-ref="query" x-model="quickClass" aria-label="Cari kelas, nomor ruang, atau pemateri"
                               placeholder="Cari kelas atau ruang" @input="showResults = true" @focus="showResults = true">
                        <button class="btn-primary">Cari ruang</button>
                    </form>
                    <div class="room-results" x-show="showResults" x-cloak aria-live="polite">
                        <template x-for="(rm, i) in quickMatches.slice(0, 5)" :key="i">
                            <a :href="'/pengajian?agenda=' + encodeURIComponent(rm.agendaId) + '#rincian-pengajian'">
                                <strong x-text="rm.namaRuang + ' · ' + detectFloor(rm)"></strong>
                                <span class="caption" x-text="[rm._tema, (rm.kelas || []).join(', '), rm.pemateri].filter(Boolean).join(' · ')"></span>
                            </a>
                        </template>
                        <p x-show="!quickClass.trim()">Ketik nama kelas, nomor ruang, atau nama pemateri.</p>
                        <p x-show="quickClass.trim() && !quickMatches.length">{{ $agendaUnavailable ? 'Data ruangan belum dapat dimuat.' : 'Ruang tidak ditemukan. Coba nama kelas atau pemateri lain.' }}</p>
                    </div>
                </div>
            </div>
            <div class="scene-controls">
                <div class="scene-dots">
                    @foreach($haramainScenes as $scene)
                        <button type="button" @click="idx = {{ $loop->index }}" aria-label="{{ $scene['label'] }}"
                                :aria-pressed="idx === {{ $loop->index }}"></button>
                    @endforeach
                </div>
                <button type="button" class="play-murottal" @click="toggleAudio()" :aria-pressed="audioPlaying" x-show="idx === 0">
                    <i data-lucide="audio-lines"></i><span x-text="audioPlaying ? 'Jeda murottal' : 'Putar murottal'"></span>
                </button>
                <span x-show="idx !== 0" class="scene-title" aria-live="polite"><i data-lucide="map-pin"></i><span x-text="scenes[idx].location"></span></span>
                <button class="scene-nav" type="button" @click="idx = (idx + scenes.length - 1) % scenes.length" aria-label="Foto sebelumnya"><i data-lucide="chevron-left"></i></button>
                <button class="scene-nav" type="button" @click="idx = (idx + 1) % scenes.length" aria-label="Foto berikutnya"><i data-lucide="chevron-right"></i></button>
            </div>
        </div>
    </section>

    <div class="container">
        <nav class="shortcuts" aria-label="Akses cepat">
            @foreach([
                ['/pengajian', 'book-open', 'Pengajian'],
                ['/terpal', 'tent', 'Gelar terpal'],
                ['/absen', 'clipboard-check', 'Absensi'],
                ['/piket', 'calendar-days', 'Jadwal piket'],
                ['/dakwah', 'book-open-text', 'Dakwah'],
                ['/galeri', 'images', 'Galeri foto'],
            ] as [$link, $icon, $title])
                <a href="{{ $link }}"><span><i data-lucide="{{ $icon }}"></i></span>{{ $title }}</a>
            @endforeach
        </nav>
        <div class="overview">
            <div class="overview-stack">
            <section class="card agenda" aria-labelledby="agenda-title">
                <div class="overview-head">
                    <h2 id="agenda-title"><i data-lucide="calendar-days"></i>Agenda terdekat</h2>
                    <a href="/pengajian">Lihat semua <i data-lucide="arrow-right"></i></a>
                </div>
                @if($featuredPengajian)
                    <div class="agenda-content">
                        <div class="stack-2">
                            <p class="caption fw-600">{{ \App\Support\KurmaFormat::tanggal($featuredPengajian['tanggal'] ?? null) }} · {{ \App\Support\KurmaFormat::statusLabel($featuredPengajian['status'] ?? '') }}</p>
                            <h3>{{ $featuredPengajian['tema'] }}</h3>
                            <p class="caption">{{ implode(' · ', array_filter([$firstTimeOf($featuredPengajian), $featuredPengajian['lokasi'] ?? '', $firstSpeakerOf($featuredPengajian)])) }}</p>
                            <p class="caption">{{ count($featuredPengajian['pembagianRuang'] ?? []) }} ruang · {{ count($featuredPengajian['daftarKelas'] ?? []) }} kelas · {{ count($featuredPengajian['jadwal'] ?? []) }} sesi</p>
                        </div>
                        @if(!empty($featuredPengajian['pembagianRuang']))
                            <a class="btn-secondary" href="#denah-ruangan">Buka denah</a>
                        @else
                            <a class="btn-secondary" href="/pengajian">Lihat rincian</a>
                        @endif
                    </div>
                @else
                    <div class="agenda-empty">
                        <i data-lucide="calendar-off"></i>
                        <div>
                            <strong>{{ $agendaUnavailable ? 'Jadwal belum dapat dimuat' : 'Belum ada agenda mendatang' }}</strong>
                            <p class="caption">{{ $agendaUnavailable ? 'Periksa koneksi ke server dan coba lagi.' : 'Jadwal pengajian berikutnya akan tampil di sini.' }}</p>
                        </div>
                        @if($agendaUnavailable)<a class="btn-secondary" href="/">Coba lagi</a>@endif
                    </div>
                @endif
            </section>
            <section class="card cash-summary">
                <h2><i data-lucide="wallet"></i>Kas organisasi</h2>
                <p>Total sumbangan tercatat</p>
                <strong class="tabular">{{ $cashUnavailable ? '—' : \App\Support\KurmaFormat::rupiah($totalSumbangan) }}</strong>
                <a href="/uang-sumbangan">Lihat laporan kas <i data-lucide="arrow-right"></i></a>
            </section>
            </div>
            <x-agenda-calendar :events="$pengajianList" href="/pengajian" />
        </div>
    </div>

    {{-- 01. Peta Pembagian Ruangan (Gaya Denah Arsitektural) --}}
    @if($featuredPengajian && !empty($featuredPengajian['pembagianRuang']))
    <section id="denah-ruangan" class="page-section has-double-rule" data-block
             x-data="{ featured: @js($featuredPengajian), spatialSource() { return this.featured; } }"
             aria-labelledby="heading-peta-ruangan">
        <div class="container stack-4">
            <div class="section-head" style="margin-bottom: 0;">
                <div>
                    <h2 id="heading-peta-ruangan">Peta pembagian ruangan</h2>
                </div>
                <a href="/pengajian" class="btn-link">Lihat semua jadwal pengajian</a>
            </div>
            @include('components.room-spatial-map')
        </div>
    </section>
    @endif

    @if($recentPengajian)
    {{-- 02. Daftar Agenda Pengajian (Gaya Jadwal Museum / Institusi) --}}
    <section class="page-section is-subtle" data-block aria-labelledby="heading-daftar-agenda">
        <div class="container">
            <div class="section-head">
                <div>
                    <h2 id="heading-daftar-agenda">Jadwal pengajian terkini</h2>
                </div>
                <a href="/pengajian" class="btn-link">Buka seluruh jadwal</a>
            </div>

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
                                <a href="/pengajian?agenda={{ $p['id'] }}#rincian-pengajian" class="museum-title">{{ $p['tema'] }}</a>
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
        </div>
    </section>

    @endif

    <section class="page-section" data-block>
        <div class="container grid-2">
            <a href="/galeri" class="gallery-cover">
                <img src="/media/madinah-courtyard.jpg" loading="lazy" alt="">
                <span>Galeri kegiatan <i data-lucide="arrow-right"></i></span>
            </a>
            <div class="stack-3">
                <h2>Direktori kegiatan dan layanan</h2>
                <ul class="lined-list">
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/terpal" class="fw-600">Gelar terpal</a>
                        <span class="caption tabular">{{ $offline ? '—' : $totalTerpal }} penempatan</span>
                    </li>
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/absen" class="fw-600">Rekap absensi siswa</a>
                        <span class="caption tabular">{{ $offline ? '—' : $totalSiswa }} siswa tercatat</span>
                    </li>
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/piket" class="fw-600">Jadwal piket masjid</a>
                        <span class="caption">Masjid Al-Ikram</span>
                    </li>
                    <li class="lined-item is-interactive" style="display: flex; justify-content: space-between; gap: var(--sp-3); align-items: baseline;">
                        <a href="/organisasi" class="fw-600">Struktur organisasi</a>
                        <span class="caption tabular">{{ $offline ? '—' : count($pengurusList) }} pengurus</span>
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
            showResults: false,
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
                        if (match) hits.push({ ...rm, _tema: p.tema, agendaId: p.id });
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
