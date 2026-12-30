@extends('layouts.panel')
@section('title', 'Dashboard Admin — Kurma')
@section('page_title', 'Dashboard Admin')

@section('content')
<div class="panel-home" x-data="{ registerOpen: {{ !empty($dashboard['registerTerbuka']) ? 'true' : 'false' }},
    toggling: false,
    async toggleReg() {
        this.toggling = true;
        try {
            const res = await window.kurmaApi('PATCH', '/dashboard/toggle-register');
            this.registerOpen = res.registerTerbuka;
            window.kurmaToast(res.message);
        } catch (e) {
            window.kurmaToast(e.message, 'error');
        } finally {
            this.toggling = false;
        }
    }
}">
    <x-panel-welcome href="/admin/pengajian" action="Kelola pengajian">
        <a href="/admin/settings" class="inline-flex items-center gap-2 rounded-xl border border-white/50 bg-black/15 px-4 py-2.5 text-sm font-semibold hover:bg-white/15">
            <i data-lucide="settings"></i>Pengaturan
        </a>
    </x-panel-welcome>

    <x-panel-metrics :items="[
        ['/admin/pengajian', 'Pengajian malam', $stats['pengajian'], 'book-open', '/pengajian'],
        ['/admin/users', 'Akun terdaftar', $stats['users'], 'users', '/users'],
        ['/admin/absen', 'Siswa terdaftar', $stats['siswa'], 'user-check', '/absensi'],
        ['/admin/uang-sumbangan', 'Total sumbangan', \App\Support\KurmaFormat::rupiah($stats['sumbangan']), 'wallet', '/sumbangan'],
    ]" />

    <x-panel-schedule :events="$recentPengajian" href="/admin/pengajian">
        <nav class="task-links surface-card" aria-label="Akses cepat">
            @foreach([
                ['/admin/gelar-terpal', 'tent', 'Gelar terpal', 'terpal', '/gelar-terpal'],
                ['/admin/piket', 'clipboard-check', 'Piket masjid', null, null],
                ['/admin/uangmakan', 'hand-coins', 'Uang makan', null, null],
                ['/admin/settings', 'inbox', 'Masukan', 'masukan', '/masukan'],
            ] as [$link, $icon, $label, $metric, $endpoint])
                <a href="{{ $link }}">
                    <i data-lucide="{{ $icon }}"></i>{{ $label }}
                    @if($metric && !request()->attributes->get('kurmaDisconnected') && !request()->attributes->get('kurmaFailed:'.$endpoint))
                        <span>{{ $stats[$metric] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </x-panel-schedule>

    @if(!request()->attributes->get('kurmaDisconnected') && !request()->attributes->get('kurmaFailed:/dashboard'))
        <section class="surface-card flex flex-wrap items-center justify-between gap-4 p-5">
            <div class="flex items-center gap-4">
                <i data-lucide="user-round-plus" class="hidden text-emerald-600 sm:block dark:text-emerald-300"></i>
                <div>
                    <h2 class="text-sm font-bold">Pendaftaran ketua kelas</h2>
                    <p class="panel-caption mt-1 text-xs" x-text="registerOpen ? 'Ketua kelas dapat membuat akun sendiri.' : 'Hanya admin dan panitia yang dapat menambah akun.'"></p>
                </div>
            </div>
            <button role="switch" type="button" class="registration-switch" aria-label="Pendaftaran mandiri ketua kelas"
                    :aria-checked="registerOpen.toString()" @click="toggleReg()" :disabled="toggling">
                <span x-text="toggling ? 'Memproses…' : (registerOpen ? 'Dibuka' : 'Ditutup')"></span>
                <span class="switch-rail"></span>
            </button>
        </section>
    @endif

</div>
@endsection
