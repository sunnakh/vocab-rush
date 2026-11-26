<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import { home, logout, plays } from '@/routes';
import { redirect as googleSignIn } from '@/routes/auth/google';
import { show as quizShow } from '@/routes/quizzes';
import { index as studio } from '@/routes/studio';

const page = usePage();
const user = computed(() => page.props.auth.user);
const search = computed(
    () => new URL(page.url, 'http://x').searchParams.get('search') ?? '',
);
</script>

<template>
    <div class="min-h-screen bg-background text-foreground">
        <header
            class="sticky top-0 z-10 flex h-14 items-center gap-4 border-b bg-background/90 px-4 backdrop-blur"
        >
            <Link :href="home.url()" class="text-lg font-bold tracking-tight"
                >Vocab Rush</Link
            >
            <form :action="home.url()" method="get" class="max-w-sm flex-1">
                <input
                    name="search"
                    type="search"
                    :value="search"
                    placeholder="Search quizzes"
                    class="h-9 w-full rounded-md border bg-transparent px-3 text-sm"
                />
            </form>
            <div class="ml-auto flex items-center gap-4 text-sm">
                <template v-if="user">
                    <Link :href="studio.url()" class="font-medium"
                        >Creator Studio</Link
                    >
                    <span class="flex items-center gap-2">
                        <img
                            v-if="user.avatar_url"
                            :src="user.avatar_url"
                            alt=""
                            class="size-7 rounded-full"
                            referrerpolicy="no-referrer"
                        />
                        <span class="hidden sm:inline">{{ user.name }}</span>
                    </span>
                    <Link
                        :href="logout.url()"
                        method="post"
                        as="button"
                        class="text-muted-foreground hover:text-foreground"
                        >Sign out</Link
                    >
                </template>
                <a
                    v-else
                    :href="googleSignIn.url()"
                    class="rounded-md bg-primary px-3 py-1.5 font-medium text-primary-foreground"
                    >Sign in with Google</a
                >
            </div>
        </header>

        <div class="mx-auto flex max-w-6xl gap-6 px-4 py-6">
            <aside class="hidden w-56 shrink-0 md:block">
                <div v-if="!user" class="rounded-xl border bg-card p-4 text-sm">
                    <p class="font-semibold">Sign in to track your progress</p>
                    <p class="mt-1 text-muted-foreground">
                        Your attempts and best results are saved once you sign
                        in.
                    </p>
                    <a
                        :href="googleSignIn.url()"
                        class="mt-3 inline-block font-medium underline"
                        >Sign in with Google</a
                    >
                </div>
                <nav v-else class="text-sm">
                    <p class="mb-2 font-semibold">Recent plays</p>
                    <p
                        v-if="page.props.recentPlays.length === 0"
                        class="text-muted-foreground"
                    >
                        Nothing yet.
                    </p>
                    <template
                        v-for="play in page.props.recentPlays"
                        :key="play.ulid"
                    >
                        <Link
                            v-if="play.available"
                            :href="quizShow.url(play.ulid)"
                            class="block truncate rounded px-2 py-1 hover:bg-accent"
                            >{{ play.passed ? '✓ ' : '' }}{{ play.title }}</Link
                        >
                        <span
                            v-else
                            class="block truncate px-2 py-1 text-muted-foreground"
                            >{{ play.title }} · Unavailable</span
                        >
                    </template>
                    <Link
                        v-if="page.props.recentPlays.length"
                        :href="plays.url()"
                        class="mt-2 block px-2 text-muted-foreground underline"
                        >Show all</Link
                    >
                </nav>
            </aside>

            <main class="min-w-0 flex-1">
                <slot />
            </main>
        </div>
        <Toaster />
    </div>
</template>
