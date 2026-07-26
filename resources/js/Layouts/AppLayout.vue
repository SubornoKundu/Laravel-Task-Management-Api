<script setup>
import { computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';

defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const navItems = [
    { label: 'Dashboard', href: '/dashboard', icon: 'grid' },
    { label: 'Teams', href: '/teams', icon: 'users' },
    { label: 'Projects', href: '/projects', icon: 'layers' },
];

function isActive(href) {
    return page.url === href || page.url.startsWith(href + '/');
}

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen flex bg-canvas text-ink font-sans">
        <aside class="w-60 shrink-0 border-r border-border bg-surface flex flex-col">
            <div class="h-16 flex items-center gap-2.5 px-5 border-b border-border">
                <div class="w-7 h-7 rounded-md bg-amber grid place-items-center font-display font-bold text-canvas text-sm">
                    W
                </div>
                <span class="font-display font-semibold tracking-tight">Waypoint</span>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                    :class="
                        isActive(item.href)
                            ? 'bg-surface-raised text-ink'
                            : 'text-ink-muted hover:text-ink hover:bg-surface-raised'
                    "
                >
                    <Icon :name="item.icon" :size="18" />
                    {{ item.label }}
                </Link>
            </nav>

            <div class="border-t border-border p-3">
                <div class="flex items-center gap-2.5 px-2 py-2">
                    <Avatar :name="user?.name ?? '?'" size="md" />
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium truncate leading-tight">{{ user?.name }}</p>
                        <p class="text-xs text-ink-faint truncate capitalize leading-tight">{{ user?.role }}</p>
                    </div>
                    <button
                        title="Log out"
                        class="shrink-0 text-ink-faint hover:text-rose p-1.5 rounded-md hover:bg-rose-soft transition-colors"
                        @click="logout"
                    >
                        <Icon name="logout" :size="16" />
                    </button>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header
                v-if="title"
                class="h-16 shrink-0 flex items-center px-8 border-b border-border"
            >
                <h1 class="font-display text-lg font-semibold">{{ title }}</h1>
                <div class="ml-auto flex items-center gap-3">
                    <slot name="actions" />
                </div>
            </header>

            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 -translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
            >
                <div
                    v-if="flashSuccess"
                    :key="flashSuccess"
                    class="mx-8 mt-4 flex items-center gap-2 px-4 py-2.5 rounded-lg bg-teal-soft text-teal text-sm font-medium"
                >
                    <Icon name="check" :size="16" />
                    {{ flashSuccess }}
                </div>
            </Transition>
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 -translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
            >
                <div
                    v-if="flashError"
                    :key="flashError"
                    class="mx-8 mt-4 flex items-center gap-2 px-4 py-2.5 rounded-lg bg-rose-soft text-rose text-sm font-medium"
                >
                    <Icon name="alert-circle" :size="16" />
                    {{ flashError }}
                </div>
            </Transition>

            <main class="flex-1 overflow-y-auto p-8">
                <slot />
            </main>
        </div>
    </div>
</template>
