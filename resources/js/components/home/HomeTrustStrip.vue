<script setup>
defineProps({
    content: { type: Object, default: () => ({}) },
})
</script>

<template>
    <section v-if="content.items?.length" class="bh-trust-marketplace" aria-labelledby="bh-trust-title">
        <div class="bh-container">
            <h2 id="bh-trust-title" class="bh-section-title bh-trust-marketplace__title">{{ content.title }}</h2>
            <ul class="bh-trust-marketplace__list">
                <li v-for="item in content.items" :key="item.title" class="bh-trust-marketplace__item">
                    <i v-if="item.icon" :class="item.icon" aria-hidden="true"></i>
                    <div>
                        <strong>{{ item.title }}</strong>
                        <p>{{ item.sub }}</p>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>