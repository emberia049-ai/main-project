<script setup>
const props = defineProps({ coupon: { type: Object, required: true }, labels: { type: Object, required: true } })
const emit = defineEmits(['notice'])

async function copyCode() {
    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(props.coupon.code)
        } else {
            const field = document.createElement('textarea')
            field.value = props.coupon.code
            field.setAttribute('readonly', '')
            field.style.position = 'fixed'
            field.style.opacity = '0'
            document.body.append(field)
            field.select()
            const copied = document.execCommand('copy')
            field.remove()
            if (!copied) throw new Error('Clipboard copy failed')
        }
        emit('notice', props.labels.copied)
    } catch {
        emit('notice', props.labels.copyFailed)
    }
}
</script>

<template>
    <article class="bh-store-home__coupon">
        <div class="bh-store-home__coupon-mark"><strong>{{ coupon.discount }}</strong><span>{{ labels.discount }}</span></div>
        <div class="bh-store-home__coupon-copy"><h3>{{ coupon.detail }}</h3><p><span>{{ labels.code }}:</span> <code>{{ coupon.code }}</code></p></div>
        <button type="button" class="bh-btn bh-btn--secondary" @click="copyCode">{{ labels.copyCode }}</button>
        <div v-if="coupon.products?.length" class="bh-store-home__coupon-products" :aria-label="labels.featuredProducts">
            <a v-for="product in coupon.products" :key="product.id" :href="product.href" :aria-label="product.name"><img :src="product.imageUrl" :alt="product.name" loading="lazy"></a>
        </div>
    </article>
</template>
