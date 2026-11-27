<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { home, plays } from '@/routes';
import { redirect as googleSignIn } from '@/routes/auth/google';
import { index as studio } from '@/routes/studio';

const page = usePage();
const user = computed(() => page.props.auth.user);
const year = new Date().getFullYear();

// The wordmark's letters take the four key colours in W, A, S, D order; the space is skipped.
const KEY_COLOURS = ['text-key-w', 'text-key-a', 'text-key-s', 'text-key-d'];
let letterIndex = 0;
const WORDMARK = [...'vocab rush'].map((char) => ({
    char,
    colour: char === ' ' ? '' : KEY_COLOURS[letterIndex++ % KEY_COLOURS.length],
}));
</script>

<template>
    <footer class="mx-auto max-w-7xl px-4 pt-10 pb-6 sm:px-8">
        <div
            class="overflow-hidden rounded-3xl border-2 bg-card px-6 pt-8 sm:px-10"
        >
            <div
                class="flex flex-wrap items-start justify-between gap-x-10 gap-y-4"
            >
                <p class="max-w-xs text-sm text-muted-foreground">
                    Timed vocabulary quizzes. One wrong answer ends the run.
                </p>
                <nav
                    aria-label="Footer"
                    class="flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold"
                >
                    <Link :href="home.url()" class="hover:underline"
                        >Explore</Link
                    >
                    <template v-if="user">
                        <Link :href="plays.url()" class="hover:underline"
                            >My plays</Link
                        >
                        <Link :href="studio.url()" class="hover:underline"
                            >Creator Studio</Link
                        >
                    </template>
                    <a v-else :href="googleSignIn.url()" class="hover:underline"
                        >Sign in with Google</a
                    >
                </nav>
            </div>

            <!-- The wordmark: one key colour per letter, with the four key squares as its full stop. -->
            <p
                class="mt-10 flex items-end pb-6 font-display text-[clamp(3rem,13.2vw,11.75rem)] leading-[0.85] tracking-[-0.05em] whitespace-nowrap select-none sm:pb-8"
                aria-hidden="true"
            >
                <span
                    v-for="(letter, i) in WORDMARK"
                    :key="i"
                    :class="letter.colour"
                    >{{ letter.char === ' ' ? '\u00a0' : letter.char }}</span
                ><svg
                    class="mb-[0.05em] ml-[0.06em] h-[0.26em] w-[0.39em] shrink-0"
                    viewBox="0 0 30 20"
                >
                    <rect
                        x="10.5"
                        y="0"
                        width="9"
                        height="9"
                        rx="2"
                        fill="var(--key-w)"
                    />
                    <rect
                        x="0"
                        y="11"
                        width="9"
                        height="9"
                        rx="2"
                        fill="var(--key-a)"
                    />
                    <rect
                        x="10.5"
                        y="11"
                        width="9"
                        height="9"
                        rx="2"
                        fill="var(--key-s)"
                    />
                    <rect
                        x="21"
                        y="11"
                        width="9"
                        height="9"
                        rx="2"
                        fill="var(--key-d)"
                    />
                </svg>
            </p>
        </div>
        <p class="mt-4 px-2 text-xs text-muted-foreground">
            © {{ year }} Vocab Rush
        </p>
    </footer>
</template>
