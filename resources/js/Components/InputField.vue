<script setup>
defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    placeholder: { type: String, default: '' },
    autofocus: { type: Boolean, default: false },
});
defineEmits(['update:modelValue']);
</script>

<template>
    <div>
        <label v-if="label" class="block text-sm font-medium text-ink-muted mb-1.5">
            {{ label }}<span v-if="required" class="text-rose"> *</span>
        </label>
        <input
            :type="type"
            :value="modelValue"
            :placeholder="placeholder"
            :required="required"
            :autofocus="autofocus"
            class="w-full rounded-lg border bg-canvas text-ink placeholder:text-ink-faint text-sm px-3.5 py-2.5 transition-colors focus:outline-none focus:ring-2 focus:ring-amber/40"
            :class="error ? 'border-rose' : 'border-border-strong focus:border-amber'"
            @input="$emit('update:modelValue', $event.target.value)"
        />
        <p v-if="error" class="mt-1.5 text-xs text-rose">{{ error }}</p>
    </div>
</template>
