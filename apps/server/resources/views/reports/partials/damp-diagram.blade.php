@php
    $viewKey = strtolower($viewKey ?? 'nearside');
    $isCaravan = !empty($isCaravan);
    $readings = $readings ?? collect();
    $icons = $icons ?? collect();
    $width = 520;
    $height = 220;
    $stroke = "#0f172a";
    $fill = "#ffffff";
    $asImage = $asImage ?? true;

    ob_start();
@endphp
<svg viewBox="0 0 {{ $width }} {{ $height }}" width="{{ $width }}" height="{{ $height }}"
    xmlns="http://www.w3.org/2000/svg">
    {{-- Blueprint Background Canvas --}}
    <rect width="{{ $width }}" height="{{ $height }}" rx="6" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.5" />

    {{-- View Title Label --}}
    <text x="16" y="24" font-size="11" font-weight="bold" fill="#64748b" font-family="sans-serif" text-anchor="start"
        letter-spacing="0.5">
        {{ strtoupper($viewTitle ?? $viewKey) }}
    </text>

    {{-- Vehicle Outlines --}}
    @if($viewKey === 'nearside')
        @if($isCaravan)
            <g>
                <text x="36" y="44" font-size="11" font-weight="bold" fill="#94a3b8" font-family="sans-serif">NEARSIDE</text>
                <rect x="70" y="55" width="380" height="135" rx="18" fill="{{ $fill }}" stroke="{{ $stroke }}"
                    stroke-width="2.4" />
                <line x1="24" y1="172" x2="70" y2="172" stroke="{{ $stroke }}" stroke-width="2.8" />
                <circle cx="260" cy="190" r="22" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.4" />
            </g>
        @else
            <g>
                <text x="36" y="44" font-size="11" font-weight="bold" fill="#94a3b8" font-family="sans-serif">NEARSIDE</text>
                {{-- Cab Section on Left --}}
                <path d="M140 70 H108 L72 118 L44 135 V178 H140 Z" fill="{{ $fill }}" stroke="{{ $stroke }}"
                    stroke-width="2.4" />
                {{-- Habitation Body on Right --}}
                <rect x="140" y="78" width="310" height="100" rx="10" fill="{{ $fill }}" stroke="{{ $stroke }}"
                    stroke-width="2.4" />
                {{-- Cab Wheel --}}
                <circle cx="92" cy="186" r="22" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.4" />
                {{-- Rear Wheel --}}
                <circle cx="395" cy="186" r="22" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.4" />
            </g>
        @endif

    @elseif($viewKey === 'offside')
        @if($isCaravan)
            <g>
                <text x="36" y="44" font-size="11" font-weight="bold" fill="#94a3b8" font-family="sans-serif">OFFSIDE</text>
                <rect x="70" y="55" width="380" height="135" rx="18" fill="{{ $fill }}" stroke="{{ $stroke }}"
                    stroke-width="2.4" />
                <line x1="450" y1="172" x2="496" y2="172" stroke="{{ $stroke }}" stroke-width="2.8" />
                <circle cx="260" cy="190" r="22" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.4" />
            </g>
        @else
            <g>
                <text x="36" y="44" font-size="11" font-weight="bold" fill="#94a3b8" font-family="sans-serif">OFFSIDE</text>
                {{-- Habitation Body on Left --}}
                <rect x="70" y="78" width="310" height="100" rx="10" fill="{{ $fill }}" stroke="{{ $stroke }}"
                    stroke-width="2.4" />
                {{-- Cab Section on Right --}}
                <path d="M380 70 H412 L448 118 L476 135 V178 H380 Z" fill="{{ $fill }}" stroke="{{ $stroke }}"
                    stroke-width="2.4" />
                {{-- Rear Wheel --}}
                <circle cx="125" cy="186" r="22" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.4" />
                {{-- Cab Wheel --}}
                <circle cx="428" cy="186" r="22" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.4" />
            </g>
        @endif

    @elseif($viewKey === 'front')
        <g>
            <rect x="160" y="45" width="200" height="155" rx="18" fill="{{ $fill }}" stroke="{{ $stroke }}"
                stroke-width="2.4" />
            <rect x="180" y="65" width="160" height="60" rx="8" fill="none" stroke="{{ $stroke }}" stroke-width="2" />
            <rect x="172" y="200" width="28" height="18" rx="2" fill="{{ $stroke }}" />
            <rect x="320" y="200" width="28" height="18" rx="2" fill="{{ $stroke }}" />
            <circle cx="188" cy="155" r="10" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2" />
            <circle cx="332" cy="155" r="10" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2" />
            <text x="110" y="125" font-size="12" font-weight="bold" fill="#94a3b8" text-anchor="middle"
                font-family="sans-serif">O/S</text>
            <text x="410" y="125" font-size="12" font-weight="bold" fill="#94a3b8" text-anchor="middle"
                font-family="sans-serif">N/S</text>
        </g>

    @elseif($viewKey === 'rear')
        <g>
            <rect x="160" y="45" width="200" height="155" rx="18" fill="{{ $fill }}" stroke="{{ $stroke }}"
                stroke-width="2.4" />
            <line x1="160" y1="78" x2="360" y2="78" stroke="{{ $stroke }}" stroke-width="2.4" />
            <rect x="172" y="200" width="28" height="18" rx="2" fill="{{ $stroke }}" />
            <rect x="320" y="200" width="28" height="18" rx="2" fill="{{ $stroke }}" />
            <circle cx="188" cy="155" r="10" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2" />
            <circle cx="332" cy="155" r="10" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2" />
            <text x="110" y="125" font-size="12" font-weight="bold" fill="#94a3b8" text-anchor="middle"
                font-family="sans-serif">N/S</text>
            <text x="410" y="125" font-size="12" font-weight="bold" fill="#94a3b8" text-anchor="middle"
                font-family="sans-serif">O/S</text>
        </g>

    @elseif($viewKey === 'ceiling')
        <g>
            <rect x="70" y="50" width="380" height="150" rx="18" fill="{{ $fill }}" stroke="{{ $stroke }}"
                stroke-width="2.4" />
            @if($isCaravan)
                <rect x="42" y="105" width="28" height="40" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.4" />
                <text x="24" y="165" font-size="11" font-weight="bold" fill="#94a3b8" font-family="sans-serif">Hitch</text>
            @endif
        </g>

    @elseif($viewKey === 'floor')
        <g>
            <rect x="70" y="50" width="380" height="150" rx="18" fill="{{ $fill }}" stroke="{{ $stroke }}"
                stroke-width="2.4" />
            {{-- Chassis rail lines --}}
            <line x1="70" y1="95" x2="450" y2="95" stroke="#94a3b8" stroke-width="2" stroke-dasharray="6,4" />
            <line x1="70" y1="155" x2="450" y2="155" stroke="#94a3b8" stroke-width="2" stroke-dasharray="6,4" />
            @if($isCaravan)
                <rect x="42" y="105" width="28" height="40" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2.4" />
                <text x="24" y="165" font-size="11" font-weight="bold" fill="#94a3b8" font-family="sans-serif">Hitch</text>
            @endif
        </g>
    @endif

    {{-- Render Placed Icons --}}
    @foreach($icons as $icon)
        @php
            $ix = ($icon->x ?? 0.5) * $width;
            $iy = ($icon->y ?? 0.5) * $height;
            $type = $icon->type ?? 'marker';
        @endphp
        <g transform="translate({{ $ix }}, {{ $iy }})">
            <rect x="-10" y="-10" width="20" height="20" rx="4" fill="#0f172a" stroke="#ffffff" stroke-width="1.5" />
            <text x="0" y="3.5" font-size="9" font-weight="bold" fill="#ffffff" font-family="sans-serif"
                text-anchor="middle">
                {{ strtoupper(substr($type, 0, 1)) }}
            </text>
        </g>
    @endforeach

    {{-- Render Placed Probe Moisture Readings --}}
    @foreach($readings as $r)
        @php
            $rx = ($r->x ?? ($r->x_percent ? $r->x_percent / 100 : 0.5)) * $width;
            $ry = ($r->y ?? ($r->y_percent ? $r->y_percent / 100 : 0.5)) * $height;
            $val = (int) ($r->value ?? 0);

            // AWS Standard Colors
            $pinColor = "#16a34a"; // Green <= 15%
            if ($val > 30) {
                $pinColor = "#dc2626"; // Red > 30%
            } elseif ($val > 20) {
                $pinColor = "#ea580c"; // Orange 21-30%
            } elseif ($val > 15) {
                $pinColor = "#ca8a04"; // Yellow 16-20%
            }
        @endphp
        <g transform="translate({{ $rx }}, {{ $ry }})">
            {{-- Outer Pin Badge --}}
            <rect x="-14" y="-10" width="28" height="20" rx="10" fill="{{ $pinColor }}" stroke="#ffffff" stroke-width="2" />
            <text x="0" y="3.5" font-size="9" font-weight="bold" fill="#ffffff" font-family="sans-serif"
                text-anchor="middle">
                {{ $val }}%
            </text>
        </g>
    @endforeach
</svg>
@php
    $svgContent = ob_get_clean();
@endphp

@if($asImage)
    @php
        $pngDataUri = \App\Services\DampDiagramPngRenderer::renderDataUri(
            $viewKey,
            $viewTitle ?? $viewKey,
            $isCaravan,
            $readings,
            $icons
        );
    @endphp
    <img src="{{ $pngDataUri ?: 'data:image/svg+xml;base64,' . base64_encode(trim($svgContent)) }}"
        style="width: 100%; max-width: 100%; height: auto; display: block; border-radius: 6px;"
        alt="{{ strtoupper($viewTitle ?? $viewKey) }}" />
@else
    {!! $svgContent !!}
@endif