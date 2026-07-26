<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Badge from '@/Components/Badge.vue';

const props = defineProps({
    stats: Object,
    recentTasks: Object,
    myTeams: Object,
});

const statCards = [
    { key: 'teams', label: 'Teams', icon: 'users', color: 'var(--color-amber)' },
    { key: 'projects', label: 'Projects', icon: 'layers', color: 'var(--color-violet)' },
    { key: 'myTasks', label: 'Assigned to me', icon: 'flag', color: 'var(--color-teal)' },
    { key: 'openTasks', label: 'Open tasks', icon: 'grid', color: 'var(--color-rose)' },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout title="Dashboard">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div
                v-for="card in statCards"
                :key="card.key"
                class="rounded-2xl border border-border bg-surface p-5"
            >
                <div class="flex items-center justify-between mb-3">
                    <span
                        class="w-8 h-8 rounded-lg grid place-items-center"
                        :style="{ color: card.color, backgroundColor: card.color + '1a' }"
                    >
                        <Icon :name="card.icon" :size="16" />
                    </span>
                </div>
                <p class="font-mono text-2xl font-semibold text-ink">{{ stats[card.key] }}</p>
                <p class="text-xs text-ink-muted mt-1">{{ card.label }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Recent tasks -->
            <div class="lg:col-span-2 rounded-2xl border border-border bg-surface">
                <div class="px-5 py-4 border-b border-border">
                    <h2 class="font-display font-semibold text-sm">Recent activity</h2>
                </div>

                <div v-if="recentTasks.data.length === 0" class="p-8 text-center text-sm text-ink-faint">
                    No tasks yet. Create a team and project to get started.
                </div>

                <ul v-else class="divide-y divide-border">
                    <li
                        v-for="task in recentTasks.data"
                        :key="task.id"
                        class="px-5 py-3.5 flex items-center gap-3 hover:bg-surface-raised transition-colors"
                    >
                        <Link :href="`/projects/${task.project.id}`" class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-ink truncate">{{ task.title }}</p>
                            <p class="text-xs text-ink-faint truncate mt-0.5">{{ task.project?.name }}</p>
                        </Link>
                        <Badge :value="task.priority" kind="priority" />
                        <Badge :value="task.status" kind="status" />
                        <Avatar v-if="task.assignee" :name="task.assignee.name" size="sm" />
                    </li>
                </ul>
            </div>

            <!-- My teams -->
            <div class="rounded-2xl border border-border bg-surface">
                <div class="px-5 py-4 border-b border-border flex items-center justify-between">
                    <h2 class="font-display font-semibold text-sm">Your teams</h2>
                    <Link href="/teams" class="text-xs text-amber hover:underline">View all</Link>
                </div>

                <div v-if="myTeams.data.length === 0" class="p-8 text-center text-sm text-ink-faint">
                    <Link href="/teams" class="text-amber hover:underline">Create a team</Link> to get started.
                </div>

                <ul v-else class="divide-y divide-border">
                    <li v-for="team in myTeams.data" :key="team.id">
                        <Link
                            :href="`/teams/${team.id}`"
                            class="px-5 py-3.5 flex items-center gap-3 hover:bg-surface-raised transition-colors"
                        >
                            <span
                                class="w-8 h-8 rounded-lg bg-surface-raised grid place-items-center font-display text-xs font-semibold text-ink-muted shrink-0"
                            >
                                {{ team.name.slice(0, 2).toUpperCase() }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-ink truncate">{{ team.name }}</p>
                                <p class="text-xs text-ink-faint">
                                    {{ team.members_count }} members · {{ team.projects_count }} projects
                                </p>
                            </div>
                            <Icon name="chevron-right" :size="16" class="text-ink-faint shrink-0" />
                        </Link>
                    </li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
