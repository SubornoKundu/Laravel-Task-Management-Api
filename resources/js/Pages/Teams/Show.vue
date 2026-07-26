<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Badge from '@/Components/Badge.vue';
import Modal from '@/Components/Modal.vue';
import InputField from '@/Components/InputField.vue';

const props = defineProps({
    team: Object,
    projects: Object,
    canManage: Boolean,
    allUsers: Object,
});

const showAddMember = ref(false);
const showCreateProject = ref(false);

const memberIds = computed(() => new Set(props.team.members.map((m) => m.id)));
const addableUsers = computed(() => props.allUsers.data.filter((u) => !memberIds.value.has(u.id)));

const memberForm = useForm({ user_id: '', role: 'member' });

function submitMember() {
    memberForm.post(`/teams/${props.team.id}/members`, {
        onSuccess: () => {
            showAddMember.value = false;
            memberForm.reset();
        },
    });
}

function removeMember(user) {
    if (!confirm(`Remove ${user.name} from ${props.team.name}?`)) return;
    router.delete(`/teams/${props.team.id}/members/${user.id}`);
}

const projectForm = useForm({
    team_id: props.team.id,
    name: '',
    description: '',
    status: 'active',
    deadline: '',
});

function submitProject() {
    projectForm.post('/projects', {
        onSuccess: () => {
            showCreateProject.value = false;
        },
    });
}

function closeMemberModal() {
    showAddMember.value = false;
    memberForm.reset();
    memberForm.clearErrors();
}

function closeProjectModal() {
    showCreateProject.value = false;
    projectForm.reset();
    projectForm.clearErrors();
}
</script>

<template>
    <Head :title="team.name" />

    <AppLayout :title="team.name">
        <template #actions>
            <Link href="/teams" class="text-sm text-ink-muted hover:text-ink transition-colors">
                &larr; All teams
            </Link>
        </template>

        <p v-if="team.description" class="text-sm text-ink-muted max-w-2xl -mt-4 mb-8">
            {{ team.description }}
        </p>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Members -->
            <div class="rounded-2xl border border-border bg-surface h-fit">
                <div class="px-5 py-4 border-b border-border flex items-center justify-between">
                    <h2 class="font-display font-semibold text-sm">
                        Members
                        <span class="text-ink-faint font-normal font-mono">({{ team.members.length }})</span>
                    </h2>
                    <button
                        v-if="canManage"
                        class="text-ink-faint hover:text-amber transition-colors"
                        title="Add member"
                        @click="showAddMember = true"
                    >
                        <Icon name="user-plus" :size="17" />
                    </button>
                </div>

                <ul class="divide-y divide-border">
                    <li
                        v-for="member in team.members"
                        :key="member.id"
                        class="px-5 py-3 flex items-center gap-3"
                    >
                        <Avatar :name="member.name" size="sm" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-ink truncate">{{ member.name }}</p>
                            <p class="text-xs text-ink-faint truncate">{{ member.email }}</p>
                        </div>
                        <Badge :value="member.team_role ?? 'member'" kind="role" />
                        <button
                            v-if="canManage && member.id !== team.creator?.id"
                            class="text-ink-faint hover:text-rose transition-colors"
                            title="Remove"
                            @click="removeMember(member)"
                        >
                            <Icon name="x" :size="15" />
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Projects -->
            <div class="lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-display font-semibold text-sm text-ink-muted">
                        Projects ({{ projects.data.length }})
                    </h2>
                    <button
                        class="inline-flex items-center gap-1.5 rounded-lg bg-surface-raised text-ink text-sm font-medium px-3 py-1.5 hover:bg-border-strong transition-colors"
                        @click="showCreateProject = true"
                    >
                        <Icon name="plus" :size="15" />
                        New project
                    </button>
                </div>

                <div
                    v-if="projects.data.length === 0"
                    class="rounded-2xl border border-dashed border-border p-10 text-center"
                >
                    <Icon name="layers" :size="26" class="mx-auto text-ink-faint mb-3" />
                    <p class="text-sm text-ink-muted">No projects yet.</p>
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <Link
                        v-for="project in projects.data"
                        :key="project.id"
                        :href="`/projects/${project.id}`"
                        class="rounded-2xl border border-border bg-surface p-5 hover:border-border-strong transition-colors group"
                    >
                        <div class="flex items-start justify-between mb-3">
                            <Badge :value="project.status" kind="status" />
                            <Icon name="chevron-right" :size="16" class="text-ink-faint" />
                        </div>
                        <h3 class="font-display font-semibold text-ink group-hover:text-amber transition-colors">
                            {{ project.name }}
                        </h3>
                        <div class="flex items-center gap-3 mt-3 text-xs text-ink-muted font-mono">
                            <span>{{ project.tasks_count }} tasks</span>
                            <span v-if="project.deadline" class="flex items-center gap-1">
                                <Icon name="calendar" :size="12" />
                                {{ project.deadline }}
                            </span>
                        </div>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Add member modal -->
        <Modal :show="showAddMember" title="Add a member" @close="closeMemberModal">
            <form class="space-y-4" @submit.prevent="submitMember">
                <div>
                    <label class="block text-sm font-medium text-ink-muted mb-1.5">Person</label>
                    <select
                        v-model="memberForm.user_id"
                        required
                        class="w-full rounded-lg border border-border-strong bg-canvas text-ink text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber/40 focus:border-amber"
                    >
                        <option value="" disabled>Select a person…</option>
                        <option v-for="u in addableUsers" :key="u.id" :value="u.id">
                            {{ u.name }} ({{ u.email }})
                        </option>
                    </select>
                    <p v-if="memberForm.errors.user_id" class="mt-1.5 text-xs text-rose">
                        {{ memberForm.errors.user_id }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-ink-muted mb-1.5">Team role</label>
                    <select
                        v-model="memberForm.role"
                        class="w-full rounded-lg border border-border-strong bg-canvas text-ink text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber/40 focus:border-amber"
                    >
                        <option value="member">Member</option>
                        <option value="owner">Owner</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="rounded-lg px-4 py-2 text-sm font-medium text-ink-muted hover:bg-surface-raised transition-colors"
                        @click="closeMemberModal"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="memberForm.processing || addableUsers.length === 0"
                        class="rounded-lg bg-amber text-canvas text-sm font-semibold px-4 py-2 hover:opacity-90 transition-opacity disabled:opacity-50"
                    >
                        Add member
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Create project modal -->
        <Modal :show="showCreateProject" title="New project" @close="closeProjectModal">
            <form class="space-y-4" @submit.prevent="submitProject">
                <InputField
                    v-model="projectForm.name"
                    label="Project name"
                    placeholder="e.g. Task Management API"
                    required
                    autofocus
                    :error="projectForm.errors.name"
                />
                <div>
                    <label class="block text-sm font-medium text-ink-muted mb-1.5">Description</label>
                    <textarea
                        v-model="projectForm.description"
                        rows="3"
                        class="w-full rounded-lg border border-border-strong bg-canvas text-ink placeholder:text-ink-faint text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber/40 focus:border-amber"
                    />
                </div>
                <InputField
                    v-model="projectForm.deadline"
                    type="date"
                    label="Deadline"
                    :error="projectForm.errors.deadline"
                />
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="rounded-lg px-4 py-2 text-sm font-medium text-ink-muted hover:bg-surface-raised transition-colors"
                        @click="closeProjectModal"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="projectForm.processing"
                        class="rounded-lg bg-amber text-canvas text-sm font-semibold px-4 py-2 hover:opacity-90 transition-opacity disabled:opacity-50"
                    >
                        Create project
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
