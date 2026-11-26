<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import * as Studio from '@/actions/App/Http/Controllers/StudioController';
import ModeBadge from '@/components/game/ModeBadge.vue';
import type { QuizMode } from '@/types';

defineProps<{
    quiz: { ulid: string; title: string; mode: QuizMode };
    selfReported: boolean;
    totals: { runs: number; unique_players: number; pass_rate: number | null };
    questions: {
        prompt: string;
        answered: number;
        correct_rate: number | null;
        most_picked_wrong: string | null;
        avg_time_ms: number | null;
        wrong: number;
        timeouts: number;
        focus_lost: number;
    }[];
    players: {
        name: string;
        attempts: number;
        best_reached: number;
        first_passed_at: string | null;
    }[];
}>();

function percent(value: number | null): string {
    return value === null ? '—' : `${Math.round(value * 100)}%`;
}
</script>

<template>
    <Head :title="`Stats · ${quiz.title}`" />

    <div class="space-y-8">
        <div class="space-y-2">
            <Link
                :href="Studio.index.url()"
                class="text-sm text-muted-foreground"
                >← Creator Studio</Link
            >
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold">{{ quiz.title }}</h1>
                <ModeBadge :mode="quiz.mode" />
                <span
                    v-if="selfReported"
                    class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-300"
                    title="Casual answers are checked in the player's browser, so timings and timeouts are reported by the client."
                    >self-reported</span
                >
            </div>
            <p class="text-sm text-muted-foreground">
                Your own plays are not counted.
            </p>
        </div>

        <section class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border p-4">
                <p class="text-sm text-muted-foreground">Runs</p>
                <p class="text-3xl font-bold">{{ totals.runs }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-sm text-muted-foreground">Unique players</p>
                <p class="text-3xl font-bold">{{ totals.unique_players }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-sm text-muted-foreground">Pass rate</p>
                <p class="text-3xl font-bold">
                    {{ percent(totals.pass_rate) }}
                </p>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-semibold">Per question</h2>
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="p-3">Question</th>
                            <th class="p-3">Correct</th>
                            <th class="p-3">Most-picked wrong</th>
                            <th class="p-3">Avg time</th>
                            <th class="p-3">Wrong / timeout / tab left</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(q, i) in questions" :key="i">
                            <td class="p-3">{{ q.prompt }}</td>
                            <td class="p-3">
                                {{ percent(q.correct_rate) }}
                                <span class="text-muted-foreground"
                                    >({{ q.answered }})</span
                                >
                            </td>
                            <td class="p-3">
                                {{ q.most_picked_wrong ?? '—' }}
                            </td>
                            <td class="p-3">
                                {{
                                    q.avg_time_ms === null
                                        ? '—'
                                        : `${(q.avg_time_ms / 1000).toFixed(1)}s`
                                }}
                            </td>
                            <td class="p-3">
                                {{ q.wrong }} / {{ q.timeouts }} /
                                {{ q.focus_lost }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-semibold">Players</h2>
            <p
                v-if="players.length === 0"
                class="text-sm text-muted-foreground"
            >
                No plays yet.
            </p>
            <div v-else class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="p-3">Player</th>
                            <th class="p-3">Attempts</th>
                            <th class="p-3">Best</th>
                            <th class="p-3">First pass</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(player, i) in players" :key="i">
                            <td class="p-3">{{ player.name }}</td>
                            <td class="p-3">{{ player.attempts }}</td>
                            <td class="p-3">
                                {{ player.best_reached }}/{{ questions.length }}
                            </td>
                            <td class="p-3">
                                {{ player.first_passed_at ?? '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
