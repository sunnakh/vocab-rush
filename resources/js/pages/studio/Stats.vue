<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import * as Studio from '@/actions/App/Http/Controllers/StudioController';
import ModeBadge from '@/components/game/ModeBadge.vue';
import { formatDate } from '@/lib/utils';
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
    <Head :title="`${quiz.title} stats`" />

    <div class="space-y-10">
        <header class="space-y-3">
            <Link
                :href="Studio.index.url()"
                class="text-sm text-muted-foreground underline-offset-4 hover:underline"
                >Back to your quizzes</Link
            >
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-4xl">{{ quiz.title }}</h1>
                <ModeBadge :mode="quiz.mode" />
            </div>
            <p class="text-muted-foreground">
                Finished runs by other players. Your own plays aren't counted.
                <span v-if="selfReported" class="mt-2 chip font-semibold"
                    >Casual timings and timeouts are reported by the player's
                    browser.</span
                >
            </p>
        </header>

        <dl class="grid max-w-2xl grid-cols-3 gap-3">
            <div class="rounded-2xl border-2 bg-card px-5 py-4">
                <dt class="text-sm text-muted-foreground">Runs</dt>
                <dd class="mt-1 font-display text-3xl">
                    {{ totals.runs }}
                </dd>
            </div>
            <div class="rounded-2xl border-2 bg-card px-5 py-4">
                <dt class="text-sm text-muted-foreground">Players</dt>
                <dd class="mt-1 font-display text-3xl">
                    {{ totals.unique_players }}
                </dd>
            </div>
            <div class="rounded-2xl border-2 bg-card px-5 py-4">
                <dt class="text-sm text-muted-foreground">Pass rate</dt>
                <dd class="mt-1 font-display text-3xl">
                    {{ percent(totals.pass_rate) }}
                </dd>
            </div>
        </dl>

        <section class="space-y-3">
            <h2 class="font-display text-2xl">Each word</h2>
            <div class="overflow-x-auto rounded-2xl border-2 bg-card px-5">
                <table class="w-full text-left text-sm">
                    <thead class="text-muted-foreground">
                        <tr class="border-b-2">
                            <th class="py-3 pr-4 font-semibold">Word</th>
                            <th class="py-3 pr-4 font-semibold">Right</th>
                            <th class="py-3 pr-4 font-semibold">
                                Wrong answer picked most
                            </th>
                            <th class="py-3 pr-4 font-semibold">Avg time</th>
                            <th class="py-3 pr-4 font-semibold">
                                Runs ended here
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(q, i) in questions"
                            :key="i"
                            class="border-b last:border-0"
                        >
                            <td class="py-3 pr-4 font-display text-base">
                                {{ q.prompt }}
                            </td>
                            <td class="py-3 pr-4 tabular-nums">
                                {{ percent(q.correct_rate) }}
                                <span class="text-muted-foreground"
                                    >of {{ q.answered }}</span
                                >
                            </td>
                            <td class="py-3 pr-4">
                                {{ q.most_picked_wrong ?? 'None yet' }}
                            </td>
                            <td class="py-3 pr-4 tabular-nums">
                                {{
                                    q.avg_time_ms === null
                                        ? 'None yet'
                                        : `${(q.avg_time_ms / 1000).toFixed(1)} s`
                                }}
                            </td>
                            <td class="py-3 pr-4 tabular-nums">
                                <span :class="q.wrong > 0 && 'text-destructive'"
                                    >{{ q.wrong }} wrong</span
                                >, <span>{{ q.timeouts }} timed out</span>,
                                <span>{{ q.focus_lost }} left the tab</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-display text-2xl">Players</h2>
            <p v-if="players.length === 0" class="text-muted-foreground">
                Nobody has finished a run yet.
            </p>
            <div
                v-else
                class="overflow-x-auto rounded-2xl border-2 bg-card px-5"
            >
                <table class="w-full text-left text-sm">
                    <thead class="text-muted-foreground">
                        <tr class="border-b-2">
                            <th class="py-3 pr-4 font-semibold">Player</th>
                            <th class="py-3 pr-4 font-semibold">Attempts</th>
                            <th class="py-3 pr-4 font-semibold">Best</th>
                            <th class="py-3 pr-4 font-semibold">First pass</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(player, i) in players"
                            :key="i"
                            class="border-b last:border-0"
                        >
                            <td class="py-3 pr-4 font-medium">
                                {{ player.name }}
                            </td>
                            <td class="py-3 pr-4 tabular-nums">
                                {{ player.attempts }}
                            </td>
                            <td class="py-3 pr-4 tabular-nums">
                                {{ player.best_reached }} of
                                {{ questions.length }}
                            </td>
                            <td class="py-3 pr-4 tabular-nums">
                                {{
                                    player.first_passed_at
                                        ? formatDate(player.first_passed_at)
                                        : 'Not yet'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
