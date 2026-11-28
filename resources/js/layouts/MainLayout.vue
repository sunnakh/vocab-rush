<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import BestBar from '@/components/game/BestBar.vue';
import KeyMark from '@/components/game/KeyMark.vue';
import SiteFooter from '@/components/layout/SiteFooter.vue';
import ThemeToggle from '@/components/layout/ThemeToggle.vue';
import { Toaster } from '@/components/ui/sonner';
import { gameFocus } from '@/composables/useGameFocus';
import { home, logout, plays, settings } from '@/routes';
import { redirect as googleSignIn } from '@/routes/auth/google';
import { show as quizShow } from '@/routes/quizzes';
import { index as studio } from '@/routes/studio';

const page = usePage();
const user = computed(() => page.props.auth.user);
const initials = computed(() =>
    (user.value?.name ?? '')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase(),
);
const params = computed(() => new URL(page.url, 'http://x').searchParams);
const search = computed(() => params.value.get('search') ?? '');

// Search runs as you type. While the box has focus, the answers to its own
// searches leave its text alone, so a slow response can't overwrite letters
// typed after the request went out. Any other page change (Back, a link) syncs it.
const query = ref(search.value);
const typing = ref(false);
const sent = new Set<string>();

watch(search, (value) => {
    if (sent.delete(value) && typing.value) {
        return;
    }

    query.value = value;
});

function runSearch(): void {
    const term = query.value.trim();
    const onExplore = page.component === 'Explore';

    if (term === search.value || (!term && !onExplore)) {
        return;
    }

    sent.add(term);

    // On Explore, keep the chosen sort and mode; start again from page 1.
    router.get(
        home.url(),
        {
            sort: onExplore
                ? (params.value.get('sort') ?? undefined)
                : undefined,
            mode: onExplore
                ? (params.value.get('mode') ?? undefined)
                : undefined,
            search: term || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: onExplore },
    );
}

const searchSoon = useDebounceFn(runSearch, 300);
</script>

