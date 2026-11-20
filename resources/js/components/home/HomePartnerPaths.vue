<script setup>
import { trackPartnerCta } from '../../lib/homeAnalytics'

defineProps({
    roles: { type: Array, default: () => [] },
})

function onPartner(role, href) {
    trackPartnerCta(role.id, href)
}
</script>

<template>
    <section class="bh-grow-partner" aria-labelledby="bh-grow-partner-title">
        <div class="bh-container">
            <div class="bh-grow-partner__head">
                <div>
                    <span class="bh-kicker bh-kicker--grow">
                        <i class="fa-solid fa-seedling" aria-hidden="true"></i>
                        <span>Partner programs</span>
                    </span>
                    <h2 id="bh-grow-partner-title" class="bh-section-title">Grow Your Business with Bighouz</h2>
                    <p class="bh-section-lead">
                        Explore brand, seller, or store partnership paths on one structured catalog.
                    </p>
                </div>
            </div>
            <ul class="bh-grow-partner__grid">
                <li v-for="card in roles" :key="card.id" class="bh-grow-card">
                    <div class="bh-grow-card__icon" aria-hidden="true"><i :class="card.icon"></i></div>
                    <h3 class="bh-grow-card__title">{{ card.title }}</h3>
                    <p class="bh-grow-card__lead">{{ card.lead }}</p>
                    <a
                        :href="card.href"
                        class="bh-grow-card__cta"
                        :aria-label="`Explore ${card.title.replace('For ', '')} partnership`"
                        @click="onPartner(card, card.href)"
                    >
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </li>
            </ul>
        </div>
    </section>
</template>
