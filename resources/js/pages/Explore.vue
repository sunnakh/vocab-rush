<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import QuizCardItem from '@/components/game/QuizCardItem.vue';
import { home } from '@/routes';
import type { Paginated, QuizCard } from '@/types';

type Filters = { sort: string; mode: string | null; search: string };

const props = defineProps<{
    quizzes: Paginated<QuizCard>;
    filters: Filters;
}>();

const sorts = [
    ['popular', 'Popular'],
    ['played', 'Most played'],
    ['newest', 'Newest'],
] as const;

const modes = [
    [null, 'All'],
    ['strict', 'Strict'],
    ['casual', 'Casual'],
] as const;

function apply(change: Partial<Filters>): void {
    const next = { ...props.filters, ...change };

    router.get(
        home.url(),
        {
            sort: next.sort === 'popular' ? undefined : next.sort,
            mode: next.mode ?? undefined,
            search: next.search || undefined,
        },
        { preserveState: true },
    );
}
</script>

<template>
    <Head title="Explore" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">
                {{
                    filters.search
                        ? `Results for “${filters.search}”`
                        : 'Explore'
                }}
            </h1>
            <div class="flex flex-wrap gap-2 text-sm">
                <button
                    v-for="[value, label] in sorts"
                    :key="value"
                    type="button"
                    class="rounded-full border px-3 py-1"
                    :class="
                        filters.sort === value &&
                        'bg-primary text-primary-foreground'
                    "
                    @click="apply({ sort: value })"
                >
                    {{ label }}
                </button>
                <span class="mx-1 border-l" />
                <button
                    v-for="[value, label] in modes"
                    :key="label"
                    type="button"
                    class="rounded-full border px-3 py-1"
                    :class="
                        filters.mode === value &&
                        'bg-primary text-primary-foreground'
                    "
                    @click="apply({ mode: value })"
                >
                    {{ label }}
                </button>
            </div>
        </div>

        <p
            v-if="quizzes.data.length === 0"
            class="py-12 text-center text-muted-foreground"
        >
            No quizzes found.
        </p>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <QuizCardItem
                v-for="quiz in quizzes.data"
                :key="quiz.ulid"
                :quiz="quiz"
            />
        </div>

        <nav
            v-if="quizzes.last_page > 1"
            class="flex flex-wrap justify-center gap-1 text-sm"
        >
            <template v-for="link in quizzes.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="rounded px-3 py-1"
                    :class="
                        link.active
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-accent'
                    "
                    preserve-scroll
                    ><span v-html="link.label"
                /></Link>
            </template>
        </nav>
    </div>
</template>
