<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import Badge from '@/Components/Badge.vue';

defineProps({
    projects: Object,
});
</script>

<template>
    <Head title="Projects" />

    <AppLayout title="Projects">
        <div v-if="projects.data.length === 0" class="rounded-2xl border border-dashed border-border p-12 text-center">
            <Icon name="layers" :size="28" class="mx-auto text-ink-faint mb-3" />
            <p class="text-sm text-ink-muted">No projects yet. Create one from inside a team.</p>
            <Link href="/teams" class="text-amber text-sm font-medium hover:underline mt-1 inline-block">
                Go to your teams
            </Link>
        </div>

        <div v-else class="rounded-2xl border border-border bg-surface overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border text-left text-xs text-ink-faint uppercase tracking-wide">
                        <th class="px-5 py-3 font-medium">Project</th>
                        <th class="px-5 py-3 font-medium">Team</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium">Tasks</th>
                        <th class="px-5 py-3 font-medium">Deadline</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr
                        v-for="project in projects.data"
                        :key="project.id"
                        class="hover:bg-surface-raised transition-colors cursor-pointer"
                        @click="router.visit(`/projects/${project.id}`)"
                    >
                        <td class="px-5 py-3.5 font-medium text-ink">{{ project.name }}</td>
                        <td class="px-5 py-3.5 text-ink-muted">{{ project.team?.name }}</td>
                        <td class="px-5 py-3.5"><Badge :value="project.status" kind="status" /></td>
                        <td class="px-5 py-3.5 text-ink-muted font-mono">{{ project.tasks_count }}</td>
                        <td class="px-5 py-3.5 text-ink-muted font-mono">{{ project.deadline ?? '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
