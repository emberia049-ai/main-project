<script setup>
const props = defineProps({
    id: { type: String, required: true },
    title: { type: String, default: 'Product attributes' },
    canonical: { type: Array, default: () => [] },
    variable: { type: Array, default: () => [] },
    canonicalModeLabel: { type: String, default: 'Governance state unavailable' },
    variableModeLabel: { type: String, default: 'Permission state unavailable' },
    emptyLabel: { type: String, default: 'Attribute details are not available.' },
})

const hasAttributes = () => props.canonical.length > 0 || props.variable.length > 0
</script>

<template>
    <section class="bh-governance" :aria-labelledby="`${id}-title`">
        <header class="bh-governance__header">
            <div>
                <p class="bh-governance__eyebrow">ATTRIBUTE GOVERNANCE</p>
                <h2 :id="`${id}-title`">{{ title }}</h2>
                <p class="bh-governance__description">See the recorded value, its source and the supplied change permission.</p>
            </div>
            <span class="bh-governance__read-only">Record view</span>
        </header>

        <div v-if="hasAttributes()" class="bh-governance__groups">
            <section class="bh-governance__group" :aria-labelledby="`${id}-canonical`">
                <div class="bh-governance__group-head">
                    <div><span class="bh-governance__marker" aria-hidden="true">C</span><div><h3 :id="`${id}-canonical`">Canonical attributes</h3><p>Inherited product facts</p></div></div>
                    <span class="bh-governance__mode">{{ canonicalModeLabel }}</span>
                </div>
                <dl v-if="canonical.length" class="bh-governance__list">
                    <div v-for="(item, index) in canonical" :key="item.id || item.key || index" class="bh-governance__item">
                        <dt>{{ item.label || 'Unnamed attribute' }}</dt>
                        <dd>{{ item.valueLabel ?? item.value ?? 'Not supplied' }}<span v-if="item.unit"> {{ item.unit }}</span></dd>
                        <p class="bh-governance__provenance">{{ item.sourceLabel || 'Source not supplied' }}<span v-if="item.revisionLabel"> · {{ item.revisionLabel }}</span></p>
                    </div>
                </dl>
                <p v-else class="bh-governance__empty">{{ emptyLabel }}</p>
            </section>

            <section class="bh-governance__group" :aria-labelledby="`${id}-variable`">
                <div class="bh-governance__group-head">
                    <div><span class="bh-governance__marker bh-governance__marker--variable" aria-hidden="true">V</span><div><h3 :id="`${id}-variable`">Variable attributes</h3><p>Partner-level values</p></div></div>
                    <span class="bh-governance__mode">{{ variableModeLabel }}</span>
                </div>
                <dl v-if="variable.length" class="bh-governance__list">
                    <div v-for="(item, index) in variable" :key="item.id || item.key || index" class="bh-governance__item">
                        <dt>{{ item.label || 'Unnamed attribute' }}</dt>
                        <dd>{{ item.valueLabel ?? item.value ?? 'Not supplied' }}<span v-if="item.unit"> {{ item.unit }}</span></dd>
                        <p class="bh-governance__provenance">{{ item.permissionLabel || 'Permission not supplied' }}<span v-if="item.ruleLabel"> · {{ item.ruleLabel }}</span></p>
                    </div>
                </dl>
                <p v-else class="bh-governance__empty">{{ emptyLabel }}</p>
            </section>
        </div>

        <p v-else class="bh-governance__empty bh-governance__empty--all" role="status">{{ emptyLabel }}</p>
    </section>
</template>
