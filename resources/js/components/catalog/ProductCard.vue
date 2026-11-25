<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
    product: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
    user: { type: Object, default: null },
    csrfToken: { type: String, default: '' },
    listMode: { type: Boolean, default: false },
})

const emit = defineEmits(['notice', 'quick-view'])
const pending = ref('')

const formattedPrice = computed(() => {
    const p = props.product.price || ''
    return p.replace(/^(PKR|Rs\.?)\s*/i, 'PKR ')
})

const formattedBasePrice = computed(() => {
    const p = props.product.basePrice || ''
    return p ? p.replace(/^(PKR|Rs\.?)\s*/i, 'PKR ') : ''
})

const technicalBadges = computed(() => {
    const badges = []
    const nameLower = (props.product.name || '').toLowerCase()
    
    // Detect Phase
    if (nameLower.includes('three phase') || nameLower.includes('3 phase') || nameLower.includes('3-phase') || nameLower.includes('3ph') || nameLower.includes('three-phase')) {
        badges.push('3-Phase')
    } else if (nameLower.includes('single phase') || nameLower.includes('1 phase') || nameLower.includes('single-phase') || nameLower.includes('1ph')) {
        badges.push('1-Phase')
    }
    
    // Detect Ingress Protection
    if (nameLower.includes('ip66')) {
        badges.push('IP66')
    } else if (nameLower.includes('ip65')) {
        badges.push('IP65')
    } else if (nameLower.includes('ip20')) {
        badges.push('IP20')
    }

    // Detect Topology / System Type
    if (nameLower.includes('hybrid')) {
        badges.push('Hybrid')
    } else if (nameLower.includes('on-grid') || nameLower.includes('on grid') || nameLower.includes('grid-tied')) {
        badges.push('On-Grid')
    } else if (nameLower.includes('off-grid') || nameLower.includes('off grid')) {
        badges.push('Off-Grid')
    }

    // Detect Chemistry / Battery / Panel Cell
    if (nameLower.includes('lithium') || nameLower.includes('lifepo4') || nameLower.includes('luna2000')) {
        badges.push('LiFePO4')
    } else if (nameLower.includes('bifacial') || nameLower.includes('n-type') || nameLower.includes('topcon')) {
        badges.push('Bifacial')
    }

    // Voltage / Battery Voltage
    if (nameLower.includes('high voltage') || nameLower.includes('high-voltage') || nameLower.includes('hv-battery')) {
        badges.push('High-Voltage')
    } else if (nameLower.includes('48v') || nameLower.includes('lv battery')) {
        badges.push('48V Low-Voltage')
    }

    return badges.slice(0, 2)
})

const offerType = computed(() => {
    if (props.product.offerType) return props.product.offerType
    if (props.product.isAuction) return 'auction'
    if (props.product.isWholesale) return 'b2b_inquiry'
    return 'b2c'
})

const primaryCtaLabel = computed(() => {
    if (offerType.value === 'auction') return props.labels.viewAuction
    if (offerType.value === 'b2b_inquiry') return props.labels.enquiryReady || 'Send inquiry'
    return props.labels.chooseOptions
})

async function postAction(action) {
    if (pending.value) return
    pending.value = action
    const body = new URLSearchParams({ _token: props.csrfToken, id: String(props.product.id) })

    try {
        const response = await fetch(action === 'wishlist' ? props.routes.wishlistStore : props.routes.compareAdd, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'text/html',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body,
        })
        if (response.redirected) {
            window.location.assign(response.url)
            return
        }
        const result = await response.text()

        if (!response.ok || result.trim() === '0') {
            emit('notice', { type: 'error', message: props.labels.actionFailed })
            return
        }

        emit('notice', {
            type: 'success',
            message: action === 'wishlist' ? props.labels.wishlistAdded : props.labels.compareAdded,
        })
    } catch {
        emit('notice', { type: 'error', message: props.labels.actionFailed })
    } finally {
        pending.value = ''
    }
}

function addToWishlist() {
    if (!props.user) {
        emit('notice', { type: 'error', message: props.labels.loginForWishlist })
        return
    }
    if (props.user.user_type !== 'customer') {
        emit('notice', { type: 'error', message: props.labels.customerForWishlist })
        return
    }
    postAction('wishlist')
}
</script>

