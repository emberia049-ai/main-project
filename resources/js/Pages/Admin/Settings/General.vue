<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    pageTitle: { type: String, required: true },
    settings: { type: Object, required: true },
    routes: { type: Object, required: true },
})

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

const hasLogos = () => Boolean(
    props.settings.logos?.white
    || props.settings.logos?.black
    || props.settings.logos?.adminLoginBackground,
)
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-admin-general-settings" data-testid="admin-general-settings">
        <header class="bh-admin-general-settings__header">
            <h1>{{ pageTitle }}</h1>
            <Link class="bh-btn bh-btn--secondary" :href="routes.hub">Back to setup hub</Link>
        </header>

        <section>
            <h2>System identity</h2>
            <form :action="routes.update" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="types[]" value="site_name">
                <label>System name<input name="site_name" type="text" :value="settings.siteName" required></label>
                <button class="bh-btn bh-btn--primary" type="submit">Save name</button>
            </form>
        </section>

        <section>
            <h2>Timezone</h2>
            <form :action="routes.update" method="POST">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="types[]" value="timezone">
                <label>
                    Timezone
                    <select name="timezone">
                        <option v-for="tz in settings.timezoneOptions" :key="tz.value" :value="tz.value" :selected="tz.value === settings.timezone">{{ tz.label }}</option>
                    </select>
                </label>
                <button class="bh-btn bh-btn--primary" type="submit">Save timezone</button>
            </form>
        </section>

        <section>
            <h2>Brand assets</h2>
            <p>Logo uploads use the legacy media picker. Current assets:</p>
            <a class="bh-btn bh-btn--secondary" :href="routes.legacyLogos">Manage logos (legacy uploader)</a>
            <p
                v-if="!hasLogos()"
                class="bh-admin-general-settings__empty"
                data-testid="admin-general-settings-logos-empty"
            >
                No logo assets saved yet. Use the legacy uploader to add white, black, and login background images.
            </p>
            <ul v-else class="bh-admin-general-settings__logos" data-testid="admin-general-settings-logos">
                <li v-if="settings.logos.white"><img :src="settings.logos.white" alt="White logo"></li>
                <li v-if="settings.logos.black"><img :src="settings.logos.black" alt="Black logo"></li>
                <li v-if="settings.logos.adminLoginBackground"><img :src="settings.logos.adminLoginBackground" alt="Login background"></li>
            </ul>
        </section>
    </main>
</template>

<style scoped>
.bh-admin-general-settings { display: grid; gap: 1rem; padding: 0 0 1.5rem; }
.bh-admin-general-settings__header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .75rem; align-items: center; }
.bh-admin-general-settings section { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; display: grid; gap: .75rem; }
.bh-admin-general-settings form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
.bh-admin-general-settings label { display: grid; gap: .3rem; font-weight: 700; }
.bh-admin-general-settings input, .bh-admin-general-settings select { min-height: 42px; min-width: 220px; padding: .45rem .65rem; border: 1px solid #e2e8f0; border-radius: .6rem; }
.bh-admin-general-settings__logos { display: flex; flex-wrap: wrap; gap: 1rem; list-style: none; margin: 0; padding: 0; }
.bh-admin-general-settings__logos img { max-height: 72px; border: 1px solid #e2e8f0; border-radius: .5rem; padding: .25rem; }
.bh-admin-general-settings__empty { margin: 0; color: #64748b; font-size: .95rem; }
</style>