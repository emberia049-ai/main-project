<script setup>
defineProps({
    shop: { type: Object, required: true },
    labels: { type: Object, default: () => ({}) },
})
</script>

<template>
    <section class="bh-seller-store__profile" :aria-label="shop.name">
        <a class="bh-seller-store__logo" :href="shop.href"><img :src="shop.logoUrl" :alt="shop.name" fetchpriority="high"></a>
        <div class="bh-seller-store__identity">
            <div class="bh-seller-store__title-row">
                <h1>{{ shop.name }}</h1>
                <span v-if="shop.verified" class="bh-seller-store__verified"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="m7 12 3.2 3.2L17.5 8" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ labels.verified }}</span>
            </div>
            <p v-if="shop.address" class="bh-seller-store__address">{{ shop.address }}</p>
            <div class="bh-seller-store__facts">
                <span v-if="shop.rating !== null"><strong>★ {{ shop.rating.toFixed(1) }}</strong> {{ shop.reviewCount }} {{ labels.reviews }}</span>
                <span v-if="shop.joinedYear">{{ labels.joined }} {{ shop.joinedYear }}</span>
                <span>{{ shop.followers }} {{ labels.followers }}</span>
            </div>
        </div>
        <a class="bh-seller-store__follow" :class="{ 'bh-seller-store__follow--active': shop.followed }" :href="shop.followed ? shop.unfollowUrl : shop.followUrl">{{ shop.followed ? labels.following : labels.follow }}</a>
        <nav v-if="shop.socialLinks?.length" class="bh-seller-store__social" :aria-label="labels.socialMedia">
            <a v-for="social in shop.socialLinks" :key="social.name" :href="social.href" target="_blank" rel="noopener noreferrer">{{ social.name }}</a>
        </nav>
    </section>
</template>