<template>
    <article class="bh-product-card" :class="{ 'bh-product-card--list': listMode }">
        <!-- Media / Image Box -->
        <a class="bh-product-card__media" :href="product.href" :aria-label="`${labels.viewProduct}: ${product.name}`">
            <img :src="product.imageUrl" :alt="product.name" loading="lazy" decoding="async">
            <span v-if="product.discountPercent > 0 && !product.isAuction" class="bh-product-card__discount">-{{ product.discountPercent }}%</span>
            <span v-if="product.isWholesale" class="bh-product-card__wholesale">{{ labels.wholesale }}</span>
        </a>

        <!-- Card Body -->
        <div class="bh-product-card__body">
            <!-- Technical Hardware Spec Badges -->
            <div class="bh-product-card__specs">
                <span v-for="(spec, i) in technicalBadges" :key="i" class="bh-spec-badge">
                    {{ spec }}
                </span>
            </div>

            <!-- Title -->
            <h2 class="bh-product-card__title">
                <a :href="product.href" :title="product.name">{{ product.name }}</a>
            </h2>

            <!-- Price -->
            <div class="bh-product-card__price">
                <del v-if="formattedBasePrice && formattedBasePrice !== formattedPrice">{{ formattedBasePrice }}</del>
                <strong>{{ formattedPrice }}</strong>
                <span v-if="product.isAuction" class="bh-auction-label">{{ labels.startingBid }}</span>
            </div>

            <!-- Unified Compact Action Row (34px height discipline) -->
            <div class="bh-product-card__footer">
                <button
                    v-if="offerType === 'b2c' && product.canCart && !product.isAuction"
                    type="button"
                    class="bh-product-card__cart"
                    @click.stop="emit('quick-view', product.id)"
                >
                    {{ labels.addToCart || 'Add to cart' }}
                </button>
                <a v-else class="bh-product-card__primary" :href="product.href">
                    <span>{{ primaryCtaLabel }}</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
                <div class="bh-product-card__micro-actions">
                    <button
                        v-if="!product.isAuction"
                        type="button"
                        class="bh-micro-btn"
                        :disabled="pending !== ''"
                        :aria-busy="pending === 'wishlist'"
                        :title="labels.wishlist || 'Add to Wishlist'"
                        @click.stop="addToWishlist"
                    >
                        <span v-if="pending === 'wishlist'" class="bh-action-spinner" aria-hidden="true"></span>
                        <i v-else class="fa-regular fa-heart" aria-hidden="true"></i>
                    </button>
                    <button
                        v-if="!product.isAuction"
                        type="button"
                        class="bh-micro-btn"
                        :disabled="pending !== ''"
                        :aria-busy="pending === 'compare'"
                        :title="labels.compare || 'Compare'"
                        @click.stop="postAction('compare')"
                    >
                        <span v-if="pending === 'compare'" class="bh-action-spinner" aria-hidden="true"></span>
                        <i v-else class="fa-solid fa-code-compare" aria-hidden="true"></i>
                    </button>
                    <button
                        v-if="!product.isAuction && product.canCart"
                        type="button"
                        class="bh-micro-btn"
                        :title="labels.quickView || 'Quick View'"
                        @click.stop="emit('quick-view', product.id)"
                    >
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </article>
</template>

<style scoped>
.bh-product-card {
    display: flex;
    flex-direction: column;
    background: #FFFFFF;
    border: 1px solid var(--bh-border, #E2E8F0);
    border-radius: 10px;
    overflow: hidden;
    height: 100%;
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s ease, border-color 0.2s ease;
    box-shadow: 0 1px 3px rgba(8, 27, 51, 0.04);
    position: relative;
}

.bh-product-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 24px -6px rgba(8, 27, 51, 0.10), 0 4px 8px -4px rgba(8, 27, 51, 0.06);
    border-color: rgba(169, 21, 96, 0.35);
}

