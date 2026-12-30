@props(['items'])
<nav class="metric-strip surface-card" aria-label="Statistik organisasi">
    @foreach($items as [$link, $label, $value, $icon, $endpoint])
        <a href="{{ $link }}" class="metric">
            <span class="metric-label"><i data-lucide="{{ $icon }}"></i>{{ $label }}</span>
            <span class="metric-total">{{ request()->attributes->get('kurmaDisconnected') || request()->attributes->get('kurmaFailed:'.$endpoint) ? '—' : $value }}</span>
            <i data-lucide="arrow-up-right" class="metric-go"></i>
        </a>
    @endforeach
</nav>
