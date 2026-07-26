<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Badge from '@/Components/Badge.vue';
import Modal from '@/Components/Modal.vue';
import InputField from '@/Components/InputField.vue';

const props = defineProps({
    project: Object,
    tasks: Object,
    teamMembers: Object,
});

const localTasks = ref([...props.tasks.data]);
watch(
    () => props.tasks.data,
    (fresh) => (localTasks.value = [...fresh])
);

const columns = [
    { key: 'todo', label: 'To do' },
    { key: 'in_progress', label: 'In progress' },
    { key: 'in_review', label: 'In review' },
    { key: 'done', label: 'Done' },
];

const priorityColor = {
    low: 'var(--color-ink-faint)',
    medium: 'var(--color-violet)',
    high: 'var(--color-amber)',
    urgent: 'var(--color-rose)',
};

function tasksFor(status) {
    return localTasks.value.filter((t) => t.status === status);
}

const dragging = ref(null);
const dragOverColumn = ref(null);

function onDragStart(task) {
    dragging.value = task;
}
function onDrop(status) {
    dragOverColumn.value = null;
    const task = dragging.value;
    dragging.value = null;
    if (!task || task.status === status) return;

    const idx = localTasks.value.findIndex((t) => t.id === task.id);
    if (idx !== -1) localTasks.value[idx] = { ...localTasks.value[idx], status };

    router.patch(
        `/tasks/${task.id}`,
        { status },
        { preserveScroll: true, preserveState: true }
    );
}

// ── Create / edit task modal ─────────────────────────────────────────
const showTaskModal = ref(false);
const editingTask = ref(null);

const taskForm = useForm({
    project_id: props.project.id,
    title: '',
    description: '',
    status: 'todo',
    priority: 'medium',
    assigned_to: '',
    due_date: '',
});

function openCreate(status = 'todo') {
    editingTask.value = null;
    taskForm.reset();
    taskForm.clearErrors();
    taskForm.project_id = props.project.id;
    taskForm.status = status;
    showTaskModal.value = true;
}

function openEdit(task) {
    editingTask.value = task;
    taskForm.clearErrors();
    taskForm.title = task.title;
    taskForm.description = task.description ?? '';
    taskForm.status = task.status;
    taskForm.priority = task.priority;
    taskForm.assigned_to = task.assignee?.id ?? '';
    taskForm.due_date = task.due_date ?? '';
    showTaskModal.value = true;
}

function submitTask() {
    if (editingTask.value) {
        taskForm.patch(`/tasks/${editingTask.value.id}`, {
            onSuccess: () => (showTaskModal.value = false),
        });
    } else {
        taskForm.post('/tasks', {
            onSuccess: () => (showTaskModal.value = false),
        });
    }
}

function deleteTask() {
    if (!editingTask.value) return;
    if (!confirm(`Delete "${editingTask.value.title}"? This can't be undone.`)) return;
    router.delete(`/tasks/${editingTask.value.id}`, {
        onSuccess: () => (showTaskModal.value = false),
    });
}

function closeTaskModal() {
    showTaskModal.value = false;
    editingTask.value = null;
}

function isOverdue(task) {
    return task.due_date && task.status !== 'done' && new Date(task.due_date) < new Date(new Date().toDateString());
}
</script>