.bh-product-card__cart {
    display: inline-flex;
    flex: 1 1 auto;
    min-height: 34px;
    align-items: center;
    justify-content: center;
    padding: 0 12px;
    border: 0;
    border-radius: 8px;
    background: var(--bh-gradient-action, linear-gradient(180deg, #c2186b, #a91560));
    color: #fff;
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.bh-product-card__cart:hover {
    filter: brightness(1.05);
}

.bh-product-card__media {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #F8FAFC;
    padding: 16px;
    aspect-ratio: 1.1 / 1;
    overflow: hidden;
    border-bottom: 1px solid #F1F5F9;
}

.bh-product-card__media img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}

.bh-product-card:hover .bh-product-card__media img {
    transform: scale(1.04);
}

.bh-product-card__discount {
    position: absolute;
    top: 8px;
    left: 8px;
    background: var(--bh-brand, #a91560);
    color: #FFFFFF;
    font-size: 11px;
    font-weight: 750;
    padding: 2px 7px;
    border-radius: 4px;
    letter-spacing: 0.02em;
}

.bh-product-card__wholesale {
    position: absolute;
    top: 8px;
    right: 8px;
    background: #081B33;
    color: #38BDF8;
    font-size: 10.5px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 4px;
    border: 1px solid rgba(56, 189, 248, 0.25);
}

.bh-product-card__body {
    display: flex;
    flex-direction: column;
    flex: 1;
    padding: 14px;
    gap: 8px;
}

.bh-product-card__specs {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    min-height: 20px;
}

.bh-spec-badge {
    display: inline-flex;
    align-items: center;
    font-size: 10.5px;
    font-weight: 650;
    color: #475569;
    background: #F1F5F9;
    padding: 2px 6px;
    border-radius: 4px;
    border: 1px solid #E2E8F0;
    letter-spacing: 0.01em;
}

.bh-product-card__title {
    margin: 0;
    font-size: 13.5px;
    font-weight: 650;
    line-height: 1.4;
    min-height: 38px;
}

.bh-product-card__title a {
    color: #0F172A;
    text-decoration: none;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    transition: color 0.15s ease;
}

.bh-product-card__title a:hover {
    color: var(--bh-brand, #a91560);
}

.bh-product-card__price {
    display: flex;
    align-items: baseline;
    gap: 8px;
    margin-top: auto;
    padding-top: 4px;
}

.bh-product-card__price strong {
    color: #0F172A;
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -0.01em;
}

.bh-product-card__price del {
    color: #94A3B8;
    font-size: 12.5px;
    text-decoration: line-through;
}

.bh-auction-label {
    font-size: 11px;
    color: #64748B;
    font-weight: 600;
}

/* Unified Compact Action Row (34px height discipline) */
.bh-product-card__footer {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px solid #F1F5F9;
}

.bh-product-card__primary {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 34px;
    padding: 0 12px;
    background: var(--bh-gradient-action, linear-gradient(135deg, #b81768 0%, #9e1357 52%, #820d44 100%));
    color: #FFFFFF !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
    border-radius: 6px;
    border: 1px solid rgba(130, 13, 68, 0.35);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08), 0 2px 4px rgba(130, 13, 68, 0.16);
    transition: all 0.15s ease;
    white-space: nowrap;
}

.bh-product-card__primary:hover {
    background: var(--bh-gradient-action-hover, linear-gradient(135deg, #c41a70 0%, #a8145d 52%, #8d0e4a 100%));
    box-shadow: 0 2px 6px rgba(130, 13, 68, 0.25);
    transform: translateY(-1px);
}

.bh-product-card__primary i {
    font-size: 11px;
    transition: transform 0.15s ease;
}

.bh-product-card__primary:hover i {
    transform: translateX(2px);
}

.bh-product-card__micro-actions {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.bh-micro-btn {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    color: #475569;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.15s ease;
    padding: 0;
}

.bh-micro-btn:hover {
    background: #F8FAFC;
    color: var(--bh-brand, #a91560);
    border-color: rgba(169, 21, 96, 0.35);
    transform: translateY(-1px);
}

.bh-micro-btn:active {
    transform: translateY(0);
}

.bh-micro-btn:disabled {
    opacity: 0.55;
    cursor: wait;
}

.bh-action-spinner {
    display: inline-block;
    width: 13px;
    height: 13px;
    border: 2px solid currentColor;
    border-right-color: transparent;
    border-radius: 50%;
    animation: bh-spin 0.7s linear infinite;
}

@keyframes bh-spin {
    to { transform: rotate(360deg); }
}
</style>

