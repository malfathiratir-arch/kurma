@props(['events', 'href'])
@php
    $upcoming = collect($events)->whereIn('status', ['ongoing', 'upcoming'])->sortBy('tanggal');
    $recent = collect($events)->whereNotIn('status', ['ongoing', 'upcoming'])->sortByDesc('tanggal');
    $schedule = $upcoming->concat($recent)->take(4);
@endphp
<div class="schedule-grid">
    <div class="schedule-column">
        <section class="surface-card schedule-list">
            <div class="schedule-title">
                <h2>Agenda pengajian</h2>
                <a href="{{ $href }}">Lihat semua <i data-lucide="arrow-right"></i></a>
            </div>
            @forelse($schedule as $event)
                @php $date = explode(' ', \App\Support\KurmaFormat::tanggalPendek($event['tanggal'])); @endphp
                <a href="{{ $href }}?agenda={{ $event['id'] }}#rincian-pengajian" class="schedule-event">
                    <span class="date-tile"><b>{{ $date[0] }}</b>{{ $date[1] ?? '' }}</span>
                    <span class="event-info">
                        <strong>{{ $event['tema'] }}</strong>
                        <span>
                            @if($event['waktu'])<span><i data-lucide="clock"></i>{{ $event['waktu'] }}</span>@endif
                            @if($event['lokasi'])<span><i data-lucide="map-pin"></i>{{ $event['lokasi'] }}</span>@endif
                        </span>
                    </span>
                    <span class="event-status" data-status="{{ $event['status'] }}">{{ \App\Support\KurmaFormat::statusLabel($event['status']) }}</span>
                    <i data-lucide="chevron-right"></i>
                </a>
            @empty
                <p class="panel-caption p-6 text-sm">{{ request()->attributes->get('kurmaDisconnected') || request()->attributes->get('kurmaFailed:/pengajian') ? 'Jadwal belum dapat dimuat.' : 'Belum ada jadwal pengajian.' }}</p>
            @endforelse
        </section>
        {{ $slot }}
    </div>
    <x-agenda-calendar :events="$events" :href="$href" />
</div>
