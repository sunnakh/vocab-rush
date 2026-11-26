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
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Explore" />

    <div class="space-y-7">
        <header v-if="!filters.search" class="space-y-2">
            <h1 class="font-display text-4xl sm:text-[2.75rem]">
                Explore quizzes
            </h1>
            <p class="max-w-2xl text-lg text-muted-foreground">
                One word, four meanings, a few seconds. One wrong or slow answer
                ends the run.
            </p>
        </header>
        <header v-else class="space-y-2">
            <h1 class="font-display text-4xl">
                Results for “{{ filters.search }}”
            </h1>
            <Link
                :href="home.url()"
                class="inline-block text-sm font-semibold underline underline-offset-4"
                >Clear search</Link
            >
        </header>

        <div class="flex flex-wrap items-center gap-x-6 gap-y-3 text-sm">
            <div
                class="flex flex-wrap items-center gap-2"
                role="group"
                aria-label="Sort"
            >
                <span class="mr-1 text-muted-foreground">Sort</span>
                <button
                    v-for="[value, label] in sorts"
                    :key="value"
                    type="button"
                    class="h-10 rounded-full border-2 px-4 font-semibold"
                    :class="
                        filters.sort === value
                            ? 'border-foreground bg-foreground font-bold text-background'
                            : 'bg-card hover:border-foreground'
                    "
                    :aria-pressed="filters.sort === value"
                    @click="apply({ sort: value })"
                >
                    {{ label }}
                </button>
            </div>
            <div
                class="flex flex-wrap items-center gap-2"
                role="group"
                aria-label="Mode"
            >
                <span class="mr-1 text-muted-foreground">Mode</span>
                <button
                    v-for="[value, label] in modes"
                    :key="label"
                    type="button"
                    class="h-10 rounded-full border-2 px-4 font-semibold"
                    :class="
                        filters.mode === value
                            ? 'border-foreground bg-foreground font-bold text-background'
                            : 'bg-card hover:border-foreground'
                    "
                    :aria-pressed="filters.mode === value"
                    @click="apply({ mode: value })"
                >
                    {{ label }}
                </button>
            </div>
        </div>

        <div
            v-if="quizzes.data.length === 0"
            class="max-w-md rounded-2xl border-2 border-dashed p-8"
        >
            <p class="font-display text-2xl">No quizzes match</p>
            <p class="mt-2 text-muted-foreground">
                Try a shorter search or switch the mode back to All.
            </p>
        </div>

        <div
            v-else
            class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,20rem),1fr))] gap-4"
        >
            <QuizCardItem
                v-for="(quiz, i) in quizzes.data"
                :key="quiz.ulid"
                :quiz="quiz"
                :index="i"
            />
        </div>

        <nav
            v-if="quizzes.last_page > 1"
            class="flex flex-wrap items-center justify-center gap-2 text-[0.9375rem]"
            aria-label="Pages"
        >
            <template v-for="link in quizzes.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="grid h-11 min-w-11 place-items-center rounded-xl px-3 font-semibold"
                    :class="
                        link.active
                            ? 'bg-foreground font-bold text-background'
                            : 'border-2 hover:border-foreground'
                    "
                    :aria-current="link.active ? 'page' : undefined"
                    preserve-scroll
                    ><span v-html="link.label"
                /></Link>
            </template>
        </nav>
    </div>
</template>
