<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { count, formatDate } from '@/lib/utils';
import { show as quizShow } from '@/routes/quizzes';

defineProps<{
    plays: {
        ulid: string;
        title: string;
        available: boolean;
        question_count: number;
        attempts: number;
        best_reached: number;
        passed: boolean;
        first_passed_at: string | null;
    }[];
}>();
</script>

<template>
    <Head title="My plays" />

    <div class="space-y-8">
        <header>
            <h1 class="font-display text-4xl">My plays</h1>
            <p class="mt-1 text-muted-foreground">
                Every quiz you've played, most recent first.
            </p>
        </header>

        <div
            v-if="plays.length === 0"
            class="max-w-md rounded-2xl border-2 border-dashed p-8"
        >
            <p class="font-display text-2xl">Nothing played yet</p>
            <p class="mt-2 text-muted-foreground">
                Pick any quiz on Explore. Your best run is saved here.
            </p>
        </div>

        <ul v-else class="space-y-3">
            <li
                v-for="play in plays"
                :key="play.ulid"
                class="flex flex-col gap-4 rounded-2xl border-2 bg-card p-5 sm:flex-row sm:items-center sm:gap-6"
            >
                <div class="min-w-0 space-y-1 sm:flex-1">
                    <p
                        class="font-display text-xl"
                        :class="!play.available && 'text-muted-foreground'"
                    >
                        {{ play.title }}
                    </p>
                    <p class="flex flex-wrap items-center gap-1.5 text-sm">
                        <span
                            class="chip font-bold"
                            :class="play.passed && 'bg-success text-background'"
                            >{{
                                play.passed ? 'Passed' : 'Not passed yet'
                            }}</span
                        >
                        <span class="chip"
                            >Best {{ play.best_reached }} of
                            {{ play.question_count }}</span
                        >
                        <span class="chip">{{
                            count(play.attempts, 'attempt')
                        }}</span>
                        <span v-if="play.first_passed_at" class="chip"
                            >First passed
                            {{ formatDate(play.first_passed_at) }}</span
                        >
                    </p>
                </div>
                <Link
                    v-if="play.available"
                    :href="quizShow.url(play.ulid)"
                    class="btn self-start text-sm sm:self-auto"
                    >Play again</Link
                >
                <span v-else class="text-sm text-muted-foreground"
                    >No longer available</span
                >
            </li>
        </ul>
    </div>
</template>
