<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import StorefrontLayout from '../../../Layouts/StorefrontLayout.vue'

defineOptions({ layout: StorefrontLayout })
const props = defineProps({
    pageTitle: { type: String, required: true },
    line: { type: Object, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
})
const form = useForm({ reason_code: 'defective', quantity: Math.max(1, props.line.quantity), reason: '' })
function submit() { form.post(props.routes.store) }
</script>

<template>
    <Head :title="pageTitle" />
    <section class="bh-customer-refund-create" aria-labelledby="bh-refund-create-title">
        <div class="bh-card">
            <h1 id="bh-refund-create-title">{{ pageTitle }}</h1>
            <p>{{ labels.order }} {{ line.orderCode }} · {{ line.productName }}</p>
            <p class="bh-muted">{{ labels.note }}</p>
            <form class="bh-form" @submit.prevent="submit">
                <label>{{ labels.issueType }}
                    <select v-model="form.reason_code" class="bh-input" required>
                        <option v-for="(label, value) in labels.reasonCodes" :key="value" :value="value">{{ label }}</option>
                    </select>
                </label>
                <label>{{ labels.quantity }}
                    <input v-model.number="form.quantity" class="bh-input" type="number" min="1" :max="Math.max(1, line.quantity)" required>
                    <p v-if="form.errors.quantity" class="bh-error" role="alert">{{ form.errors.quantity }}</p>
                </label>
                <label>{{ labels.reason }}
                    <textarea v-model="form.reason" class="bh-input" rows="5" maxlength="5000" required :aria-describedby="'refund-reason-help'"></textarea>
                    <small id="refund-reason-help" class="bh-muted">{{ labels.reasonHelp }}</small>
                    <p v-if="form.errors.reason" class="bh-error" role="alert">{{ form.errors.reason }}</p>
                </label>
                <div class="bh-actions">
                    <button class="bh-btn bh-btn--primary" type="submit" :disabled="form.processing">{{ labels.submit }}</button>
                    <Link class="bh-btn bh-btn--secondary" :href="routes.index">{{ labels.myRequests }}</Link>
                </div>
            </form>
        </div>
    </section>
</template>
