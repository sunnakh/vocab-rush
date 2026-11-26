<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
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

    <div class="space-y-6">
        <h1 class="text-2xl font-bold">My plays</h1>

        <p
            v-if="plays.length === 0"
            class="py-12 text-center text-muted-foreground"
        >
            You haven't played anything yet.
        </p>

        <ul v-else class="divide-y rounded-xl border">
            <li
                v-for="play in plays"
                :key="play.ulid"
                class="flex flex-wrap items-center gap-3 p-4"
            >
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ play.title }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <span
                            :class="
                                play.passed && 'font-semibold text-emerald-600'
                            "
                            >{{ play.passed ? 'Passed ✓' : 'Attempted' }}</span
                        >
                        · {{ play.attempts }} attempts · Best
                        {{ play.best_reached }}/{{ play.question_count }}
                        <template v-if="play.first_passed_at">
                            · First passed {{ play.first_passed_at }}</template
                        >
                    </p>
                </div>
                <Link
                    v-if="play.available"
                    :href="quizShow.url(play.ulid)"
                    class="rounded border px-3 py-1 text-sm"
                    >Play again</Link
                >
                <span v-else class="text-sm text-muted-foreground"
                    >Unavailable</span
                >
            </li>
        </ul>
    </div>
</template>
