<script setup>
import { computed } from 'vue';

const props = defineProps({
    value: { type: String, required: true },
    kind: { type: String, default: 'status' }, // status | priority | role
});

const labels = {
    todo: 'To do',
    in_progress: 'In progress',
    in_review: 'In review',
    done: 'Done',
    active: 'Active',
    on_hold: 'On hold',
    completed: 'Completed',
    cancelled: 'Cancelled',
    low: 'Low',
    medium: 'Medium',
    high: 'High',
    urgent: 'Urgent',
    owner: 'Owner',
    member: 'Member',
    admin: 'Admin',
};

const colorMap = {
    todo: ['var(--color-ink-muted)', 'var(--color-surface-raised)'],
    in_progress: ['var(--color-amber)', 'var(--color-amber-soft)'],
    in_review: ['var(--color-violet)', 'var(--color-violet-soft)'],
    done: ['var(--color-teal)', 'var(--color-teal-soft)'],
    active: ['var(--color-teal)', 'var(--color-teal-soft)'],
    on_hold: ['var(--color-amber)', 'var(--color-amber-soft)'],
    completed: ['var(--color-violet)', 'var(--color-violet-soft)'],
    cancelled: ['var(--color-rose)', 'var(--color-rose-soft)'],
    low: ['var(--color-ink-muted)', 'var(--color-surface-raised)'],
    medium: ['var(--color-violet)', 'var(--color-violet-soft)'],
    high: ['var(--color-amber)', 'var(--color-amber-soft)'],
    urgent: ['var(--color-rose)', 'var(--color-rose-soft)'],
    owner: ['var(--color-amber)', 'var(--color-amber-soft)'],
    member: ['var(--color-ink-muted)', 'var(--color-surface-raised)'],
    admin: ['var(--color-amber)', 'var(--color-amber-soft)'],
};

const label = computed(() => labels[props.value] ?? props.value);
const colors = computed(() => colorMap[props.value] ?? ['var(--color-ink-muted)', 'var(--color-surface-raised)']);
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-medium whitespace-nowrap"
        :style="{ color: colors[0], backgroundColor: colors[1] }"
    >
        <span class="w-1.5 h-1.5 rounded-full" :style="{ backgroundColor: colors[0] }" />
        {{ label }}
    </span>
</template>
