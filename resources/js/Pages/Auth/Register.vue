<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputField from '@/Components/InputField.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Create account" />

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
                <h1 class="font-display text-xl font-semibold text-ink">Create your account</h1>
                <p class="text-sm text-ink-muted mt-1">Every new account starts as a team member.</p>
            </div>

            <div class="rounded-2xl border border-border bg-surface p-6 shadow-xl shadow-black/20">
                <form class="space-y-4" @submit.prevent="submit">
                    <InputField
                        v-model="form.name"
                        label="Full name"
                        placeholder="Jordan Lee"
                        required
                        autofocus
                        :error="form.errors.name"
                    />
                    <InputField
                        v-model="form.email"
                        type="email"
                        label="Email"
                        placeholder="you@example.com"
                        required
                        :error="form.errors.email"
                    />
                    <div>
                        <InputField
                            v-model="form.password"
                            type="password"
                            label="Password"
                            placeholder="At least 8 characters"
                            required
                            :error="form.errors.password"
                        />
                        <p class="mt-1.5 text-xs text-ink-faint">
                            Needs an uppercase letter, a lowercase letter, and a number.
                        </p>
                    </div>
                    <InputField
                        v-model="form.password_confirmation"
                        type="password"
                        label="Confirm password"
                        placeholder="••••••••"
                        required
                    />

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-lg bg-amber text-canvas font-semibold text-sm py-2.5 hover:opacity-90 transition-opacity disabled:opacity-50"
                    >
                        {{ form.processing ? 'Creating account…' : 'Create account' }}
                    </button>
                </form>
            </div>

            <p class="text-center text-sm text-ink-muted mt-6">
                Already have an account?
                <Link href="/login" class="text-amber font-medium hover:underline">Sign in</Link>
            </p>
        </div>
    </div>
</template>
