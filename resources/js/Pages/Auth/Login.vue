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
    <div class="min-h-screen bg-slate-950 text-slate-300 font-sans selection:bg-indigo-500/30 flex items-center justify-center p-4 relative overflow-hidden">
        
        <!-- Background Elements -->
        <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-indigo-600/20 rounded-full blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-violet-600/20 rounded-full blur-[120px] pointer-events-none"></div>

        <div class="w-full max-w-5xl glass-panel-dark rounded-[2rem] border border-slate-800/60 shadow-2xl overflow-hidden flex flex-col md:flex-row relative z-10 animate-fade-in">
            
            <section class="hidden md:flex flex-col justify-between w-1/2 p-12 bg-slate-900/50 border-r border-slate-800/60 relative overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-br from-indigo-500/10 to-transparent pointer-events-none"></div>
                
                <div class="relative z-10">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white font-bold text-2xl shadow-[0_0_20px_rgba(99,102,241,0.5)] mb-6">
                        F
                    </div>
                    <p class="text-xs uppercase tracking-[0.3em] text-indigo-400 font-bold mb-3">Restaurant System</p>
                    <h1 class="text-4xl font-heading font-bold text-white leading-tight">Run your business with a premium interface.</h1>
                </div>

                <div class="relative z-10 space-y-4 text-sm text-slate-400 font-medium">
                    <p>Experience our new dark glassmorphism design. Login to access POS, manage inventory, and configure your restaurant settings.</p>
                    <p class="px-4 py-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-300">Default credentials are prefilled for immediate access.</p>
                </div>
            </section>

            <section class="w-full md:w-1/2 p-8 md:p-12 flex flex-col justify-center">
                <div class="max-w-md w-full mx-auto">
                    <div class="md:hidden w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white font-bold text-xl shadow-[0_0_15px_rgba(99,102,241,0.5)] mb-6">
                        F
                    </div>
                    <h2 class="text-3xl font-heading font-bold text-white">Welcome Back</h2>
                    <p class="mt-2 text-sm text-slate-400 font-medium">Sign in to access your dashboard.</p>

                    <form class="mt-8 space-y-5" @submit.prevent="submit">
                        <label class="block">
                            <span class="block text-sm font-bold text-slate-400 mb-2">Email Address</span>
                            <input
                                v-model="form.email"
                                name="email"
                                autocomplete="username"
                                type="email"
                                autofocus
                                class="glass-input w-full p-4 rounded-xl text-white transition-all focus:ring-2 focus:ring-indigo-500/50"
                            >
                        </label>

                        <label class="block">
                            <span class="block text-sm font-bold text-slate-400 mb-2">Password</span>
                            <div class="relative">
                                <input
                                    v-model="form.password"
                                    name="password"
                                    autocomplete="current-password"
                                    :type="showPassword ? 'text' : 'password'"
                                    class="glass-input w-full p-4 pr-20 rounded-xl text-white transition-all focus:ring-2 focus:ring-indigo-500/50"
                                />
                                <button
                                    type="button"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg bg-slate-800/50 px-3 py-1.5 text-xs font-bold text-slate-400 hover:text-white hover:bg-slate-700 transition-colors"
                                    @click="showPassword = !showPassword"
                                >
                                    {{ showPassword ? 'Hide' : 'Show' }}
                                </button>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-4 rounded-xl bg-slate-900/50 border border-slate-800/80 cursor-pointer transition-colors hover:bg-slate-800/50">
                            <input v-model="form.remember" type="checkbox" class="w-5 h-5 rounded border-slate-700 bg-slate-800 text-indigo-500 focus:ring-indigo-500 focus:ring-offset-slate-900">
                            <span class="text-sm font-bold text-white">Remember this device</span>
                        </label>

                        <div v-if="page.props.errors?.email" class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm font-bold text-rose-400 animate-slide-up">
                            {{ page.props.errors.email }}
                        </div>

                        <button type="submit" class="w-full btn-glow bg-indigo-600 text-white py-4 rounded-xl font-bold text-lg shadow-lg shadow-indigo-600/30 mt-4">
                            Sign In
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</template>
