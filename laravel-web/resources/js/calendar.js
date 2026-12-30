const dateKey = date => date.toISOString().slice(0, 10);
const bogor = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta' });
const monthName = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'UTC', month: 'long', year: 'numeric',
});
const fullDate = new Intl.DateTimeFormat('id-ID', { timeZone: 'UTC', dateStyle: 'long' });

export default function agendaCalendar(events) {
    const today = bogor.format(new Date());
    const marked = new Set(events.map(event => event.date));
    return {
        today,
        marked,
        month: today.slice(0, 7),
        selected: '',
        get first() { return new Date(this.month + '-01T00:00:00Z'); },
        get title() { return monthName.format(this.first); },
        get results() { return events.filter(event => event.date === this.selected); },
        get days() {
            const start = this.first;
            const offset = (start.getUTCDay() + 6) % 7;
            const end = this.first;
            end.setUTCMonth(end.getUTCMonth() + 1, 0);
            const weeks = Math.ceil((offset + end.getUTCDate()) / 7);
            return Array.from({ length: weeks * 7 }, (_, index) => {
                const date = new Date(start);
                date.setUTCDate(index - offset + 1);
                const iso = dateKey(date);
                return {
                    iso,
                    number: date.getUTCDate(),
                    adjacent: !iso.startsWith(this.month),
                    label: fullDate.format(date) + (marked.has(iso) ? ', ada pengajian' : ''),
                };
            });
        },
        pick(iso) {
            this.month = iso.slice(0, 7);
            this.selected = this.selected === iso ? '' : iso;
        },
        move(delta) {
            const date = this.first;
            date.setUTCMonth(date.getUTCMonth() + delta);
            this.month = dateKey(date).slice(0, 7);
            this.selected = '';
        },
        reset() {
            this.month = today.slice(0, 7);
            this.selected = '';
        },
    };
}
