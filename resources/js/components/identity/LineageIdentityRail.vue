<script setup>
import { computed } from 'vue'

const props = defineProps({
    id: { type: String, required: true },
    title: { type: String, default: 'Identity lineage' },
    description: { type: String, default: 'The selected identity path and its recorded relationships.' },
    nodes: { type: Array, default: () => [] },
    state: { type: String, default: 'unavailable' },
    stateLabel: { type: String, default: '' },
})

const hasNodes = computed(() => props.nodes.length > 0)
const displayState = computed(() => props.stateLabel || ({
    unavailable: 'Lineage data unavailable',
    not_linked: 'No linked lineage recorded',
    partial: 'Lineage path is partial',
}[props.state] || 'Lineage state not supplied'))
</script>

<template>
    <section class="bh-lineage" :aria-labelledby="`${id}-title`">
        <header class="bh-lineage__header">
            <div>
                <p class="bh-lineage__eyebrow">PRODUCT IDENTITY</p>
                <h2 :id="`${id}-title`">{{ title }}</h2>
                <p class="bh-lineage__description">{{ description }}</p>
            </div>
            <span class="bh-lineage__state" :data-state="state">{{ displayState }}</span>
        </header>

        <ol v-if="hasNodes" class="bh-lineage__path" aria-label="Selected identity lineage path">
            <li v-for="(node, index) in nodes" :key="node.id || node.token || index" class="bh-lineage__step">
                <span v-if="index > 0" class="bh-lineage__edge" aria-hidden="true">
                    <span>{{ node.relationshipLabel || 'Propagated from' }}</span>
                    <svg viewBox="0 0 20 20" fill="none"><path d="M10 3.5v12m-4.5-4.5L10 15.5l4.5-4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </span>
                <article class="bh-lineage__node" :class="{ 'bh-lineage__node--current': node.isCurrent }">
                    <div class="bh-lineage__node-top">
                    <span class="bh-lineage__kind">{{ node.kindLabel || 'Identity node' }}</span>
                        <span v-if="node.stateLabel" class="bh-lineage__node-state">{{ node.stateLabel }}</span>
                    </div>
                    <h3>{{ node.entityLabel || 'Entity not supplied' }}</h3>
                    <dl class="bh-lineage__facts">
                        <div>
                            <dt>Identity token</dt>
                            <dd><code>{{ node.token || 'Not supplied' }}</code></dd>
                        </div>
                        <div v-if="node.depth !== undefined && node.depth !== null">
                            <dt>Propagation depth</dt>
                            <dd>{{ node.depth }}</dd>
                        </div>
                        <div v-if="node.recordedAt">
                            <dt>Recorded</dt>
                            <dd><time :datetime="node.recordedAt">{{ node.recordedAtLabel || node.recordedAt }}</time></dd>
                        </div>
                    </dl>
                    <a v-if="node.href" class="bh-lineage__link" :href="node.href">
                        {{ node.linkLabel || 'Open identity record' }}
                        <span aria-hidden="true">↗</span>
                    </a>
                </article>
            </li>
        </ol>

        <div v-else class="bh-lineage__empty" role="status">
            <span class="bh-lineage__empty-mark" aria-hidden="true">i</span>
            <div>
                <strong>{{ displayState }}</strong>
                <p>Only relationships supplied by the authorized record are shown here.</p>
            </div>
        </div>
        <p v-if="hasNodes && state === 'partial'" class="bh-lineage__note" role="note">
            This path is partial. It may not show every relationship in the lineage graph.
        </p>
    </section>
</template>
