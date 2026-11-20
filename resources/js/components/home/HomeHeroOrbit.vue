<template>
    <svg
        class="bh-hero-orbit"
        viewBox="0 0 640 480"
        role="img"
        aria-label="Connected commerce platform linking brands, sellers, stores, and buyers"
        xmlns="http://www.w3.org/2000/svg"
    >
        <defs>
            <linearGradient id="bh-orbit-base" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#f6f2fb" />
                <stop offset="100%" stop-color="#ffffff" />
            </linearGradient>
            <linearGradient id="bh-orbit-glow" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#742b70" stop-opacity="0.35" />
                <stop offset="50%" stop-color="#b00860" stop-opacity="0.25" />
                <stop offset="100%" stop-color="#00c6e8" stop-opacity="0.4" />
            </linearGradient>
            <filter id="bh-orbit-shadow" x="-20%" y="-20%" width="140%" height="140%">
                <feDropShadow dx="0" dy="12" stdDeviation="16" flood-color="#091b33" flood-opacity="0.15" />
            </filter>
        </defs>
        <ellipse cx="320" cy="400" rx="220" ry="36" fill="url(#bh-orbit-glow)" opacity="0.9" />
        <g filter="url(#bh-orbit-shadow)">
            <rect x="200" y="268" width="240" height="24" rx="12" fill="#091b33" opacity="0.12" />
            <path d="M220 268 L320 120 L420 268 Z" fill="url(#bh-orbit-base)" stroke="#e5e8f2" stroke-width="2" />
            <rect x="248" y="200" width="144" height="88" rx="10" fill="#091b33" />
            <rect x="256" y="208" width="128" height="64" rx="6" fill="#1a3a5c" />
            <rect x="292" y="244" width="56" height="6" rx="3" fill="#00c6e8" opacity="0.9" />
        </g>
        <g fill="#fff" stroke="#742b70" stroke-width="2">
            <circle cx="120" cy="180" r="36" />
            <circle cx="520" cy="160" r="36" />
            <circle cx="100" cy="320" r="32" />
            <circle cx="540" cy="300" r="32" />
        </g>
        <text x="120" y="185" text-anchor="middle" font-size="11" font-weight="700" fill="#742b70" font-family="Inter,sans-serif">Brand</text>
        <text x="520" y="165" text-anchor="middle" font-size="11" font-weight="700" fill="#742b70" font-family="Inter,sans-serif">Seller</text>
        <text x="100" y="325" text-anchor="middle" font-size="10" font-weight="700" fill="#742b70" font-family="Inter,sans-serif">Store</text>
        <text x="540" y="305" text-anchor="middle" font-size="10" font-weight="700" fill="#742b70" font-family="Inter,sans-serif">Buyer</text>
        <path d="M156 200 Q240 140 280 200" fill="none" stroke="#b00860" stroke-width="2" stroke-dasharray="6 4" opacity="0.7" />
        <path d="M360 200 Q440 120 484 170" fill="none" stroke="#b00860" stroke-width="2" stroke-dasharray="6 4" opacity="0.7" />
        <path d="M130 290 Q220 250 248 240" fill="none" stroke="#00c6e8" stroke-width="2" opacity="0.65" />
        <path d="M392 240 Q480 270 508 290" fill="none" stroke="#00c6e8" stroke-width="2" opacity="0.65" />
        <circle cx="320" cy="88" r="28" fill="#b00860" opacity="0.15" />
        <circle cx="320" cy="88" r="14" fill="#b00860" />
        <text x="320" y="92" text-anchor="middle" font-size="9" font-weight="800" fill="#fff" font-family="Inter,sans-serif">B</text>
    </svg>
</template>
