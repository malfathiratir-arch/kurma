<div class="senja-motion" aria-hidden="true">
    <svg class="senja-flock" viewBox="0 0 160 72" fill="#381606">
        @foreach([[17,42,0.65],[39,29,0.94],[75,20,1],[73,49,0.67],[106,35,0.8],[132,14,0.54]] as [$x,$y,$scale])
            <g transform="translate({{ $x }} {{ $y }}) scale({{ $scale }})">
                <g class="senja-bird" style="--phase: -{{ $loop->index * 117 }}ms">
                    <path d="M-12-3Q-6-7 0-1Q7-6 12-3Q6-4 0 3Q-4-3-12-3"/>
                </g>
            </g>
        @endforeach
    </svg>
    <svg class="senja-lamps" viewBox="0 0 126 165">
        <defs>
            <linearGradient id="glass-amber" x2="0" y2="1">
                <stop stop-color="#ff9f15"/><stop offset=".56" stop-color="#fff3ac"/><stop offset="1" stop-color="#ffab17"/>
            </linearGradient>
            <radialGradient id="halo-amber">
                <stop stop-color="#fff3a3" stop-opacity=".89"/><stop offset="1" stop-color="#ffd661" stop-opacity="0"/>
            </radialGradient>
            <g id="kurma-lamp" stroke="#391904" stroke-linejoin="round" fill="#441b05">
                <circle class="lamp-halo" r="47" cy="17" fill="url(#halo-amber)" stroke="none"/>
                <circle cy="-13" r="3" fill="#ffda7c" stroke-width="1.6"/>
                <path d="M-12 1Q-10-6 0-11Q10-6 12 1Z"/>
                <path d="M-13 3L-10 31H10L13 3Z" fill="url(#glass-amber)" stroke-width="2.6"/>
                <path d="M-7 3L-5 31M7 3L5 31M-6 12L0 5L6 12M-6 22L0 29L6 22" fill="none" stroke-width="1.6"/>
                <path d="M-14 32Q0 52 14 32Z"/>
                <path d="M-15 0H15V4H-15ZM-13 30H13V33H-13Z" fill="#ffba37" stroke-width="2"/>
                <path d="M0 41V51" stroke-width="2"/>
                <path d="M0 46L3 51L0 56L-3 51Z" fill="#ffc653"/>
            </g>
        </defs>
        @foreach([[33,58,.72],[82,93,1]] as [$x,$y,$scale])
            <g transform="translate({{ $x }} 0)">
                <g class="senja-chain">
                    <path stroke="#401b08" d="M0-8V{{ $y - 5 }}" stroke-width="2"/>
                    <circle cy="{{ $y - 29 }}" r="2.8" fill="#ffc547" stroke="#4b2006" stroke-width="1.6"/>
                    <use href="#kurma-lamp" transform="translate(0 {{ $y }}) scale({{ $scale }})"/>
                </g>
            </g>
        @endforeach
    </svg>
</div>
