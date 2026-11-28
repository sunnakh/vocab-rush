<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { count } from '@/lib/utils';
import { redirect as googleSignIn } from '@/routes/auth/google';
import { index as studio } from '@/routes/studio';
import { create as newQuiz } from '@/routes/studio/quizzes';

/** Totals for the viewer's own quizzes; set only when they have made one. */
defineProps<{ stats?: { published: number; plays: number } | null }>();

const page = usePage();
const signedIn = computed(() => page.props.auth.user !== null);
</script>

<template>
    <section
        aria-labelledby="create-title"
        class="flex flex-wrap items-center justify-between gap-6 rounded-3xl bg-key-d px-6 py-8 text-white sm:px-10"
    >
        <div v-if="stats" class="max-w-xl space-y-2">
            <h2 id="create-title" class="font-display text-3xl">
                Your quizzes
            </h2>
            <p class="text-white/85 tabular-nums">
                {{ stats.published }} published, played
                {{ count(stats.plays, 'time') }} so far. See which word stops
                most players in Creator Studio.
            </p>
        </div>
        <div v-else class="max-w-xl space-y-2">
            <h2 id="create-title" class="font-display text-3xl">
                Make your own quiz
            </h2>
            <p class="text-white/85">
                Write 5 to 15 words, publish it on Explore or share it by link,
                and see which word stops most players.
            </p>
        </div>
        <Link
            v-if="stats"
            :href="studio.url()"
            class="btn h-12 border-white bg-white px-6 font-extrabold text-[#17151f] hover:border-white focus-visible:outline-white"
            >Open Creator Studio</Link
        >
        <Link
            v-else-if="signedIn"
            :href="newQuiz.url()"
            class="btn h-12 border-white bg-white px-6 font-extrabold text-[#17151f] hover:border-white focus-visible:outline-white"
            >Create a quiz</Link
        >
        <a
            v-else
            :href="googleSignIn.url()"
            class="btn h-12 border-white bg-white px-6 font-extrabold text-[#17151f] hover:border-white focus-visible:outline-white"
            >Sign in to create</a
        >
    </section>
</template>
