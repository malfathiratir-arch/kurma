<div class="kurma-intro" id="kurma-intro" hidden>
    <svg class="intro-pattern" width="100%" height="100%" aria-hidden="true">
        <defs>
            <pattern id="kurma-lattice" width="104" height="104" patternUnits="userSpaceOnUse">
                <g fill="none" stroke="#ffbf57" stroke-width=".8">
                    <path d="M0 21H21V0L52 13L83 0V21H104L91 52L104 83H83V104L52 91L21 104V83H0L13 52Z"/>
                    <path d="M0 0L104 104M104 0L0 104M21 21H83V83H21ZM52 8L96 52L52 96L8 52Z"/>
                    <path fill="#291206" d="M52 26L60 33H71V44L78 52L71 60V71H60L52 78L44 71H33V60L26 52L33 44V33H44Z"/>
                </g>
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#kurma-lattice)"/>
    </svg>
    <div class="intro-lockup" aria-hidden="true">
        <x-senja-window id="arrival" />
        <div class="intro-name">KURMA</div>
        <div class="intro-school">SMK Wikrama Bogor</div>
    </div>
    <button type="button">Lewati <span aria-hidden="true">→</span></button>
</div>
<script>
    (() => {
        const root = document.documentElement;
        const intro = document.getElementById('kurma-intro');
        const navigation = performance.getEntriesByType('navigation')[0]?.type;
        const reduced = matchMedia('(prefers-reduced-motion: reduce)');
        let firstVisit = !document.referrer.startsWith(location.origin + '/');
        try {
            firstVisit = !sessionStorage.getItem('kurma:welcome');
            sessionStorage.setItem('kurma:welcome', '1');
        } catch {
            // Use the referrer when the browser blocks session storage.
        }
        if ((navigation && navigation !== 'navigate') || reduced.matches) {
            intro.remove();
            return;
        }

        root.classList.add('senja-animated');
        if (!firstVisit) {
            intro.remove();
            return;
        }

        root.classList.add('kurma-entering');
        intro.hidden = false;
        const dismiss = () => {
            root.classList.remove('kurma-entering');
            intro.remove();
            window.removeEventListener('keydown', dismiss);
            window.removeEventListener('pagehide', dismiss);
            reduced.removeEventListener('change', dismiss);
        };
        intro.addEventListener('click', dismiss);
        intro.addEventListener('animationend', event => {
            if (event.target === intro) dismiss();
        });
        window.addEventListener('keydown', dismiss);
        window.addEventListener('pagehide', dismiss);
        reduced.addEventListener('change', dismiss);
        setTimeout(dismiss, 3000);
    })();
</script>
