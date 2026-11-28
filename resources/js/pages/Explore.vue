<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import QuizCardItem from '@/components/game/QuizCardItem.vue';
import CreatorCallout from '@/components/landing/CreatorCallout.vue';
import HeroDemo from '@/components/landing/HeroDemo.vue';
import HowItWorks from '@/components/landing/HowItWorks.vue';
import WelcomePanel from '@/components/landing/WelcomePanel.vue';
import { computed } from 'vue';
import { home } from '@/routes';
import { show as quizShow } from '@/routes/quizzes';
import type { Paginated, PlayerHome, QuizCard } from '@/types';

type Filters = { sort: string; mode: string | null; search: string };

const props = defineProps<{
    quizzes: Paginated<QuizCard>;
    filters: Filters;
    /** The quiz behind "Try a quiz"; null when no listed Strict quiz is published. */
    featured: { ulid: string; title: string } | null;
    /** Signed-in players get their own panel instead of the guest hero. */
    player: PlayerHome | null;
}>();

// The landing hero sits on the first page of the default view only; search results stay focused.
const showHero = computed(
    () => !props.filters.search && props.quizzes.current_page === 1,
);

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
        <WelcomePanel v-if="showHero && player" :home="player" />
        <section
            v-else-if="showHero"
            aria-labelledby="hero-title"
            class="flex items-center gap-10 rounded-3xl bg-[#17151f] px-5 py-6 text-[#f4f2fa] sm:px-10 sm:py-9 dark:border-2 dark:border-border"
        >
            <div class="max-w-xl space-y-3 sm:space-y-4">
                <h1 id="hero-title" class="font-display text-3xl sm:text-5xl">
                    One wrong answer ends the run.
                </h1>
                <p class="text-[#c9c5d6] sm:text-lg">
                    Pick the meaning of each word before its timer runs out. No
                    account needed to play; sign in only to keep your scores.
                </p>
                <div
                    v-if="featured"
                    class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-1"
                >
                    <Link
                        :href="quizShow.url(featured.ulid)"
                        class="btn h-13 border-white bg-white px-6 text-lg font-extrabold text-[#17151f] hover:border-white focus-visible:outline-white"
                        >Try a quiz</Link
                    >
                    <span class="text-sm text-[#c9c5d6]"
                        >Starts with {{ featured.title }}</span
                    >
                </div>
            </div>
            <HeroDemo class="ml-auto hidden xl:flex" />
        </section>

        <header v-if="!filters.search" class="space-y-2">
            <component
                :is="showHero ? 'h2' : 'h1'"
                class="font-display text-3xl sm:text-4xl"
            >
                Explore quizzes
            </component>
            <p v-if="!showHero" class="max-w-2xl text-lg text-muted-foreground">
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

        <template v-if="showHero">
            <!-- Players who have finished a run already know how it works. -->
            <HowItWorks v-if="!player?.record.played" class="pt-6" />
            <CreatorCallout :stats="player?.creator" />
        </template>
    </div>
</template>
