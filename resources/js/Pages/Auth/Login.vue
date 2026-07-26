<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputField from '@/Components/InputField.vue';

const form = useForm({
    email: 'admin@example.com',
    password: 'password',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Sign in" />

    <div class="min-h-screen bg-canvas flex items-center justify-center p-6 relative overflow-hidden">
        <div
            class="pointer-events-none absolute -top-40 -right-40 w-[560px] h-[560px] rounded-full opacity-[0.07] blur-3xl"
            style="background: radial-gradient(circle, var(--color-amber), transparent 70%)"
        />
        <div
            class="pointer-events-none absolute -bottom-40 -left-40 w-[560px] h-[560px] rounded-full opacity-[0.07] blur-3xl"
            style="background: radial-gradient(circle, var(--color-teal), transparent 70%)"
        />

        <div class="w-full max-w-sm relative">
            <div class="flex flex-col items-center mb-8">
                <div class="w-11 h-11 rounded-xl bg-amber grid place-items-center font-display font-bold text-canvas text-lg mb-4">
                    W
                </div>
                <h1 class="font-display text-xl font-semibold text-ink">Welcome back</h1>
                <p class="text-sm text-ink-muted mt-1">Sign in to Waypoint to keep work moving.</p>
            </div>

            <div class="rounded-2xl border border-border bg-surface p-6 shadow-xl shadow-black/20">
                <form class="space-y-4" @submit.prevent="submit">
                    <InputField
                        v-model="form.email"
                        type="email"
                        label="Email"
                        placeholder="you@example.com"
                        required
                        autofocus
                        :error="form.errors.email"
                    />
                    <InputField
                        v-model="form.password"
                        type="password"
                        label="Password"
                        placeholder="••••••••"
                        required
                        :error="form.errors.password"
                    />

                    <label class="flex items-center gap-2 text-sm text-ink-muted">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="rounded border-border-strong bg-canvas text-amber focus:ring-amber/40"
                        />
                        Keep me signed in
                    </label>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-lg bg-amber text-canvas font-semibold text-sm py-2.5 hover:opacity-90 transition-opacity disabled:opacity-50"
                    >
                        {{ form.processing ? 'Signing in…' : 'Sign in' }}
                    </button>
                </form>
            </div>

            <p class="text-center text-sm text-ink-muted mt-6">
                New here?
                <Link href="/register" class="text-amber font-medium hover:underline">Create an account</Link>
            </p>

            <div class="mt-8 rounded-xl border border-border bg-surface/50 p-4 text-xs text-ink-faint leading-relaxed">
                <p class="font-medium text-ink-muted mb-1">Demo accounts (password: "password")</p>
                admin@example.com · alice@example.com · bob@example.com · carol@example.com
            </div>
        </div>
    </div>
</template>
