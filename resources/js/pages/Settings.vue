<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { useSounds } from '@/composables/useSounds';
import { logout } from '@/routes';
import type { Appearance } from '@/types';

const user = computed(() => usePage().props.auth.user!);
const initials = computed(() =>
    user.value.name
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase(),
);

const { appearance, updateAppearance } = useAppearance();
const sounds = useSounds();

const THEMES: { value: Appearance; label: string }[] = [
    { value: 'system', label: 'System' },
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
];

const pill =
    'flex h-10 cursor-pointer items-center rounded-full border-2 bg-card px-4 font-semibold hover:border-foreground has-[:checked]:border-foreground has-[:checked]:bg-foreground has-[:checked]:text-background has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-foreground';

function setSound(on: boolean): void {
    if (sounds.muted.value === on) {
        sounds.toggleMute();
    }
}
</script>

<template>
    <Head title="Settings" />

    <div class="max-w-2xl space-y-10">
        <h1 class="font-display text-4xl">Settings</h1>

        <section aria-labelledby="account-title" class="space-y-4">
            <h2 id="account-title" class="font-display text-2xl">Account</h2>
            <div class="flex flex-wrap items-center gap-4">
                <img
                    v-if="user.avatar_url"
                    :src="user.avatar_url"
                    alt=""
                    class="size-14 rounded-full"
                    referrerpolicy="no-referrer"
                />
                <span
                    v-else
                    class="grid size-14 place-items-center rounded-full bg-key-d font-display text-lg text-white"
                    aria-hidden="true"
                    >{{ initials }}</span
                >
                <div class="min-w-0 flex-1">
                    <p class="font-display text-xl">{{ user.name }}</p>
                    <p class="text-sm text-muted-foreground">
                        Signed in with Google. Your name and photo update from
                        Google each time you sign in.
                    </p>
                </div>
                <Link :href="logout.url()" method="post" as="button" class="btn"
                    >Sign out</Link
                >
            </div>
        </section>

        <fieldset class="space-y-4">
            <legend class="font-display text-2xl">Theme</legend>
            <p class="text-sm text-muted-foreground">
                System follows your device. Saved in this browser.
            </p>
            <div class="flex flex-wrap gap-2 text-sm">
                <label v-for="theme in THEMES" :key="theme.value" :class="pill">
                    <input
                        type="radio"
                        name="theme"
                        class="sr-only"
                        :value="theme.value"
                        :checked="appearance === theme.value"
                        @change="updateAppearance(theme.value)"
                    />
                    {{ theme.label }}
                </label>
            </div>
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="font-display text-2xl">Sound</legend>
            <p class="text-sm text-muted-foreground">
                The game loop, win and fail sounds during a run. Saved in this
                browser, and the same as the sound button on a quiz.
            </p>
            <div class="flex flex-wrap gap-2 text-sm">
                <label :class="pill">
                    <input
                        type="radio"
                        name="sound"
                        class="sr-only"
                        :checked="!sounds.muted.value"
                        @change="setSound(true)"
                    />
                    On
                </label>
                <label :class="pill">
                    <input
                        type="radio"
                        name="sound"
                        class="sr-only"
                        :checked="sounds.muted.value"
                        @change="setSound(false)"
                    />
                    Off
                </label>
            </div>
        </fieldset>
    </div>
</template>
