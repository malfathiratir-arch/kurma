@extends('layouts.public')
@section('title', 'Masuk — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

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
            <div class="auth-wrap stack-4" x-data="{ showPass: false, submitting: false }">
                <div class="stack-2">
                    <h1>Selamat datang</h1>
                    <p class="caption prose">Masuk menggunakan akun pengurus, panitia, atau ketua kelas yang terdaftar.</p>
                </div>

                @if($errors->any())
                    <div class="alert-error" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="stack-3" @submit="submitting = true">
                    @csrf

                    <div class="field">
                        <label class="field-label" for="login-username">Nama pengguna</label>
                        <input id="login-username"
                               type="text"
                               name="username"
                               value="{{ old('username') }}"
                               required
                               autocomplete="username"
                               placeholder="Nama pengguna"
                               aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                               class="field-input">
                        @error('username')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label" for="login-password">Kata sandi</label>
                        <div class="pass-row">
                            <input id="login-password"
                                   type="password" placeholder="Kata sandi" :type="showPass ? 'text' : 'password'"
                                   name="password"
                                   required
                                   autocomplete="current-password"
                                   aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                   class="field-input">
                            <button type="button"
                                    class="btn-secondary"
                                    @click="showPass = !showPass"
                                    :aria-pressed="showPass.toString()"
                                    :aria-label="showPass ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                                <span x-show="!showPass"><i data-lucide="eye"></i></span>
                                <span x-show="showPass" x-cloak><i data-lucide="eye-off"></i></span>
                            </button>
                        </div>
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <button type="submit" class="btn-primary btn-block" :disabled="submitting">
                            <span x-text="submitting ? 'Memeriksa akun...' : 'Masuk'">Masuk</span>
                        </button>
                    </div>
                </form>

                <div style="padding-top: var(--sp-3); border-top: var(--border-w) solid var(--border); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: var(--sp-2);">
                    <span class="caption">Belum punya akun ketua kelas?</span>
                    <a href="/register" class="btn-link">Daftar ketua kelas</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