<template>
    <div class="min-h-screen bg-background text-foreground">
        <header class="sticky top-0 z-20 border-b bg-card">
            <div
                class="mx-auto flex h-[4.5rem] max-w-7xl items-center gap-3 px-4 sm:gap-6 sm:px-8"
            >
                <Link
                    :href="home.url()"
                    class="flex items-center gap-2.5 rounded-md"
                >
                    <KeyMark />
                    <!-- On phones a signed-in header keeps only the mark, to fit the account controls. -->
                    <span
                        class="font-display text-xl whitespace-nowrap sm:text-[1.4rem]"
                        :class="user && 'max-sm:sr-only'"
                        >Vocab Rush</span
                    >
                </Link>
                <form
                    :action="home.url()"
                    method="get"
                    role="search"
                    @submit.prevent="runSearch"
                    class="relative hidden max-w-md flex-1 sm:block"
                >
                    <label class="sr-only" for="site-search"
                        >Search quizzes</label
                    >
                    <svg
                        aria-hidden="true"
                        class="pointer-events-none absolute top-1/2 left-3.5 size-[1.125rem] -translate-y-1/2 text-muted-foreground"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    >
                        <circle cx="11" cy="11" r="7" />
                        <path d="M20 20l-3.5-3.5" />
                    </svg>
                    <input
                        id="site-search"
                        name="search"
                        type="search"
                        v-model="query"
                        @input="searchSoon"
                        @focus="typing = true"
                        @blur="typing = false"
                        placeholder="Search quizzes"
                        class="h-11 field bg-background pl-10"
                    />
                </form>
                <nav class="ml-auto flex items-center gap-2 text-sm sm:gap-3">
                    <ThemeToggle />
                    <template v-if="user">
                        <Link :href="studio.url()" class="btn"
                            ><span class="sm:hidden">Studio</span
                            ><span class="hidden sm:inline"
                                >Creator Studio</span
                            ></Link
                        >
                        <Link
                            :href="settings.url()"
                            class="shrink-0 rounded-full"
                            :aria-label="`Settings for ${user.name}`"
                            :title="`Settings for ${user.name}`"
                        >
                            <img
                                v-if="user.avatar_url"
                                :src="user.avatar_url"
                                alt=""
                                class="size-10 rounded-full"
                                referrerpolicy="no-referrer"
                            />
                            <span
                                v-else
                                class="grid size-10 place-items-center rounded-full bg-key-d font-display text-sm text-white"
                                >{{ initials }}</span
                            >
                        </Link>
                        <Link
                            :href="logout.url()"
                            method="post"
                            as="button"
                            class="font-medium whitespace-nowrap text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                            >Sign out</Link
                        >
                    </template>
                    <a
                        v-else
                        :href="googleSignIn.url()"
                        class="btn border-foreground whitespace-nowrap max-sm:px-3"
                    >
                        <svg
                            aria-hidden="true"
                            class="size-[1.125rem] max-[359px]:hidden"
                            viewBox="0 0 24 24"
                        >
                            <path
                                fill="#4285F4"
                                d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5a5.6 5.6 0 01-2.4 3.6v3h3.9c2.2-2.1 3.5-5.1 3.5-8.8z"
                            />
                            <path
                                fill="#34A853"
                                d="M12 24c3.2 0 6-1.1 8-2.9l-3.9-3c-1.1.7-2.5 1.2-4.1 1.2-3.1 0-5.8-2.1-6.7-5H1.3v3.1A12 12 0 0012 24z"
                            />
                            <path
                                fill="#FBBC05"
                                d="M5.3 14.3a7.2 7.2 0 010-4.6V6.6H1.3a12 12 0 000 10.8z"
                            />
                            <path
                                fill="#EA4335"
                                d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4A12 12 0 001.3 6.6l4 3.1c.9-2.8 3.6-4.9 6.7-4.9z"
                            />
                        </svg>
                        <span class="hidden sm:inline"
                            >Sign in with Google</span
                        >
                        <span class="sm:hidden">Sign in</span>
                    </a>
                </nav>
            </div>
            <form
                :action="home.url()"
                method="get"
                role="search"
                class="mx-auto max-w-7xl px-4 pb-3 sm:hidden"
                @submit.prevent="runSearch"
            >
                <label class="sr-only" for="site-search-mobile"
                    >Search quizzes</label
                >
                <input
                    id="site-search-mobile"
                    name="search"
                    type="search"
                    v-model="query"
                    @input="searchSoon"
                    @focus="typing = true"
                    @blur="typing = false"
                    placeholder="Search quizzes"
                    class="h-12 field bg-background"
                />
            </form>
        </header>

        <div class="mx-auto flex max-w-7xl gap-10 px-4 py-8 sm:px-8">
            <aside
                v-if="user && !gameFocus"
                class="hidden w-60 shrink-0 md:block"
            >
                <nav aria-label="Recent plays" class="space-y-3">
                    <p class="font-display text-lg">Recent plays</p>
                    <p
                        v-if="page.props.recentPlays.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Quizzes you play show up here.
                    </p>
                    <ul v-else class="space-y-1 text-sm">
                        <li
                            v-for="play in page.props.recentPlays"
                            :key="play.ulid"
                        >
                            <Link
                                v-if="play.available"
                                :href="quizShow.url(play.ulid)"
                                class="flex flex-col gap-1.5 rounded-lg px-2 py-2 hover:bg-muted"
                            >
                                <span class="flex items-center gap-2">
                                    <span class="truncate font-medium">{{
                                        play.title
                                    }}</span>
                                    <svg
                                        v-if="play.passed"
                                        class="size-4 shrink-0 text-success"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        role="img"
                                        aria-label="Passed"
                                    >
                                        <path d="M5 12.5l4.5 4.5L19 7.5" />
                                    </svg>
                                </span>
                                <span class="flex items-center gap-2">
                                    <BestBar
                                        :reached="play.best_reached"
                                        :total="play.question_count"
                                        small
                                    />
                                    <span
                                        class="shrink-0 text-xs text-muted-foreground tabular-nums"
                                        >{{ play.best_reached }} of
                                        {{ play.question_count }}</span
                                    >
                                </span>
                            </Link>
                            <span
                                v-else
                                class="block px-2 py-2 text-muted-foreground"
                                :title="`${play.title} is no longer available`"
                            >
                                <span class="block truncate line-through">{{
                                    play.title
                                }}</span>
                                <span class="sr-only">(unavailable)</span>
                            </span>
                        </li>
                    </ul>
                    <Link
                        :href="plays.url()"
                        class="inline-block px-2 text-sm font-semibold underline underline-offset-4"
                        >Show all</Link
                    >
                </nav>
            </aside>

            <main class="min-w-0 flex-1">
                <slot />
            </main>
        </div>
        <SiteFooter v-if="!gameFocus" />
        <Toaster />
    </div>
</template>
