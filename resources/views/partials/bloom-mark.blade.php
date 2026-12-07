<svg class="{{ $class ?? '' }}" viewBox="0 0 32 32" aria-hidden="true">
    <g fill="currentColor">
        @foreach ([0, 72, 144, 216, 288] as $angle)
            <ellipse cx="16" cy="8.5" rx="4.6" ry="7" transform="rotate({{ $angle }} 16 16)"/>
        @endforeach
    </g>
    <circle cx="16" cy="16" r="3.2" fill="var(--mark-eye, #fff5f3)"/>
</svg>
