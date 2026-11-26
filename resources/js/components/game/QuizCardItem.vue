<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ModeBadge from '@/components/game/ModeBadge.vue';
import { show } from '@/routes/quizzes';
import type { QuizCard } from '@/types';

defineProps<{ quiz: QuizCard }>();
</script>

<template>
    <Link
        :href="show.url(quiz.ulid)"
        class="flex flex-col gap-3 rounded-xl border bg-card p-4 transition hover:border-primary/60"
    >
        <div class="flex items-start justify-between gap-2">
            <h3 class="font-semibold">{{ quiz.title }}</h3>
            <ModeBadge :mode="quiz.mode" />
        </div>
        <div class="flex items-center gap-2 text-sm text-muted-foreground">
            <img
                v-if="quiz.creator.avatar_url"
                :src="quiz.creator.avatar_url"
                alt=""
                class="size-5 rounded-full"
                referrerpolicy="no-referrer"
            />
            {{ quiz.creator.name }}
        </div>
        <p class="mt-auto text-xs text-muted-foreground">
            {{ quiz.question_count }} questions ·
            {{ quiz.seconds_per_question }}s each · ▲ {{ quiz.upvotes_count }} ·
            {{ quiz.runs_count }} plays
        </p>
    </Link>
</template>
