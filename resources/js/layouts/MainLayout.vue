<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import { home, logout } from '@/routes';
import { redirect as googleSignIn } from '@/routes/auth/google';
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

        <div class="mx-auto max-w-6xl px-4 py-6">
            <main class="min-w-0">
                <slot />
            </main>
        </div>
        <Toaster />
    </div>
</template>
