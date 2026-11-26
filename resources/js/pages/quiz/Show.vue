<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useEventListener, useMediaQuery } from '@vueuse/core';
import { computed, watch } from 'vue';
import Confetti from '@/components/game/Confetti.vue';
import GameBoard from '@/components/game/GameBoard.vue';
import ModeBadge from '@/components/game/ModeBadge.vue';
import QuizCardItem from '@/components/game/QuizCardItem.vue';
import { useGame } from '@/composables/useGame';
import { useSounds } from '@/composables/useSounds';
import { redirect as googleSignIn } from '@/routes/auth/google';
import { vote } from '@/routes/quizzes';
import { index as studio } from '@/routes/studio';
import type { QuizCard, QuizMode } from '@/types';

type Quiz = {
    ulid: string;
    title: string;
    description: string | null;
    mode: QuizMode;
    is_listed: boolean;
    status: string;
    seconds_per_question: number;
    question_count: number;
    upvotes_count: number;
    runs_count: number;
    creator: { name: string; avatar_url: string | null };
};

const props = defineProps<{
    quiz: Quiz;
    stats: { pass_rate: number; avg_reached: number } | null;
    myStats: { attempts: number; best_reached: number; passed: boolean } | null;
    isCreator: boolean;
    canVote: boolean;
    hasVoted: boolean;
    suggestions: QuizCard[];
}>();

const page = usePage();
const signedIn = computed(() => page.props.auth.user !== null);

const game = useGame(props.quiz.ulid, props.quiz.mode);
const {
    phase,
    countdown,
    question,
    total,
    seconds,
    remainingMs,
    picked,
    result,
} = game;
const sounds = useSounds();

const desktop = useMediaQuery('(hover: hover) and (pointer: fine)');
const inGame = computed(() => phase.value !== 'idle');
const passed = computed(() => result.value?.result === 'passed');

const failureLabel = computed(() => {
    switch (result.value?.reason) {
        case 'timeout':
            return "Time's up";
        case 'focus_lost':
            return 'Tab left';
        default:
            return null;
    }
});

useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    if (event.repeat || event.metaKey || event.ctrlKey || event.altKey) {
        return;
    }

    if (
        event.key === 'Enter' &&
        (phase.value === 'idle' || phase.value === 'result')
    ) {
        event.preventDefault();
        void game.start();

        return;
    }

    // W / A / S / D on desktop only; touch layouts have no hotkeys.
    const slot = ['w', 'a', 's', 'd'].indexOf(event.key.toLowerCase());

    if (desktop.value && slot !== -1) {
        game.choose(slot);
    }
});

watch(phase, (now, before) => {
    if (now === 'countdown') {
        sounds.startLoop();
    }

    if (now === 'result') {
        sounds.stopLoop();

        if (result.value?.result === 'passed') {
            sounds.playWin();
        } else if (result.value?.result === 'failed') {
            sounds.playFail();
        }

        // Refresh plays and personal stats once a run ends.
        router.reload({ only: ['quiz', 'stats', 'myStats'] });
    }

    if (now === 'idle' && before !== 'idle') {
        sounds.stopLoop();
    }
});

function toggleVote(): void {
    router.post(
        vote.url(props.quiz.ulid),
        {},
        { preserveScroll: true, only: ['quiz', 'hasVoted'] },
    );
}

function percent(value: number): string {
    return `${Math.round(value * 100)}%`;
}
</script>

