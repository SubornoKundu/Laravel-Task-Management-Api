<script setup>
import { watch, onUnmounted } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: '' },
    maxWidth: { type: String, default: 'md' }, // sm | md | lg
});

const emit = defineEmits(['close']);

function onKeydown(e) {
    if (e.key === 'Escape') emit('close');
}

// A window-level listener (not one on the modal's own div) so Escape
// always closes the modal, no matter what currently has focus.
watch(
    () => props.show,
    (show) => {
        document.body.style.overflow = show ? 'hidden' : '';
        if (show) {
            window.addEventListener('keydown', onKeydown);
        } else {
            window.removeEventListener('keydown', onKeydown);
        }
    }
);

onUnmounted(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});

const widths = { sm: 'max-w-sm', md: 'max-w-md', lg: 'max-w-2xl' };
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 grid place-items-center p-4 bg-black/60 backdrop-blur-sm"
                @click.self="emit('close')"
            >
                <Transition
                    enter-active-class="transition duration-150 ease-out"
                    enter-from-class="opacity-0 scale-95"
                    enter-to-class="opacity-100 scale-100"
                    leave-active-class="transition duration-100 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div
                        v-if="show"
                        class="w-full rounded-2xl border border-border-strong bg-surface shadow-2xl"
                        :class="widths[maxWidth]"
                    >
                        <div class="flex items-center justify-between px-6 py-4 border-b border-border">
                            <h2 class="font-display font-semibold text-ink">{{ title }}</h2>
                            <button
                                type="button"
                                class="text-ink-faint hover:text-ink p-1 rounded-md hover:bg-surface-raised transition-colors"
                                @click="emit('close')"
                            >
                                <Icon name="x" :size="18" />
                            </button>
                        </div>
                        <div class="p-6">
                            <slot />
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
