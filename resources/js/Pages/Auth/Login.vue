<script setup>
import { reactive, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();
const form = reactive({
    email: page.props.loginDefaults?.email ?? 'admin@pos.local',
    password: page.props.loginDefaults?.password ?? 'Admin@12345',
    remember: true,
});
const showPassword = ref(false);

const submit = () => {
    router.post('/login', form);
};
</script>

<template>
    <div class="min-h-screen bg-[radial-gradient(circle_at_top,_#fed7aa,_#fff7ed_35%,_#111827_36%,_#020617_100%)] px-4 py-10">
        <div class="mx-auto grid min-h-[90vh] max-w-6xl overflow-hidden rounded-[2rem] border border-white/10 bg-white shadow-2xl lg:grid-cols-[1.1fr_0.9fr]">
            <section class="hidden bg-stone-950 p-10 text-white lg:flex lg:flex-col lg:justify-between">
                <div>
                    <p class="text-sm uppercase tracking-[0.35em] text-orange-400">Restaurant Control</p>
                    <h1 class="mt-4 max-w-md text-5xl font-semibold leading-tight">Run your POS, dine-in floor, and admin tools from one place.</h1>
                </div>

                <div class="space-y-4 text-sm text-stone-300">
                    <p>Admin login controls products, prices, deals, staff, tables, and branded receipt settings.</p>
                    <p>Default seeded admin credentials are prefilled so you can get in immediately.</p>
                </div>
            </section>

            <section class="flex items-center justify-center bg-white p-6 md:p-10">
                <div class="w-full max-w-md">
                    <p class="text-sm uppercase tracking-[0.35em] text-orange-500">Fast Food POS</p>
                    <h2 class="mt-3 text-3xl font-semibold text-stone-900">Sign in</h2>
                    <p class="mt-2 text-sm text-stone-500">Only authorized users can access the POS and admin panels.</p>

                    <form class="mt-8 space-y-4" @submit.prevent="submit">
                        <label class="grid gap-2">
                            <span class="text-sm font-medium text-stone-700">Email</span>
                            <input
                                v-model="form.email"
                                name="email"
                                autocomplete="username"
                                type="email"
                                autofocus
                                class="rounded-2xl border border-stone-200 px-4 py-3 outline-none transition focus:border-orange-400"
                            >
                        </label>

                        <label class="grid gap-2">
                            <span class="text-sm font-medium text-stone-700">Password</span>
                            <div class="relative">
                                <input
                                    v-model="form.password"
                                    name="password"
                                    autocomplete="current-password"
                                    :type="showPassword ? 'text' : 'password'"
                                    class="w-full rounded-2xl border border-stone-200 px-4 py-3 pr-20 outline-none transition focus:border-orange-400"
                                />
                                <button
                                    type="button"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full bg-white px-3 py-1.5 text-xs font-medium text-stone-500 shadow-sm ring-1 ring-stone-200 transition hover:bg-stone-50"
                                    @click="showPassword = !showPassword"
                                >
                                    {{ showPassword ? 'Hide' : 'Show' }}
                                </button>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 rounded-2xl border border-stone-200 px-4 py-3 text-sm text-stone-600">
                            <input v-model="form.remember" type="checkbox">
                            <span>Remember this device</span>
                        </label>

                        <p v-if="page.props.errors?.email" class="rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-600">
                            {{ page.props.errors.email }}
                        </p>

                        <button type="submit" class="w-full rounded-2xl bg-orange-500 px-4 py-3 font-semibold text-white transition hover:bg-orange-400">
                            Login
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</template>