<template>
    <Head :title="quiz.title" />

    <section v-if="!inGame" class="space-y-6">
        <div class="space-y-3">
            <div class="flex items-center gap-2">
                <ModeBadge :mode="quiz.mode" />
                <span
                    v-if="quiz.status !== 'published'"
                    class="rounded-full bg-muted px-2 py-0.5 text-xs"
                    >{{ quiz.status }} · test play</span
                >
                <span
                    v-else-if="!quiz.is_listed"
                    class="rounded-full bg-muted px-2 py-0.5 text-xs"
                    >Unlisted</span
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
                <Link
                    v-if="isCreator"
                    :href="studio.url()"
                    class="text-muted-foreground underline"
                    >Your quiz · Studio</Link
                >
            </div>
            <div
                class="flex flex-wrap items-center gap-3 text-sm text-muted-foreground"
            >
                <span>{{ quiz.question_count }} questions</span>
                <span>{{ quiz.seconds_per_question }}s per question</span>
                <span>{{ quiz.runs_count }} plays</span>
                <template v-if="canVote">
                    <button
                        v-if="signedIn"
                        type="button"
                        class="rounded-full border px-3 py-1 font-medium"
                        :class="
                            hasVoted &&
                            'border-primary bg-primary text-primary-foreground'
                        "
                        :aria-pressed="hasVoted"
                        @click="toggleVote"
                    >
                        ▲ {{ quiz.upvotes_count }}
                    </button>
                    <a
                        v-else
                        :href="googleSignIn.url()"
                        class="rounded-full border px-3 py-1 font-medium"
                        title="Sign in with Google to vote"
                        >▲ {{ quiz.upvotes_count }}</a
                    >
                </template>
                <span v-else>▲ {{ quiz.upvotes_count }}</span>
            </div>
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

        <div class="flex flex-col items-center gap-2 py-6">
            <button
                type="button"
                class="rounded-2xl bg-primary px-12 py-5 text-2xl font-bold text-primary-foreground shadow-lg transition hover:scale-105"
                @click="game.start()"
            >
                Start
            </button>
            <p v-if="desktop" class="text-xs text-muted-foreground">
                or press Enter · answer with W A S D
            </p>
            <p v-if="game.error.value" class="text-sm text-rose-600">
                {{ game.error.value }}
            </p>
        </div>

        <section v-if="suggestions.length" class="space-y-3">
            <h2 class="font-semibold">You might also like</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <QuizCardItem
                    v-for="s in suggestions"
                    :key="s.ulid"
                    :quiz="s"
                />
            </div>
        </section>
    </section>

    <section v-else class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-center justify-between gap-3">
            <h1 class="truncate font-semibold">{{ quiz.title }}</h1>
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    class="text-sm text-muted-foreground"
                    :aria-pressed="sounds.muted.value"
                    @click="sounds.toggleMute()"
                >
                    {{ sounds.muted.value ? '🔇 Muted' : '🔊 Sound' }}
                </button>
                <ModeBadge :mode="quiz.mode" />
            </div>
        </div>

        <div
            v-if="phase === 'countdown'"
            class="flex h-64 items-center justify-center text-8xl font-black"
        >
            {{ countdown }}
        </div>

        <template v-else-if="question && phase !== 'result'">
            <div class="flex items-center justify-between text-sm">
                <span>Question {{ question.index + 1 }}/{{ total }}</span>
                <span
                    v-if="phase === 'checking'"
                    class="animate-pulse text-muted-foreground"
                    >checking…</span
                >
                <span v-else class="font-mono tabular-nums"
                    >{{ (remainingMs / 1000).toFixed(1) }}s</span
                >
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full bg-primary"
                    :style="{
                        width: `${(remainingMs / (seconds * 1000)) * 100}%`,
                    }"
                />
            </div>
            <p class="py-6 text-center text-3xl font-semibold">
                {{ question.prompt }}
            </p>
            <GameBoard
                :options="question.options"
                :desktop="desktop"
                :disabled="phase !== 'playing'"
                :picked="picked"
                :wrong="false"
                @choose="game.choose"
            />
        </template>

        <div
            v-else-if="phase === 'loading' || phase === 'checking'"
            class="flex h-64 items-center justify-center text-muted-foreground"
        >
            Loading…
        </div>

        <div v-else-if="result" class="space-y-6 text-center">
            <template v-if="passed">
                <Confetti />
                <p class="text-5xl font-black">
                    Perfect! {{ result.total }}/{{ result.total }}
                </p>
            </template>

            <template v-else-if="result.result === 'failed'">
                <p
                    v-if="failureLabel"
                    class="text-4xl font-black text-rose-600"
                >
                    {{ failureLabel }}
                </p>
                <GameBoard
                    v-else-if="question"
                    :options="question.options"
                    :desktop="desktop"
                    :disabled="true"
                    :picked="picked"
                    :wrong="true"
                />
                <p class="text-2xl font-bold">
                    Reached {{ result.reached }}/{{ result.total }}
                </p>
            </template>

            <p v-else class="text-xl">This quiz is no longer available.</p>

            <p v-if="result.attempt" class="text-sm text-muted-foreground">
                Attempt #{{ result.attempt }} · Best: {{ result.best }}/{{
                    result.total
                }}
            </p>

            <div
                v-if="result.result !== 'abandoned'"
                class="flex justify-center gap-3"
            >
                <button
                    type="button"
                    class="rounded-xl bg-primary px-6 py-3 font-semibold text-primary-foreground"
                    @click="game.start()"
                >
                    Retry
                </button>
                <button
                    type="button"
                    class="rounded-xl border px-6 py-3 font-semibold"
                    @click="phase = 'idle'"
                >
                    Back to quiz
                </button>
            </div>
        </div>
    </section>
</template>
