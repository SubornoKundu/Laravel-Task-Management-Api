<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    status: { type: Number, required: true },
});

const content = computed(() => {
    return (
        {
            403: {
                title: 'Access denied',
                message: "You don't have permission to view this page.",
            },
            404: {
                title: 'Page not found',
                message: "This page doesn't exist, or may have been moved.",
            },
            419: {
                title: 'Session expired',
                message: 'Your session expired. Please try again.',
            },
            500: {
                title: 'Something went wrong',
                message: 'An unexpected error occurred on our end. Please try again.',
            },
            503: {
                title: 'Down for maintenance',
                message: "We're doing some quick maintenance. Check back shortly.",
            },
        }[props.status] ?? {
            title: 'Something went wrong',
            message: 'An unexpected error occurred.',
        }
    );
});
</script>

<template>
    <Head :title="content.title" />

    <div class="min-h-screen bg-canvas flex items-center justify-center p-6">
        <div class="text-center max-w-sm">
            <p class="font-mono text-6xl font-semibold text-ink-faint mb-4">{{ status }}</p>
            <div class="w-12 h-12 rounded-xl bg-rose-soft text-rose grid place-items-center mx-auto mb-5">
                <Icon name="alert-circle" :size="22" />
            </div>
            <h1 class="font-display text-xl font-semibold text-ink mb-2">{{ content.title }}</h1>
            <p class="text-sm text-ink-muted mb-8">{{ content.message }}</p>
            <Link
                href="/dashboard"
                class="inline-flex items-center gap-1.5 rounded-lg bg-amber text-canvas text-sm font-semibold px-4 py-2.5 hover:opacity-90 transition-opacity"
            >
                Back to dashboard
            </Link>
        </div>
    </div>
</template>
