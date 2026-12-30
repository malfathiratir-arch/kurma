@props(['href', 'action'])
<section class="panel-welcome" :class="{ 'has-photo': bgIdx !== 0 }">
    <img :src="wallpapers[bgIdx].url" alt="" fetchpriority="high">
    <x-senja-motion />
    <div class="welcome-text">
        <h2>Assalamualaikum, <em>{{ session('kurma_user.nama', 'Pengurus') }}</em></h2>
        <div class="welcome-actions">
            <a href="{{ $href }}" class="k-btn-gold">{{ $action }} <i data-lucide="arrow-right"></i></a>
            {{ $slot }}
        </div>
    </div>
    <button class="cover-change" @click="nextWallpaper()" title="Ganti gambar sampul" aria-label="Ganti gambar sampul"><i data-lucide="image"></i></button>
</section>
