<template>
    <svg
        class="bh-skin-visual"
        viewBox="0 0 400 320"
        role="img"
        aria-hidden="true"
        xmlns="http://www.w3.org/2000/svg"
    >
        <defs>
            <linearGradient id="bh-skin-chip" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#00c6e8" />
                <stop offset="45%" stop-color="#742b70" />
                <stop offset="100%" stop-color="#b00860" />
            </linearGradient>
            <filter id="bh-skin-glow">
                <feGaussianBlur stdDeviation="8" result="blur" />
                <feMerge>
                    <feMergeNode in="blur" />
                    <feMergeNode in="SourceGraphic" />
                </feMerge>
            </filter>
        </defs>
        <rect width="400" height="320" rx="16" fill="#0c1930" opacity="0.35" />
        <g stroke="#334155" stroke-width="1" opacity="0.5">
            <path d="M40 80 H360 M40 160 H360 M40 240 H360" />
            <path d="M100 40 V280 M200 40 V280 M300 40 V280" />
        </g>
        <rect x="130" y="100" width="140" height="120" rx="12" fill="url(#bh-skin-chip)" filter="url(#bh-skin-glow)" />
        <text x="200" y="158" text-anchor="middle" font-size="28" font-weight="800" fill="#fff" font-family="Inter,sans-serif">SKIN</text>
        <text x="200" y="188" text-anchor="middle" font-size="11" fill="#f6f2fb" font-family="Inter,sans-serif" opacity="0.9">Product identity</text>
    </svg>
</template>
