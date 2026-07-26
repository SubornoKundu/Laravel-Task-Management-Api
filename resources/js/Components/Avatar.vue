<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    size: { type: String, default: 'md' }, // sm | md | lg
});

const initials = computed(() =>
    props.name
        .trim()
        .split(/\s+/)
        .map((w) => w[0])
        .slice(0, 2)
        .join('')
        .toUpperCase()
);

const palette = [
    ['var(--color-amber)', 'var(--color-amber-soft)'],
    ['var(--color-teal)', 'var(--color-teal-soft)'],
    ['var(--color-violet)', 'var(--color-violet-soft)'],
    ['var(--color-rose)', 'var(--color-rose-soft)'],
];

const colors = computed(() => {
    let hash = 0;
    for (const ch of props.name) hash = (hash * 31 + ch.charCodeAt(0)) >>> 0;
    return palette[hash % palette.length];
});

const sizeClasses = {
    sm: 'w-6 h-6 text-[10px]',
    md: 'w-8 h-8 text-xs',
    lg: 'w-11 h-11 text-sm',
};
</script>

<template>
    <div
        class="shrink-0 rounded-full grid place-items-center font-mono font-semibold"
        :class="sizeClasses[size]"
        :style="{ color: colors[0], backgroundColor: colors[1] }"
        :title="name"
    >
        {{ initials }}
    </div>
</template>
