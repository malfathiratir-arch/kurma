@props(['id'])
<svg class="senja-window" viewBox="0 0 360 326" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <linearGradient id="{{ $id }}-sky" x2="0" y2="1">
            <stop stop-color="#602019"/>
            <stop offset=".34" stop-color="#da5212"/>
            <stop offset=".65" stop-color="#ffad21"/>
            <stop offset="1" stop-color="#ffe790"/>
        </linearGradient>
        <linearGradient id="{{ $id }}-metal" x2=".6" y2="1">
            <stop stop-color="#ffce60"/><stop offset=".37" stop-color="#fff1ab"/>
            <stop offset=".74" stop-color="#c98129"/><stop offset="1" stop-color="#ffe083"/>
        </linearGradient>
        <path id="{{ $id }}-arch" d="M180 16C155 49 92 50 86 100Q54 104 60 145Q38 158 43 194V262Q180 352 317 262V194Q322 158 300 145Q306 104 274 100C268 50 205 49 180 16Z"/>
        <clipPath id="{{ $id }}-frame"><use href="#{{ $id }}-arch"/></clipPath>
        <path id="{{ $id }}-spark" d="M0-9Q1-1 7 0Q1 1 0 9Q-1 1-7 0Q-1-1 0-9" fill="#ffdb7e"/>
        <g id="{{ $id }}-tower">
            <path d="M-8 0L-5-115L-9-121H9L5-115L8 0Z" fill="#36170f"/>
            <path d="M-5-121V-141H5V-121M-9-141Q-6-150 0-162Q6-150 9-141" fill="#36170f"/>
            <path d="M-9-121H9M-8-141H8M0-162V-170M-6-78H6" stroke="#64311a" stroke-width="2"/>
            <path d="M-2-126V-134Q0-140 2-134V-126Z" fill="#ffda79"/>
            <path d="M-3-115L-5 0" stroke="#a65b23"/>
        </g>
        <g id="{{ $id }}-palm" fill="#241007">
            <path d="M0 2Q22-51 5-105Q28-57 11 7Z"/>
            <path d="M5-101Q-7-125-41-114Q-16-117-4-103Q-31-114-45-79Q-23-100-4-97Q-31-86-26-54Q-20-82 4-96Q-8-78 3-64Q4-84 10-98Q34-94 40-68Q43-88 26-99Q48-99 62-83Q56-113 15-105Q27-120 43-121Q20-127 8-110Q6-131-10-135Q1-123 5-101Z"/>
        </g>
    </defs>
    <g clip-path="url(#{{ $id }}-frame)">
        <path fill="url(#{{ $id }}-sky)" d="M0 0H360V326H0Z"/>
        <g class="senja-sun" fill="#fff8af">
            <circle cx="180" cy="171" r="84" opacity=".14"/>
            <circle cx="180" cy="171" r="72" opacity=".24"/>
            <circle cx="180" cy="171" r="61"/>
            <circle cx="180" cy="171" r="90" fill="none" stroke="#fffdbc" opacity=".55"/>
        </g>
        <g class="senja-cloud" fill="#ffdf86">
            <path d="M36 130H145Q140 125 123 125Q114 117 106 122Q96 113 68 125Z" opacity=".68"/>
            <path d="M194 99H304L270 93Q248 81 230 94Z" opacity=".42"/>
            <path d="M225 155H342L304 148L282 150L267 146Z" opacity=".84"/>
        </g>
        <path d="M0 226L55 176L79 191L108 172L181 217L244 195L279 173L320 197L360 161V326H0" fill="#db7020"/>
        <path d="M0 178L78 224L129 200L196 235L267 204L360 244V326H0" fill="#9b3913"/>
        <g class="senja-city">
            <use href="#{{ $id }}-tower" transform="translate(91 271) scale(.78)"/>
            <use href="#{{ $id }}-tower" transform="translate(269 271) scale(.78)"/>
            <path fill="#52200f" d="M82 238H278V286H82ZM98 238Q96 221 119 209Q142 221 140 238M220 238Q218 221 241 209Q264 221 262 238"/>
            <use href="#{{ $id }}-tower" transform="translate(117 281) scale(1.03)"/>
            <use href="#{{ $id }}-tower" transform="translate(243 281) scale(1.03)"/>
            <path fill="#32160e" d="M132 218C118 181 160 173 180 144C200 173 242 181 228 218Z"/>
            <path d="M180 145Q138 187 148 217M180 145Q222 187 212 217M180 145Q166 179 169 217M180 145Q194 179 191 217" stroke="#7d3c14" fill="none" stroke-width="1.5"/>
            <path d="M180 146V128" stroke="#33150c" stroke-width="2"/>
            <path d="M180 113A8 8 0 1 0 188 123A7 7 0 0 1 180 113" fill="#33150c"/>
            <path d="M128 218H232V280H128Z" fill="#32160e"/>
            <path d="M128 218H232M128 223H232" stroke="#ffb83b" stroke-width="2"/>
            <path d="M165 281V251Q165 240 180 230Q195 240 195 251V281Z" fill="#ffb635"/>
            <g class="senja-lights" fill="#ffcf61">
                @foreach([99, 109, 138, 152, 208, 222, 251, 261] as $x)
                    <path transform="translate({{ $x }} 247)" d="M-3 14V0L0-5L3 0V14Z"/>
                @endforeach
            </g>
        </g>
        <path d="M0 216Q53 216 75 245Q103 244 130 271Q173 287 208 268Q248 240 278 251Q301 211 360 229V340H0Z" fill="#241007"/>
        <use href="#{{ $id }}-palm" transform="translate(51 278) scale(.9)"/>
        <use href="#{{ $id }}-palm" transform="translate(307 293) scale(-1.05 1.05)"/>
        <path d="M40 258Q180 344 320 258" stroke="#b5742b" fill="none"/>
    </g>
    <g fill="none" stroke="url(#{{ $id }}-metal)">
        <use href="#{{ $id }}-arch" stroke-width="3"/>
        <use class="senja-outline" href="#{{ $id }}-arch" transform="translate(180 166) scale(1.06) translate(-180 -166)" stroke-width="1.2"/>
    </g>
    @foreach([[180,7,0.8],[81,58,1.1],[57,92,.55],[287,65,.7],[309,98,1.2],[19,192,.65],[338,168,.55],[180,308,1.2],[155,70,.6],[222,82,.45],[199,52,.41],[127,93,.4]] as [$x,$y,$scale])
        <g transform="translate({{ $x }} {{ $y }}) scale({{ $scale }})">
            <use class="senja-star" style="--phase: {{ $loop->index * 65 }}ms" href="#{{ $id }}-spark"/>
        </g>
    @endforeach
</svg>
