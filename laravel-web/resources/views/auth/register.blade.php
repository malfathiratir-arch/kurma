@php
    $orgName = $dashboard['namaOrganisasi'] ?? 'Organisasi Kurma';
@endphp
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Ketua Kelas — {{ $orgName }}</title>
    <link rel="icon" type="image/png" href="/media/logo-kurma.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen relative bg-[#080504] text-white flex items-center justify-center p-4 sm:p-6 overflow-hidden">
    <img src="/media/makkah-colonnade.jpg" alt="" aria-hidden="true" class="fixed inset-0 -z-10 w-full h-full object-cover opacity-35 blur-[32px] scale-115 pointer-events-none">
    <div class="w-full max-w-md space-y-5">
        <div class="flex items-center justify-between">
            <a href="/login" class="inline-flex items-center gap-2 text-xs font-semibold text-amber-200/80 hover:text-amber-300">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Kembali ke Login
            </a>
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500/25 to-amber-500/15 p-1 border border-amber-400/50">
                <img src="/media/logo-kurma.png" alt="Logo" class="w-full h-full object-contain">
            </div>
        </div>

        <div class="surface-card p-6 sm:p-8">
            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-amber-300 mb-1.5">Registrasi Mandiri</p>
            <h1 class="font-display font-bold text-3xl sm:text-4xl tracking-[-0.03em] text-white">Daftar Ketua Kelas</h1>
            <p class="text-sm text-zinc-300 mt-1 mb-6">Buat akun perwakilan kelas untuk pelaporan uang makan dan diskusi pengajian.</p>

            @if(!$registerOpen)
                <div class="surface-muted rounded-2xl p-6 text-center space-y-3">
                    <div class="w-11 h-11 rounded-full bg-orange-500/20 border border-amber-400/40 mx-auto flex items-center justify-center text-amber-300">
                        <i data-lucide="lock" class="w-5 h-5"></i>
                    </div>
                    <h2 class="font-bold text-base text-white">Pendaftaran Sedang Ditutup</h2>
                    <p class="text-xs text-zinc-300 leading-relaxed">
                        Admin menonaktifkan pendaftaran mandiri sementara waktu. Hubungi panitia atau admin untuk pembuatan akun kelas.
                    </p>
                    <a href="/login" class="k-btn-primary !text-xs mt-2">Kembali ke Masuk</a>
                </div>
            @else
                @if($errors->any())
                    <div class="mb-4 p-3 rounded-xl bg-red-500/15 border border-red-400/40 text-red-200 text-xs font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-amber-100/90 mb-1.5">Nama Lengkap *</label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Ahmad Fauzi" class="k-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-amber-100/90 mb-1.5">Kelas / Rombel</label>
                        <input type="text" name="kelas" value="{{ old('kelas') }}" placeholder="Contoh: XI PPLG 1" class="k-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-amber-100/90 mb-1.5">Username *</label>
                        <input type="text" name="username" value="{{ old('username') }}" required minlength="3" placeholder="Minimal 3 karakter" class="k-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-amber-100/90 mb-1.5">Password *</label>
                        <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="k-input">
                    </div>
                    <button type="submit" class="k-btn-primary w-full !py-3">Buat Akun Ketua Kelas</button>
                </form>
            @endif
        </div>
    </div>
</body>
</html>