<template>
    <Head :title="project.name" />

    <AppLayout :title="project.name">
        <template #actions>
            <Link :href="`/teams/${project.team.id}`" class="text-sm text-ink-muted hover:text-ink transition-colors">
                &larr; {{ project.team?.name }}
            </Link>
        </template>

        <div class="flex flex-wrap items-center gap-3 -mt-4 mb-6">
            <Badge :value="project.status" kind="status" />
            <span v-if="project.deadline" class="flex items-center gap-1.5 text-xs text-ink-muted font-mono">
                <Icon name="calendar" :size="13" /> Due {{ project.deadline }}
            </span>
            <span class="text-xs text-ink-faint">Created by {{ project.creator?.name }}</span>
            <button
                class="ml-auto inline-flex items-center gap-1.5 rounded-lg bg-amber text-canvas text-sm font-semibold px-3.5 py-2 hover:opacity-90 transition-opacity"
                @click="openCreate('todo')"
            >
                <Icon name="plus" :size="16" />
                Add task
            </button>
        </div>

        <p v-if="project.description" class="text-sm text-ink-muted max-w-2xl mb-6">
            {{ project.description }}
        </p>

        <!-- Kanban board -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div
                v-for="col in columns"
                :key="col.key"
                class="rounded-2xl border bg-surface/60 flex flex-col min-h-[200px] transition-colors"
                :class="dragOverColumn === col.key ? 'border-amber' : 'border-border'"
                @dragover.prevent="dragOverColumn = col.key"
                @dragleave="dragOverColumn === col.key && (dragOverColumn = null)"
                @drop="onDrop(col.key)"
            >
                <div class="px-4 py-3 flex items-center justify-between border-b border-border">
                    <span class="text-sm font-medium text-ink-muted flex items-center gap-2">
                        <span
                            class="w-1.5 h-1.5 rounded-full"
                            :class="{ 'animate-pulse-ring': col.key === 'in_progress' && tasksFor(col.key).length }"
                            :style="{ backgroundColor: priorityColor.medium }"
                        />
                        {{ col.label }}
                    </span>
                    <span class="font-mono text-xs text-ink-faint">{{ tasksFor(col.key).length }}</span>
                </div>

                <div class="flex-1 p-2.5 space-y-2.5">
                    <div
                        v-for="task in tasksFor(col.key)"
                        :key="task.id"
                        draggable="true"
                        class="relative rounded-xl border border-border bg-surface-raised p-3.5 pl-4 cursor-grab active:cursor-grabbing hover:border-border-strong transition-all"
                        :class="{ 'opacity-40': dragging?.id === task.id }"
                        @dragstart="onDragStart(task)"
                        @dragend="dragging = null"
                        @click="openEdit(task)"
                    >
                        <span
                            class="absolute left-0 top-0 bottom-0 w-1 rounded-l-xl"
                            :style="{ backgroundColor: priorityColor[task.priority] }"
                        />
                        <p class="text-sm font-medium text-ink leading-snug">{{ task.title }}</p>
                        <div class="flex items-center justify-between mt-3">
                            <span
                                v-if="task.due_date"
                                class="text-[11px] font-mono flex items-center gap-1"
                                :class="isOverdue(task) ? 'text-rose' : 'text-ink-faint'"
                            >
                                <Icon name="calendar" :size="11" />
                                {{ task.due_date }}
                            </span>
                            <span v-else />
                            <Avatar v-if="task.assignee" :name="task.assignee.name" size="sm" />
                        </div>
                    </div>

                    <button
                        class="w-full flex items-center justify-center gap-1.5 rounded-xl border border-dashed border-border text-ink-faint text-xs py-2.5 hover:border-border-strong hover:text-ink-muted transition-colors"
                        @click="openCreate(col.key)"
                    >
                        <Icon name="plus" :size="13" /> Add task
                    </button>
                </div>
            </div>
        </div>

        <!-- Create / edit task modal -->
        <Modal
            :show="showTaskModal"
            :title="editingTask ? 'Edit task' : 'New task'"
            max-width="lg"
            @close="closeTaskModal"
        >
            <form class="space-y-4" @submit.prevent="submitTask">
                <InputField
                    v-model="taskForm.title"
                    label="Title"
                    placeholder="What needs to happen?"
                    required
                    autofocus
                    :error="taskForm.errors.title"
                />
                <div>
                    <label class="block text-sm font-medium text-ink-muted mb-1.5">Description</label>
                    <textarea
                        v-model="taskForm.description"
                        rows="3"
                        class="w-full rounded-lg border border-border-strong bg-canvas text-ink placeholder:text-ink-faint text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber/40 focus:border-amber"
                    />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-ink-muted mb-1.5">Status</label>
                        <select
                            v-model="taskForm.status"
                            class="w-full rounded-lg border border-border-strong bg-canvas text-ink text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber/40 focus:border-amber"
                        >
                            <option v-for="col in columns" :key="col.key" :value="col.key">{{ col.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-ink-muted mb-1.5">Priority</label>
                        <select
                            v-model="taskForm.priority"
                            class="w-full rounded-lg border border-border-strong bg-canvas text-ink text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber/40 focus:border-amber"
                        >
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-ink-muted mb-1.5">Assignee</label>
                        <select
                            v-model="taskForm.assigned_to"
                            class="w-full rounded-lg border border-border-strong bg-canvas text-ink text-sm px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber/40 focus:border-amber"
                        >
                            <option value="">Unassigned</option>
                            <option v-for="m in teamMembers.data" :key="m.id" :value="m.id">{{ m.name }}</option>
                        </select>
                        <p v-if="taskForm.errors.assigned_to" class="mt-1.5 text-xs text-rose">
                            {{ taskForm.errors.assigned_to }}
                        </p>
                    </div>
                    <InputField
                        v-model="taskForm.due_date"
                        type="date"
                        label="Due date"
                        :error="taskForm.errors.due_date"
                    />
                </div>

                <div class="flex items-center justify-between pt-2">
                    <button
                        v-if="editingTask"
                        type="button"
                        class="inline-flex items-center gap-1.5 text-sm text-rose hover:opacity-80 transition-opacity"
                        @click="deleteTask"
                    >
                        <Icon name="trash" :size="15" /> Delete
                    </button>
                    <span v-else />

                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="rounded-lg px-4 py-2 text-sm font-medium text-ink-muted hover:bg-surface-raised transition-colors"
                            @click="closeTaskModal"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="taskForm.processing"
                            class="rounded-lg bg-amber text-canvas text-sm font-semibold px-4 py-2 hover:opacity-90 transition-opacity disabled:opacity-50"
                        >
                            {{ editingTask ? 'Save changes' : 'Create task' }}
                        </button>
                    </div>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
