<script setup>
import { Head } from '@inertiajs/vue3'

defineProps({
    pageTitle: { type: String, required: true },
    routes: { type: Object, required: true },
})

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
</script>

<template>
    <Head :title="pageTitle" />
    <main class="bh-onboarding">
        <h1>Seller registration</h1>
        <p>Create a seller account, then complete your store setup. Admin approval stays pending until reviewed.</p>
        <form :action="routes.store" method="POST">
            <input type="hidden" name="_token" :value="csrf">
            <label>Name<input name="name" type="text" required maxlength="255" autocomplete="name"></label>
            <label>Email<input name="email" type="email" required maxlength="255" autocomplete="email"></label>
            <label>Password<input name="password" type="password" required minlength="6" autocomplete="new-password"></label>
            <label>Confirm password<input name="password_confirmation" type="password" required minlength="6" autocomplete="new-password"></label>
            <label>Seller type
                <select name="seller_type" required>
                    <option value="">Choose a seller type</option>
                    <option value="seller_partner">Seller partner</option>
                    <option value="store_partner">Store partner</option>
                    <option value="brand_partner">Brand partner</option>
                </select>
            </label>
            <button type="submit">Create seller account</button>
        </form>
        <p><a :href="routes.login">Already registered? Log in</a></p>
    </main>
</template>

<style scoped>
.bh-onboarding { max-width: 32rem; margin: 2rem auto; padding: 1.5rem; }
label { display: grid; gap: 0.35rem; margin: 0.8rem 0; font-weight: 600; }
input, select { font: inherit; padding: 0.55rem 0.7rem; }
button { margin-top: 0.5rem; padding: 0.65rem 1rem; }
</style>
