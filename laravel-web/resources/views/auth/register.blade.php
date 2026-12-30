@extends('layouts.public')
@section('title', 'Daftar Ketua Kelas — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
<section class="page-section auth-page">
    <div class="container">
        <div class="auth-frame">
            <aside class="auth-art">
                <x-senja-window id="auth-senja" />
                <p class="arabic" lang="ar">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                <strong>{{ $dashboard['namaOrganisasi'] ?? 'Organisasi Kurma' }}</strong>
                <p>Masjid Al-Ikram · SMK Wikrama Bogor</p>
            </aside>
            <div class="auth-wrap stack-4" x-data="{ submitting: false }">
                <div class="stack-2">
                    <h1>Daftar Ketua Kelas</h1>
                    <p class="caption prose">Buat akun perwakilan kelas untuk pelaporan uang makan dan koordinasi pengajian.</p>
                </div>

                @if(request()->attributes->get('kurmaDisconnected') || request()->attributes->get('kurmaFailed:/auth/register-status'))
                    <p class="caption" role="status">Status pendaftaran belum dapat dimuat.</p>
                @elseif(!$registerOpen)
                    <div class="stack-3" style="padding-top: var(--sp-4); border-top: var(--border-w) solid var(--border);">
                        <h2>Pendaftaran ditutup sementara</h2>
                        <p class="caption prose">Pendaftaran mandiri sedang dinonaktifkan oleh admin. Hubungi pengurus atau panitia untuk pembuatan akun.</p>
                        <div>
                            <a href="/login" class="btn-primary">Kembali ke halaman masuk</a>
                        </div>
                    </div>
                @else
                    @if($errors->any())
                        <div class="alert-error" role="alert">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.submit') }}" class="stack-3" @submit="submitting = true">
                        @csrf

                        <div class="field">
                            <label class="field-label" for="reg-nama">Nama lengkap</label>
                            <input id="reg-nama" type="text" name="nama" value="{{ old('nama') }}" required autocomplete="name"
                                   aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}" class="field-input">
                            @error('nama')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field-label" for="reg-kelas">Kelas atau rombel (opsional)</label>
                            <input id="reg-kelas" type="text" name="kelas" value="{{ old('kelas') }}" placeholder="Contoh: XI PPLG 1"
                                   aria-invalid="{{ $errors->has('kelas') ? 'true' : 'false' }}" class="field-input">
                            @error('kelas')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field-label" for="reg-username">Nama pengguna</label>
                            <input id="reg-username" type="text" name="username" value="{{ old('username') }}" required minlength="3" autocomplete="username"
                                   aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}" class="field-input">
                            <p class="field-hint">Minimal 3 karakter.</p>
                            @error('username')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field-label" for="reg-password">Kata sandi</label>
                            <input id="reg-password" type="password" name="password" required minlength="6" autocomplete="new-password"
                                   aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" class="field-input">
                            <p class="field-hint">Minimal 6 karakter.</p>
                            @error('password')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <button type="submit" class="btn-primary btn-block" :disabled="submitting">
                                <span x-text="submitting ? 'Membuat akun...' : 'Daftar akun'">Daftar akun</span>
                            </button>
                        </div>
                    </form>

                    <div style="padding-top: var(--sp-3); border-top: var(--border-w) solid var(--border); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: var(--sp-2);">
                        <span class="caption">Sudah punya akun?</span>
                        <a href="/login" class="btn-link">Masuk ke akun</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
