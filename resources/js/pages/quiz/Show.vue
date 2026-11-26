<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ModeBadge from '@/components/game/ModeBadge.vue';

type Quiz = {
    ulid: string;
    title: string;
    description: string | null;
    mode: 'strict' | 'casual';
    status: string;
    seconds_per_question: number;
    question_count: number;
    upvotes_count: number;
    runs_count: number;
    creator: { name: string; avatar_url: string | null };
};

defineProps<{
    quiz: Quiz;
    stats: { pass_rate: number; avg_reached: number } | null;
    myStats: { attempts: number; best_reached: number; passed: boolean } | null;
    isCreator: boolean;
}>();

function percent(value: number): string {
    return `${Math.round(value * 100)}%`;
}
</script>

<template>
    <Head :title="quiz.title" />

    <section class="space-y-6">
        <div class="space-y-3">
            <div class="flex items-center gap-2">
                <ModeBadge :mode="quiz.mode" />
                <span
                    v-if="quiz.status !== 'published'"
                    class="rounded-full bg-muted px-2 py-0.5 text-xs"
                    >{{ quiz.status }} · test play</span
                >
            </div>
            <h1 class="text-3xl font-bold tracking-tight">{{ quiz.title }}</h1>
            <p v-if="quiz.description" class="text-muted-foreground">
                {{ quiz.description }}
            </p>
            <div class="flex items-center gap-2 text-sm">
                <img
                    v-if="quiz.creator.avatar_url"
                    :src="quiz.creator.avatar_url"
                    alt=""
                    class="size-6 rounded-full"
                    referrerpolicy="no-referrer"
                />
                <span>{{ quiz.creator.name }}</span>
            </div>
            <p class="text-sm text-muted-foreground">
                {{ quiz.question_count }} questions ·
                {{ quiz.seconds_per_question }}s per question ·
                {{ quiz.upvotes_count }} upvotes · {{ quiz.runs_count }} plays
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm font-semibold">General stats</p>
                <p v-if="stats" class="mt-2 text-sm">
                    Pass rate {{ percent(stats.pass_rate) }} · Avg reached
                    {{ stats.avg_reached.toFixed(1) }}/{{ quiz.question_count }}
                </p>
                <p v-else class="mt-2 text-sm text-muted-foreground">
                    Not enough plays yet
                </p>
            </div>
            <div v-if="myStats" class="rounded-xl border bg-card p-4">
                <p class="text-sm font-semibold">Your stats</p>
                <p class="mt-2 text-sm">
                    {{ myStats.attempts }} attempts · Best
                    {{ myStats.best_reached }}/{{ quiz.question_count }} ·
                    {{ myStats.passed ? 'Passed ✓' : 'Not passed yet' }}
                </p>
            </div>
        </div>
    </section>
</template>
