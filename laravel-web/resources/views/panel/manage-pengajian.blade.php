@extends('layouts.panel')
@section('title', 'Kelola Pengajian — Kurma')
@section('page_title', 'Manajemen Pengajian Malam')

@section('content')
<div class="space-y-5" x-data="managePengajian(@js($pengajianList), {{ $canEditPembina ? 'true' : 'false' }})">
    <div class="glass-title-band px-4 sm:px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300">Kelola agenda pengajian malam, atur 1 pemateri &amp; 3+ pendamping ruangan (bisa diacak otomatis), serta dokumentasi foto.</p>
        </div>
        <button type="button" @click="openCreate()" class="k-btn-primary shrink-0 w-full sm:w-auto">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Pengajian
        </button>
    </div>

    <div class="grid lg:grid-cols-12 gap-5">
        {{-- Left Agenda Rail --}}
        <div class="lg:col-span-3 space-y-2.5">
            <template x-if="list.length === 0">
                <div class="surface-card p-10 text-center text-sm text-[#6B5748] dark:text-zinc-400">Belum ada jadwal pengajian.</div>
            </template>
            <template x-for="p in list" :key="p.id">
                <button type="button" @click="selected = p"
                        :class="selected?.id === p.id
                            ? 'bg-gradient-to-br from-amber-500/25 via-orange-600/16 to-black/30 border-amber-300/60 shadow-[inset_0_1.5px_0_rgba(255,244,224,0.45),0_14px_28px_-14px_rgba(224,122,22,0.42)]'
                            : 'surface-card hover:border-amber-300/45'"
                        class="w-full text-left p-4 rounded-[22px] border backdrop-blur-2xl transition-all cursor-pointer">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-700 dark:text-amber-300" x-text="p.status"></span>
                        <span class="text-[11px] text-[#5C493A] dark:text-zinc-400" x-text="window.formatTanggalID(p.tanggal)"></span>
                    </div>
                    <p class="font-bold text-sm text-[#16110D] dark:text-white" x-text="p.tema"></p>
                    <p class="text-xs text-[#5C493A] dark:text-zinc-400 mt-1" x-text="p.lokasi"></p>
                </button>
            </template>
        </div>

        {{-- Wide Detail Workspace --}}
        <div class="lg:col-span-9 space-y-5" x-show="selected">
            <div class="surface-card p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-black/10 dark:border-white/10 pb-4">
                    <div class="min-w-0">
                        <h2 class="font-display font-bold text-2xl sm:text-3xl tracking-tight text-[#16110D] dark:text-white" x-text="selected?.tema"></h2>
                        <p class="text-xs text-[#6B5748] dark:text-zinc-400 mt-1" x-text="window.formatTanggalID(selected?.tanggal) + ' · ' + (selected?.lokasi || '')"></p>
                    </div>
                    <div class="flex gap-2 shrink-0 w-full sm:w-auto">
                        <button type="button" @click="openEdit(selected)" class="k-btn-primary !py-2 !px-4 !text-xs flex-1 sm:flex-none">
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i> Edit Jadwal &amp; Ruang
                        </button>
                        <button type="button" @click="hapus(selected.id)" class="k-btn-secondary !py-2 !px-4 !text-xs !text-red-700 dark:!text-red-400 flex-1 sm:flex-none">Hapus</button>
                    </div>
                </div>

                <div class="space-y-4 text-xs">
                    <div>
                        <p class="font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 mb-2">Kelas Peserta</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(k, i) in (selected?.daftarKelas || [])" :key="i">
                                <span class="px-3 py-1 rounded-full bg-white/10 border border-white/10 font-semibold text-[#16110D] dark:text-zinc-100" x-text="k"></span>
                            </template>
                        </div>
                    </div>

                    <div>
                        <p class="font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 mb-2">Pembagian Ruang, Pemateri &amp; Pendamping</p>
                        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3">
                            <template x-for="(r, i) in (selected?.pembagianRuang || [])" :key="i">
                                <div class="p-4 rounded-[22px] surface-muted hover:-translate-y-0.5 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-3 py-0.5 rounded-full bg-gradient-to-b from-amber-500 to-orange-600 text-white border border-amber-200/35 shadow-[inset_0_1px_0_rgba(255,255,255,0.4)] font-mono font-bold text-[11px]" x-text="'R. ' + r.namaRuang"></span>
                                        <span class="text-[10px] font-semibold text-[#6B5748] dark:text-zinc-300" x-text="r.lantai || ''"></span>
                                    </div>
                                    <p class="font-bold text-xs text-[#16110D] dark:text-white" x-text="(r.kelas || []).join(', ')"></p>
                                    <p class="text-[11px] font-semibold text-amber-700 dark:text-amber-300" x-show="r.pemateri" x-text="'Pemateri: ' + r.pemateri"></p>
                                    <div class="flex flex-wrap gap-1">
                                        <template x-for="(pd, pi) in getRoomPendamping(r)" :key="pi">
                                            <span class="px-2.5 py-0.5 rounded-full bg-black/5 dark:bg-white/[0.10] border border-transparent dark:border-white/[0.10] text-[10px] text-[#3F2E22] dark:text-zinc-100" x-text="pd"></span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Upload Foto Pengajian --}}
                <div class="pt-4 border-t border-black/10 dark:border-white/10 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Dokumentasi / Poster</p>
                        <label class="k-btn-secondary !py-2 !px-3.5 !text-xs cursor-pointer self-start sm:self-auto">
                            <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                            <span x-text="uploadingFoto ? 'Mengunggah...' : 'Upload Foto'"></span>
                            <input type="file" accept="image/*" multiple class="hidden" @change="uploadFotos($event)">
                        </label>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-5 gap-3" x-show="(selected?.foto || []).length > 0">
                        <template x-for="(url, i) in (selected?.foto || [])" :key="i">
                            <div class="relative group rounded-xl overflow-hidden border border-white/15 aspect-video bg-black/30">
                                <img :src="url" class="w-full h-full object-cover">
                                <button type="button" @click="deleteFoto(url)"
                                        class="absolute top-1.5 right-1.5 w-7 h-7 rounded-lg bg-red-600/90 text-white text-xs opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity flex items-center justify-center shadow-md cursor-pointer">&times;</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Komentar --}}
            <div class="surface-card p-5 sm:p-6 space-y-3" x-show="(selected?.komentar || []).length > 0">
                <h3 class="font-bold text-sm">Komentar Ketua Kelas</h3>
                <div class="divide-y divide-black/10 dark:divide-white/10">
                    <template x-for="k in (selected?.komentar || [])" :key="k.id">
                        <div class="py-3 flex items-start justify-between gap-3 text-sm">
                            <div>
                                <p class="font-semibold text-xs text-amber-400" x-text="k.nama + (k.kelas ? ' · ' + k.kelas : '')"></p>
                                <p class="text-[#3F2E22] dark:text-zinc-200 mt-0.5" x-text="k.isi"></p>
                            </div>
                            <button type="button" x-show="canEditPembina" @click="deleteKomentar(k.id)" class="text-xs text-red-400 hover:underline shrink-0">Hapus</button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Create / Edit --}}
    <div x-show="showModal" style="display:none" class="fixed inset-0 z-50 bg-black/55 backdrop-blur-md flex items-center justify-center p-2 sm:p-4">
        <div class="surface-dark w-full max-w-5xl max-h-[92dvh] flex flex-col overflow-hidden shadow-[inset_0_1.5px_0_rgba(255,248,236,0.42),0_32px_80px_-16px_rgba(0,0,0,0.92)]" @click.stop>
            <div class="px-4 sm:px-6 py-4 border-b border-black/10 dark:border-white/10 flex items-center justify-between">
                <h3 class="font-display font-bold text-base" x-text="editId ? 'Edit Pengajian Malam' : 'Tambah Pengajian Malam'"></h3>
                <button type="button" @click="showModal = false" class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-zinc-300 hover:text-white cursor-pointer">&times;</button>
            </div>

            <div class="px-4 sm:px-6 pt-3 border-b border-black/10 dark:border-white/10 flex gap-3 overflow-x-auto no-scrollbar text-xs shrink-0">
                <template x-for="t in ['info','jadwal','panitia','ruang']" :key="t">
                    <button type="button" @click="tab = t"
                            :class="tab === t ? 'border-[#E07A16] text-amber-600 dark:text-amber-400 font-bold' : 'border-transparent text-[#6B5748] dark:text-zinc-400'"
                            class="pb-2.5 px-2 border-b-2 whitespace-nowrap cursor-pointer"
                            x-text="t === 'info' ? 'Info & Kelas' : (t === 'jadwal' ? 'Rundown' : (t === 'panitia' ? 'Panitia & Petugas' : 'Ruang & Acak'))"></button>
                </template>
            </div>

            <form @submit.prevent="save()" novalidate class="flex-1 flex flex-col overflow-hidden">
                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">
                    {{-- Tab Info --}}
                    <div x-show="tab === 'info'" class="space-y-4">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Tanggal *</label>
                                <input type="date" x-model="form.tanggal" class="k-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Status</label>
                                <select x-model="form.status" class="k-input">
                                    <option value="upcoming">Akan Datang</option>
                                    <option value="ongoing">Berlangsung</option>
                                    <option value="selesai">Selesai</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Tema Pengajian *</label>
                            <input type="text" x-model="form.tema" placeholder="Contoh: Adab Penuntut Ilmu" class="k-input">
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Lokasi Utama</label>
                                <input type="text" x-model="form.lokasi" placeholder="Masjid Al-Ikram / Aula Utama" class="k-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Daftar Kelas (pisahkan koma)</label>
                                <input type="text" x-model="form.daftarKelasText" placeholder="PPLG X-1, DKV X-1" class="k-input">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Catatan</label>
                            <textarea x-model="form.catatan" rows="2" class="k-input"></textarea>
                        </div>
                    </div>

                    {{-- Tab Rundown --}}
                    <div x-show="tab === 'jadwal'" class="space-y-3">
                        <template x-for="(j, i) in form.jadwal" :key="i">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <input type="text" x-model="j.waktu" placeholder="19.30" class="k-input col-span-4 sm:col-span-3">
                                <input type="text" x-model="j.kegiatan" placeholder="Kegiatan" class="k-input col-span-7 sm:col-span-4">
                                <input type="text" x-model="j.keterangan" placeholder="Keterangan" class="k-input col-span-11 sm:col-span-4">
                                <button type="button" @click="form.jadwal.splice(i, 1)" class="col-span-1 text-red-500 text-base text-center cursor-pointer">&times;</button>
                            </div>
                        </template>
                        <button type="button" @click="form.jadwal.push({waktu:'', kegiatan:'', keterangan:''})" class="k-btn-secondary !text-xs">+ Tambah Sesi Rundown</button>
                    </div>

                    {{-- Tab Panitia & Pembina --}}
                    <div x-show="tab === 'panitia'" class="space-y-5">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-500 mb-2">Panitia</p>
                            <template x-for="(p, i) in form.panitia" :key="i">
                                <div class="grid grid-cols-12 gap-2 mb-2">
                                    <input type="text" x-model="p.nama" placeholder="Nama" class="k-input col-span-5">
                                    <input type="text" x-model="p.jabatan" placeholder="Jabatan" class="k-input col-span-6">
                                    <button type="button" @click="form.panitia.splice(i, 1)" class="col-span-1 text-red-500">&times;</button>
                                </div>
                            </template>
                            <button type="button" @click="form.panitia.push({nama:'', kelas:'', jabatan:'', tugas:''})" class="k-btn-secondary !text-xs">+ Panitia</button>
                        </div>

                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-500 mb-2">Petugas Teknis</p>
                            <template x-for="(p, i) in form.petugas" :key="i">
                                <div class="grid grid-cols-12 gap-2 mb-2">
                                    <input type="text" x-model="p.nama" placeholder="Nama" class="k-input col-span-5">
                                    <input type="text" x-model="p.tugas" placeholder="Tugas (MC, Tilawah)" class="k-input col-span-6">
                                    <button type="button" @click="form.petugas.splice(i, 1)" class="col-span-1 text-red-500">&times;</button>
                                </div>
                            </template>
                            <button type="button" @click="form.petugas.push({nama:'', kelas:'', jabatan:'', tugas:''})" class="k-btn-secondary !text-xs">+ Petugas</button>
                        </div>

                        <template x-if="canEditPembina">
                            <div class="space-y-4 pt-3 border-t border-black/10 dark:border-white/10">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-amber-400 mb-2">Pembimbing / Pemateri Utama</p>
                                    <template x-for="(p, i) in form.pembimbing" :key="i">
                                        <div class="grid grid-cols-12 gap-2 mb-2">
                                            <input type="text" x-model="p.nama" placeholder="Nama Pemateri" class="k-input col-span-5">
                                            <input type="text" x-model="p.jabatan" placeholder="Peran / Jabatan" class="k-input col-span-6">
                                            <button type="button" @click="form.pembimbing.splice(i, 1)" class="col-span-1 text-red-500">&times;</button>
                                        </div>
                                    </template>
                                    <button type="button" @click="form.pembimbing.push({nama:'', kelas:'', jabatan:'', tugas:''})" class="k-btn-secondary !text-xs">+ Pembimbing</button>
                                </div>
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-amber-400 mb-2">Daftar Pendamping Umum</p>
                                    <template x-for="(p, i) in form.pendamping" :key="i">
                                        <div class="grid grid-cols-12 gap-2 mb-2">
                                            <input type="text" x-model="p.nama" placeholder="Nama Pendamping" class="k-input col-span-5">
                                            <input type="text" x-model="p.jabatan" placeholder="Jabatan" class="k-input col-span-6">
                                            <button type="button" @click="form.pendamping.splice(i, 1)" class="col-span-1 text-red-500">&times;</button>
                                        </div>
                                    </template>
                                    <button type="button" @click="form.pendamping.push({nama:'', kelas:'', jabatan:'', tugas:''})" class="k-btn-secondary !text-xs">+ Pendamping</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Tab Ruang: 1 Pemateri + 3+ Pendamping + Randomizer --}}
                    <div x-show="tab === 'ruang'" class="space-y-4">
                        <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/25 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-amber-600 dark:text-amber-300">Acak Otomatis Pemateri (1 Ustadz) &amp; Pendamping (3+ Orang)</p>
                                    <p class="text-[11px] text-[#5C493A] dark:text-zinc-300">Pisahkan daftar nama dengan tanda titik koma (<code class="font-mono">;</code>) atau baris baru agar gelar seperti <code class="font-mono">, Lc.</code> tetap utuh.</p>
                                </div>
                                <button type="button" @click="randomizeAllRooms()" class="k-btn-gold !py-2 !px-4 !text-xs shrink-0">
                                    <i data-lucide="shuffle" class="w-3.5 h-3.5"></i> Acak Semua Ruangan
                                </button>
                            </div>

                            <div class="grid sm:grid-cols-12 gap-3 text-xs">
                                <div class="sm:col-span-5">
                                    <label class="block text-[11px] font-semibold mb-1">Bank Nama Pemateri (pisahkan ; atau Enter)</label>
                                    <textarea x-model="pemateriPoolText" rows="3" class="k-input !text-xs"></textarea>
                                </div>
                                <div class="sm:col-span-5">
                                    <label class="block text-[11px] font-semibold mb-1">Bank Nama Pendamping (pisahkan ; atau Enter)</label>
                                    <textarea x-model="pendampingPoolText" rows="3" class="k-input !text-xs"></textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold mb-1">Jml / Ruang</label>
                                    <select x-model.number="pendampingPerRoom" class="k-input !text-xs">
                                        <option value="3">3 Orang</option>
                                        <option value="4">4 Orang</option>
                                        <option value="5">5 Orang</option>
                                        <option value="6">6 Orang</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl surface-muted space-y-2">
                            <p class="text-xs font-bold text-amber-600 dark:text-amber-300">Input Cepat Banyak Ruangan (Opsional)</p>
                            <p class="text-[11px] text-[#6B5748] dark:text-zinc-400">Format: <code class="font-mono">Ruang | Kelas1, Kelas2 | Pemateri | Pdp1, Pdp2, Pdp3, Pdp4 | Lantai</code></p>
                            <textarea x-model="bulkRuangText" rows="2" placeholder="221 | PPLG X-1, HTL X-1 | Ust. Ibrahim | Ahmad Fauzan, Rayhan, Bilal, Fajar | Lantai 2" class="k-input font-mono text-xs"></textarea>
                            <button type="button" @click="parseBulkRuang()" class="k-btn-secondary !py-1.5 !px-3.5 !text-xs">Terapkan ke Daftar Ruangan</button>
                        </div>

                        <div class="space-y-3">
                            <template x-for="(r, i) in form.pembagianRuang" :key="i">
                                <div class="p-3.5 rounded-xl surface-muted space-y-2.5">
                                    <div class="grid grid-cols-12 gap-2 items-center">
                                        <div class="col-span-4 sm:col-span-2">
                                            <label class="block text-[10px] font-semibold text-zinc-400 mb-0.5">Ruang</label>
                                            <input type="text" x-model="r.namaRuang" placeholder="221" class="k-input !py-1.5 !text-xs font-mono">
                                        </div>
                                        <div class="col-span-4 sm:col-span-2">
                                            <label class="block text-[10px] font-semibold text-zinc-400 mb-0.5">Lantai</label>
                                            <input type="text" x-model="r.lantai" placeholder="Lantai 2" class="k-input !py-1.5 !text-xs">
                                        </div>
                                        <div class="col-span-12 sm:col-span-4">
                                            <label class="block text-[10px] font-semibold text-zinc-400 mb-0.5">Kelas (pisahkan koma)</label>
                                            <input type="text" x-model="r.kelasText" placeholder="PPLG X-1, HTL X-1" class="k-input !py-1.5 !text-xs">
                                        </div>
                                        <div class="col-span-9 sm:col-span-3">
                                            <label class="block text-[10px] font-semibold text-amber-400 mb-0.5">Pemateri (1 Ustadz)</label>
                                            <input type="text" x-model="r.pemateri" placeholder="Ust. ..." class="k-input !py-1.5 !text-xs">
                                        </div>
                                        <div class="col-span-3 sm:col-span-1 flex items-end justify-end gap-1 pt-4">
                                            <button type="button" @click="randomizeOneRoom(i)" title="Acak ruang ini" class="px-2 py-1.5 rounded-lg bg-amber-500/20 text-amber-300 text-[10px] font-bold hover:bg-amber-500/35 cursor-pointer">Acak</button>
                                            <button type="button" @click="form.pembagianRuang.splice(i, 1)" class="text-red-400 text-base px-1 cursor-pointer">&times;</button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-zinc-400 mb-0.5">Pendamping (bisa lebih dari 3 orang, pisahkan koma)</label>
                                        <input type="text" x-model="r.pendampingText" placeholder="Kak Ahmad, Kak Rayhan, Kak Bilal, Kak Fajar" class="k-input !py-1.5 !text-xs">
                                    </div>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="form.pembagianRuang.push({namaRuang:'', lantai:'', kelasText:'', pemateri:'', pendampingText:''})" class="k-btn-secondary !text-xs">+ Tambah Ruangan</button>
                    </div>
                </div>

                <div class="px-4 sm:px-6 py-4 border-t border-black/10 dark:border-white/10 flex justify-end gap-2 shrink-0 bg-black/5 dark:bg-black/25">
                    <button type="button" @click="showModal = false" class="k-btn-secondary !py-2 !px-4 !text-xs">Batal</button>
                    <button type="submit" :disabled="saving" class="k-btn-primary !py-2 !px-5 !text-xs">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Pengajian'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function managePengajian(initial, canEditPembina) {
        const blankForm = () => ({
            tanggal: new Date().toISOString().slice(0, 10),
            tema: '',
            lokasi: 'Aula Utama',
            status: 'upcoming',
            daftarKelasText: '',
            catatan: '',
            jadwal: [],
            panitia: [],
            petugas: [],
            pendamping: [],
            pembimbing: [],
            pembagianRuang: [],
        });

        const shuffle = (arr) => {
            const copy = [...arr];
            for (let i = copy.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [copy[i], copy[j]] = [copy[j], copy[i]];
            }
            return copy;
        };

        return {
            list: initial || [],
            selected: (initial && initial[0]) ? initial[0] : null,
            canEditPembina,
            showModal: false,
            editId: null,
            tab: 'info',
            saving: false,
            uploadingFoto: false,
            bulkRuangText: '',
            pemateriPoolText: 'Ust. Ibrahim, Lc.; Ustzh. Siti Rahma, M.Pd.; Ust. Salim Al-Hafidz; Ust. Farhan Kamil; Ustzh. Aisyah Zahra, S.Ag.; Ust. Ali Hassan, Lc.; Ustzh. Khadijah Nabila; Ustzh. Fatimah Az-Zahra; Ust. Mahmuddin, S.Pd.I.; Ustzh. Nadia Munawarah',
            pendampingPoolText: 'Ahmad Fauzan; Rayhan Ramadhan; Bilal Hakim; Fajar Maulana; Nadia Rahmawati; Salma Azzahra; Amina Zahra; Hanifah Putri; Muhammad Al-Fathir; Rizky Pratama; Zaid Al-Harits; Daffa Pratama; Siti Nurhaliza; Khadijah Nabila; Aisyah Humaira; Zahra Salsabila; Yusuf Rahman',
            pendampingPerRoom: 4,
            form: blankForm(),
            getRoomPendamping(r) {
                if (!r) return [];
                if (Array.isArray(r.pendampingList) && r.pendampingList.length > 0) return r.pendampingList;
                return String(r.pendamping || '').split(/[,;\n]/).map(s => s.trim()).filter(Boolean);
            },
            splitPool(txt) {
                return Array.from(new Set(String(txt || '').split(/[;\n]/).map(s => s.trim()).filter(Boolean)));
            },
            randomizeOneRoom(idx) {
                const pms = shuffle(this.splitPool(this.pemateriPoolText));
                const pdps = shuffle(this.splitPool(this.pendampingPoolText));
                const target = this.form.pembagianRuang[idx];
                if (!target) return;
                if (pms.length) target.pemateri = pms[0];
                if (pdps.length) {
                    const count = Math.min(Math.max(1, Number(this.pendampingPerRoom) || 4), pdps.length);
                    target.pendampingText = pdps.slice(0, count).join(', ');
                }
                window.kurmaToast(`Ruang ${target.namaRuang || (idx + 1)} diacak.`);
            },
            randomizeAllRooms() {
                if (!this.form.pembagianRuang.length) {
                    window.kurmaToast('Tambahkan ruangan terlebih dahulu sebelum mengacak.', 'error');
                    return;
                }
                const pms = shuffle(this.splitPool(this.pemateriPoolText));
                const pool = this.splitPool(this.pendampingPoolText);
                if (pms.length === 0 || pool.length < 1) {
                    window.kurmaToast('Isi daftar kandidat pemateri & pendamping terlebih dahulu.', 'error');
                    return;
                }
                const count = Math.min(Math.max(1, Number(this.pendampingPerRoom) || 4), pool.length);
                let deck = shuffle(pool);
                let deckCursor = 0;

                this.form.pembagianRuang.forEach((rm, idx) => {
                    rm.pemateri = pms[idx % pms.length];
                    const chosen = [];
                    let safety = 0;
                    while (chosen.length < count && safety < pool.length * 3) {
                        if (deckCursor >= deck.length) {
                            deck = shuffle(pool);
                            deckCursor = 0;
                        }
                        const candidate = deck[deckCursor++];
                        if (!chosen.includes(candidate)) {
                            chosen.push(candidate);
                        }
                        safety++;
                    }
                    rm.pendampingText = chosen.join(', ');
                });
                window.kurmaToast(`Berhasil mengacak 1 pemateri & ${count} pendamping untuk ${this.form.pembagianRuang.length} ruangan.`);
            },
            parseBulkRuang() {
                const lines = (this.bulkRuangText || '').split('\n').map(l => l.trim()).filter(Boolean);
                if (!lines.length) return;
                const parsed = lines.map(line => {
                    const parts = line.split('|').map(s => s.trim());
                    const namaRuang = parts[0] || '';
                    const kelasText = parts[1] || '';
                    const pemateri = parts[2] || '';
                    const pendampingText = parts[3] || '';
                    const m = namaRuang.match(/^(\d)/);
                    const lantai = parts[4] || (m ? `Lantai ${m[1]}` : '');
                    return { namaRuang, lantai, kelasText, pemateri, pendampingText };
                }).filter(r => r.namaRuang);
                this.form.pembagianRuang.push(...parsed);
                this.bulkRuangText = '';
                window.kurmaToast(`${parsed.length} ruangan ditambahkan.`);
            },
            openCreate() {
                this.editId = null;
                this.tab = 'info';
                this.form = blankForm();
                this.showModal = true;
            },
            openEdit(p) {
                this.editId = p.id;
                this.tab = 'info';
                this.form = {
                    tanggal: (p.tanggal || '').slice(0, 10),
                    tema: p.tema || '',
                    lokasi: p.lokasi || 'Aula Utama',
                    status: p.status || 'upcoming',
                    daftarKelasText: (p.daftarKelas || []).join(', '),
                    catatan: p.catatan || '',
                    jadwal: JSON.parse(JSON.stringify(p.jadwal || [])),
                    panitia: JSON.parse(JSON.stringify(p.panitia || [])),
                    petugas: JSON.parse(JSON.stringify(p.petugas || [])),
                    pendamping: JSON.parse(JSON.stringify(p.pendamping || [])),
                    pembimbing: JSON.parse(JSON.stringify(p.pembimbing || [])),
                    pembagianRuang: (p.pembagianRuang || []).map(r => ({
                        namaRuang: r.namaRuang || '',
                        lantai: r.lantai || '',
                        kelasText: (r.kelas || []).join(', '),
                        pemateri: r.pemateri || '',
                        pendampingText: this.getRoomPendamping(r).join(', '),
                    })),
                };
                this.showModal = true;
            },
            async save() {
                if (!this.form.tanggal) {
                    this.tab = 'info';
                    window.kurmaToast('Tanggal pengajian wajib diisi.', 'error');
                    return;
                }
                if (!(this.form.tema || '').trim()) {
                    this.tab = 'info';
                    window.kurmaToast('Tema pengajian wajib diisi.', 'error');
                    return;
                }
                this.saving = true;
                try {
                    const payload = {
                        tanggal: this.form.tanggal,
                        tema: this.form.tema.trim(),
                        lokasi: (this.form.lokasi || '').trim() || 'Aula Utama',
                        status: this.form.status || 'upcoming',
                        catatan: (this.form.catatan || '').trim() || null,
                        daftarKelas: (this.form.daftarKelasText || '').split(',').map(s => s.trim()).filter(Boolean),
                        jadwal: this.form.jadwal.filter(j => (j.waktu || '').trim() || (j.kegiatan || '').trim()),
                        panitia: this.form.panitia.filter(p => (p.nama || '').trim()),
                        petugas: this.form.petugas.filter(p => (p.nama || '').trim()),
                        pendamping: this.form.pendamping.filter(p => (p.nama || '').trim()),
                        pembimbing: this.form.pembimbing.filter(p => (p.nama || '').trim()),
                        pembagianRuang: this.form.pembagianRuang.filter(r => (r.namaRuang || '').trim()).map(r => {
                            const pdList = String(r.pendampingText || '').split(/[,;\n]/).map(s => s.trim()).filter(Boolean);
                            return {
                                namaRuang: r.namaRuang.trim(),
                                lantai: (r.lantai || '').trim(),
                                kelas: (r.kelasText || '').split(',').map(s => s.trim()).filter(Boolean),
                                pemateri: (r.pemateri || '').trim(),
                                pendamping: pdList.join(', '),
                                pendampingList: pdList,
                            };
                        }),
                    };
                    if (this.editId) {
                        const res = await window.kurmaApi('PUT', `/pengajian/${this.editId}`, payload);
                        this.list = this.list.map(x => x.id === res.id ? res : x);
                        this.selected = res;
                        window.kurmaToast('Pengajian berhasil diperbarui.');
                    } else {
                        const res = await window.kurmaApi('POST', '/pengajian', payload);
                        this.list.unshift(res);
                        this.selected = res;
                        window.kurmaToast('Pengajian baru berhasil dibuat.');
                    }
                    this.showModal = false;
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                } finally {
                    this.saving = false;
                }
            },
            async hapus(id) {
                if (!confirm('Hapus pengajian ini beserta data terkait?')) return;
                try {
                    await window.kurmaApi('DELETE', `/pengajian/${id}`);
                    this.list = this.list.filter(x => x.id !== id);
                    this.selected = this.list[0] || null;
                    window.kurmaToast('Pengajian dihapus.');
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                }
            },
            async uploadFotos(e) {
                const files = Array.from(e.target.files || []);
                if (!files.length || !this.selected) return;
                this.uploadingFoto = true;
                try {
                    const fd = new FormData();
                    files.forEach(f => fd.append('foto[]', f));
                    const updated = await window.kurmaApi('POST', `/upload/pengajian/${this.selected.id}/foto`, fd);
                    this.list = this.list.map(x => x.id === updated.id ? updated : x);
                    this.selected = updated;
                    window.kurmaToast('Foto dokumentasi berhasil diunggah.');
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                } finally {
                    this.uploadingFoto = false;
                    e.target.value = '';
                }
            },
            async deleteFoto(url) {
                if (!confirm('Hapus foto ini?') || !this.selected) return;
                try {
                    const updated = await window.kurmaApi('DELETE', `/pengajian/${this.selected.id}/foto`, { url });
                    this.list = this.list.map(x => x.id === updated.id ? updated : x);
                    this.selected = updated;
                    window.kurmaToast('Foto dihapus.');
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                }
            },
            async deleteKomentar(kid) {
                if (!confirm('Hapus komentar ini?') || !this.selected) return;
                try {
                    await window.kurmaApi('DELETE', `/pengajian/${this.selected.id}/komentar/${kid}`);
                    this.selected.komentar = (this.selected.komentar || []).filter(k => k.id !== kid);
                    window.kurmaToast('Komentar dihapus.');
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                }
            }
        };
    }
</script>
@endpush
@endsection
