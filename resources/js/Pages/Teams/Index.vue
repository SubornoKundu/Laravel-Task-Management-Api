<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Modal from '@/Components/Modal.vue';
import InputField from '@/Components/InputField.vue';

defineProps({
    teams: Object,
});

const showCreate = ref(false);

const form = useForm({
    name: '',
    description: '',
});

function submit() {
    form.post('/teams', {
        onSuccess: () => {
            showCreate.value = false;
            form.reset();
        },
    });
}

function closeModal() {
    showCreate.value = false;
    form.reset();
    form.clearErrors();
}
</script>

<template>
    <Head title="Teams" />

    <AppLayout title="Teams">
        <template #actions>
            <button
                class="inline-flex items-center gap-1.5 rounded-lg bg-amber text-canvas text-sm font-semibold px-3.5 py-2 hover:opacity-90 transition-opacity"
                @click="showCreate = true"
            >
                <Icon name="plus" :size="16" />
                Create team
            </button>
        </template>

        <div v-if="teams.data.length === 0" class="rounded-2xl border border-dashed border-border p-12 text-center">
            <Icon name="users" :size="28" class="mx-auto text-ink-faint mb-3" />
            <p class="text-sm text-ink-muted">You're not part of any team yet.</p>
            <button class="text-amber text-sm font-medium hover:underline mt-1" @click="showCreate = true">
                Create your first team
            </button>
        </div>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            <Link
                v-for="team in teams.data"
                :key="team.id"
                :href="`/teams/${team.id}`"
                class="rounded-2xl border border-border bg-surface p-5 hover:border-border-strong transition-colors group"
            >
                <div class="flex items-start justify-between mb-4">
                    <span class="w-10 h-10 rounded-xl bg-surface-raised grid place-items-center font-display text-sm font-semibold text-ink-muted">
                        {{ team.name.slice(0, 2).toUpperCase() }}
                    </span>
                    <span
                        v-if="team.my_role === 'owner'"
                        class="text-xs font-medium text-amber flex items-center gap-1"
                    >
                        <Icon name="crown" :size="13" /> Owner
                    </span>
                </div>

                <h3 class="font-display font-semibold text-ink group-hover:text-amber transition-colors">
                    {{ team.name }}
                </h3>
                <p class="text-sm text-ink-faint mt-1 line-clamp-2 min-h-[2.5em]">
                    {{ team.description || 'No description yet.' }}
                </p>

                <div class="flex items-center justify-between mt-4 pt-4 border-t border-border">
                    <span class="text-xs text-ink-muted font-mono">
                        {{ team.members_count }} members · {{ team.projects_count }} projects
                    </span>
                    <Icon name="chevron-right" :size="16" class="text-ink-faint" />
                </div>
            </Link>
        </div>

        <Modal :show="showCreate" title="Create a team" @close="closeModal">
            <form class="space-y-4" @submit.prevent="submit">
                <InputField
                    v-model="form.name"
                    label="Team name"
                    placeholder="e.g. Engineering"
                    required
                    autofocus
                    :error="form.errors.name"
                />
                <div>
                    <label class="block text-sm font-medium text-ink-muted mb-1.5">Description</label>
                    <textarea
                        v-model="form.description"
                        rows="3"
                        placeholder="What does this team work on?"
                        class="w-full rounded-lg border border-border-strong bg-canvas text-ink placeholder:text-ink-faint text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber/40 focus:border-amber transition-colors"
                    />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="rounded-lg px-4 py-2 text-sm font-medium text-ink-muted hover:bg-surface-raised transition-colors"
                        @click="closeModal"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-amber text-canvas text-sm font-semibold px-4 py-2 hover:opacity-90 transition-opacity disabled:opacity-50"
                    >
                        Create team
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
