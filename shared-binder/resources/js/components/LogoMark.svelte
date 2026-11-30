<script lang="ts">
    // Las dos cartas que pasan de mano en mano, del diseño «Logo préstamo de cartas».
    // tone="dark" es la versión para fondos navy: la carta de atrás pasa a blanco.
    let {
        tone = 'light',
        class: className = '',
    }: { tone?: 'light' | 'dark'; class?: string } = $props();

    const back = $derived(tone === 'dark' ? '#FFFFFF' : '#1D2340');
    const backBorder = $derived(tone === 'dark' ? '#1D2340' : '#FFFFFF');
</script>

<svg viewBox="0 0 120 120" class={className} aria-hidden="true">
    <path
        d="M30 20 Q60 2 92 18"
        fill="none"
        stroke="#F2B33D"
        stroke-width="6"
        stroke-linecap="round"
    />
    <polyline
        points="82,9 92,18 80,23"
        fill="none"
        stroke="#F2B33D"
        stroke-width="6"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
    <g transform="rotate(-12 46 66)">
        <rect x="20" y="30" width="52" height="74" rx="8" fill={back} />
        <rect
            x="27"
            y="37"
            width="38"
            height="60"
            rx="4"
            fill="none"
            stroke={backBorder}
            stroke-width="2"
            opacity="0.5"
        />
    </g>
    <g transform="rotate(10 74 70)">
        <rect x="48" y="33" width="52" height="74" rx="8" fill="#E8502F" />
        <path d="M74 52 L82 70 L74 88 L66 70 Z" fill="#FFFFFF" />
    </g>
</svg>
