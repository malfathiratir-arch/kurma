@props(['events', 'href'])
@php
    $dates = collect($events)->whereNotNull('tanggal')->map(fn ($event) => [
        'date' => substr($event['tanggal'], 0, 10),
        'name' => $event['tema'],
        'id' => $event['id'],
    ])->values();
@endphp
<section class="agenda-calendar" x-data="agendaCalendar(@js($dates))" aria-label="Kalender pengajian">
    <div class="calendar-head">
        <h2 aria-live="polite" x-text="title"></h2>
        <button type="button" aria-label="Bulan sebelumnya" @click="move(-1)"><i data-lucide="chevron-left"></i></button>
        <button type="button" aria-label="Bulan berikutnya" @click="move(1)"><i data-lucide="chevron-right"></i></button>
    </div>
    <div class="month-grid">
        @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $label)
            <span>{{ $label }}</span>
        @endforeach
        <template x-for="day in days" :key="day.iso">
            <button type="button" :class="{ adjacent: day.adjacent, scheduled: marked.has(day.iso) }"
                    :aria-current="day.iso === today ? 'date' : null" :aria-pressed="day.iso === selected"
                    :aria-label="day.label" x-text="day.number" @click="pick(day.iso)"></button>
        </template>
    </div>
    <div class="calendar-foot">
        <span><i></i>Pengajian</span>
        <button type="button" @click="reset()">Hari ini</button>
    </div>
    <div class="date-detail" x-cloak x-show="selected" aria-live="polite">
        @if(request()->attributes->get('kurmaDisconnected') || request()->attributes->get('kurmaFailed:/pengajian'))
            <span>Jadwal belum dapat dimuat.</span>
        @else
            <span x-show="!results.length">Tidak ada pengajian pada tanggal ini.</span>
            <template x-for="item in results" :key="item.id">
                <a :href="'{{ $href }}?agenda=' + encodeURIComponent(item.id) + '#rincian-pengajian'" x-text="item.name"></a>
            </template>
        @endif
    </div>
</section>
