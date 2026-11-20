<script setup>
defineProps({
    benefits: { type: Array, default: () => [] },
})
</script>

<template>
    <section class="bh-marketplace-ribbon bh-marketplace-ribbon--card" aria-label="Platform benefits">
        <div class="bh-container">
            <ul class="bh-marketplace-benefits-card">
                <li v-for="(item, idx) in benefits" :key="idx" class="bh-marketplace-benefits-card__item">
                    <span class="bh-marketplace-ribbon__icon" aria-hidden="true"><i :class="item.icon"></i></span>
                    <div class="bh-marketplace-ribbon__body">
                        <strong>{{ item.title }}</strong>
                        <span>{{ item.sub }}</span>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>
