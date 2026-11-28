<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useEventListener, useMediaQuery } from '@vueuse/core';
import { computed, onUnmounted, ref, watch } from 'vue';
import Confetti from '@/components/game/Confetti.vue';
import CreatorRow from '@/components/game/CreatorRow.vue';
import GameBoard from '@/components/game/GameBoard.vue';
import ModeBadge from '@/components/game/ModeBadge.vue';
import PipTimer from '@/components/game/PipTimer.vue';
import QuizCardItem from '@/components/game/QuizCardItem.vue';
import { useGame } from '@/composables/useGame';
import { gameFocus } from '@/composables/useGameFocus';
import { useSounds } from '@/composables/useSounds';
import { count } from '@/lib/utils';
import { redirect as googleSignIn } from '@/routes/auth/google';
import { vote } from '@/routes/quizzes';
import { index as studio } from '@/routes/studio';
import type { QuizCard, QuizCreator, QuizMode } from '@/types';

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
    creator: QuizCreator;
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

watch(inGame, (now) => (gameFocus.value = now));
onUnmounted(() => (gameFocus.value = false));
const passed = computed(() => result.value?.result === 'passed');

const failureLabel = computed(() => {
    switch (result.value?.reason) {
        case 'timeout':
            return "Time's up";
        case 'focus_lost':
            return 'You left the tab';
        default:
            return null;
    }
});

// The countdown digits take the key colours in turn: 3 blue, 2 orange, 1 teal.
const COUNTDOWN_COLOURS: Record<number, string> = {
    3: 'text-key-w',
    2: 'text-key-a',
    1: 'text-key-s',
};

const KEYS = ['w', 'a', 's', 'd'];
const held = ref<number | null>(null);

useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    if (event.repeat || event.metaKey || event.ctrlKey || event.altKey) {
        return;
    }

    // Typing in a field (such as the search box) never drives the game.
    const target = event.target instanceof Element ? event.target : null;

    if (target?.closest('input, textarea, select, [contenteditable]')) {
        return;
    }

    // Enter on a focused link or button keeps its own action.
    if (
        event.key === 'Enter' &&
        !target?.closest('a[href], button') &&
        (phase.value === 'idle' || phase.value === 'result')
    ) {
        event.preventDefault();
        void game.start();

        return;
    }

    // W / A / S / D on desktop only; touch layouts have no hotkeys.
    const slot = KEYS.indexOf(event.key.toLowerCase());

    if (desktop.value && slot !== -1) {
        held.value = slot;
        game.choose(slot);
    }
});

// The keycap stays pressed on screen while the real key is held down.
useEventListener(window, 'keyup', (event: KeyboardEvent) => {
    if (KEYS.indexOf(event.key.toLowerCase()) === held.value) {
        held.value = null;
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

        // Refresh plays and personal stats once a run ends. An interrupted run changed nothing we know of.
        if (result.value?.result !== 'interrupted') {
            router.reload({ only: ['quiz', 'stats', 'myStats'] });
        }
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

    <article v-if="!inGame" class="max-w-4xl space-y-8">
        <header class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <ModeBadge :mode="quiz.mode" />
                <span
                    v-if="quiz.status !== 'published'"
                    class="chip font-semibold"
                    >Test play of your {{ quiz.status }} quiz</span
                >
                <span v-else-if="!quiz.is_listed" class="chip"
                    >Unlisted, only people with the link can play</span
                >
            </div>
            <h1 class="font-display text-5xl sm:text-6xl">
                {{ quiz.title }}
            </h1>
            <p
                v-if="quiz.description"
                class="max-w-prose text-lg text-muted-foreground"
            >
                {{ quiz.description }}
            </p>
            <p class="flex flex-wrap items-center gap-2 text-sm">
                <CreatorRow :creator="quiz.creator" />
                <Link
                    v-if="isCreator"
                    :href="studio.url()"
                    class="ml-2 font-semibold underline underline-offset-4"
                    >This is your quiz. Open the Studio</Link
                >
            </p>
        </header>

        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border-2 bg-card px-5 py-4">
                <dt class="text-sm text-muted-foreground">Words</dt>
                <dd class="mt-1 font-display text-3xl">
                    {{ quiz.question_count }}
                </dd>
            </div>
            <div class="rounded-2xl border-2 bg-card px-5 py-4">
                <dt class="text-sm text-muted-foreground">Seconds each</dt>
                <dd class="mt-1 font-display text-3xl">
                    {{ quiz.seconds_per_question }}
                </dd>
            </div>
            <div class="rounded-2xl border-2 bg-card px-5 py-4">
                <dt class="text-sm text-muted-foreground">Plays</dt>
                <dd class="mt-1 font-display text-3xl">
                    {{ quiz.runs_count }}
                </dd>
            </div>
            <div class="rounded-2xl border-2 bg-card px-5 py-4">
                <dt class="text-sm text-muted-foreground">Upvotes</dt>
                <dd class="mt-1">
                    <button
                        v-if="canVote && signedIn"
                        type="button"
                        class="btn h-10 min-h-0 px-3"
                        :class="hasVoted && 'btn-primary'"
                        :aria-pressed="hasVoted"
                        @click="toggleVote"
                    >
                        <span aria-hidden="true">▲</span>
                        <span class="font-display text-xl">{{
                            quiz.upvotes_count
                        }}</span>
                        <span class="sr-only">{{
                            hasVoted ? 'Remove upvote' : 'Upvote'
                        }}</span>
                    </button>
                    <a
                        v-else-if="canVote"
                        :href="googleSignIn.url()"
                        class="btn h-10 min-h-0 px-3"
                        title="Sign in with Google to vote"
                        ><span aria-hidden="true">▲</span>
                        <span class="font-display text-xl">{{
                            quiz.upvotes_count
                        }}</span></a
                    >
                    <span v-else class="font-display text-3xl">{{
                        quiz.upvotes_count
                    }}</span>
                </dd>
            </div>
        </dl>

        <div class="grid gap-3 sm:grid-cols-2">
            <section class="space-y-2 rounded-2xl border-2 bg-card p-5">
                <h2 class="font-display text-lg">How others did</h2>
                <template v-if="stats">
                    <p>
                        <span class="font-bold">{{
                            percent(stats.pass_rate)
                        }}</span>
                        of runs get every word right.
                    </p>
                    <p class="text-muted-foreground">
                        On average they reach word
                        {{ stats.avg_reached.toFixed(1) }} of
                        {{ quiz.question_count }}.
                    </p>
                </template>
                <p v-else class="text-muted-foreground">
                    Shown once 10 people have played.
                </p>
            </section>
            <section
                v-if="myStats"
                class="space-y-2 rounded-2xl border-2 bg-card p-5"
            >
                <h2 class="flex items-center gap-2 font-display text-lg">
                    Your record
                    <span
                        v-if="myStats.passed"
                        class="chip bg-success font-sans font-bold text-background"
                        >Passed</span
                    >
                </h2>
                <p>
                    Best run:
                    <span class="font-bold"
                        >{{ myStats.best_reached }} of
                        {{ quiz.question_count }}</span
                    >
                </p>
                <p class="text-muted-foreground">
                    {{ count(myStats.attempts, 'attempt') }} so far
                </p>
            </section>
        </div>

        <div class="flex flex-col items-start gap-3">
            <button
                type="button"
                class="btn h-14 btn-primary px-7 text-lg font-extrabold"
                @click="game.start()"
            >
                Start
                <span v-if="desktop" class="kbd" aria-hidden="true">Enter</span>
            </button>
            <p v-if="desktop" class="text-sm text-muted-foreground">
                Answer with the W, A, S and D keys.
            </p>
            <p v-if="game.error.value" class="font-semibold text-destructive">
                {{ game.error.value }}
            </p>
        </div>

        <section v-if="suggestions.length" class="space-y-4 pt-4">
            <h2 class="font-display text-2xl">You might also like</h2>
            <div
                class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,20rem),1fr))] gap-4"
            >
                <QuizCardItem
                    v-for="(s, i) in suggestions"
                    :key="s.ulid"
                    :quiz="s"
                    :index="i"
                />
            </div>
        </section>
    </article>

    <section v-else class="mx-auto flex max-w-5xl flex-col items-center gap-8">
        <div class="flex w-full flex-wrap items-center gap-x-4 gap-y-2">
            <p class="hidden min-w-0 items-center gap-3 sm:flex">
                <span class="truncate text-muted-foreground">{{
                    quiz.title
                }}</span>
                <ModeBadge :mode="quiz.mode" class="shrink-0" />
            </p>
            <div class="ml-auto flex shrink-0 items-center gap-4">
                <span
                    v-if="question && phase !== 'result'"
                    class="font-semibold sm:text-lg"
                    >Word
                    <span class="font-mono">{{ question.index + 1 }}</span> of
                    <span class="font-mono">{{ total }}</span></span
                >
                <button
                    type="button"
                    class="btn text-sm"
                    :aria-pressed="!sounds.muted.value"
                    @click="sounds.toggleMute()"
                >
                    <svg
                        aria-hidden="true"
                        class="size-[1.125rem]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M4 9v6h4l5 4V5L8 9z" />
                        <path
                            v-if="sounds.muted.value"
                            d="M17 9l5 6M22 9l-5 6"
                        />
                        <path v-else d="M16.5 8.5a5 5 0 010 7" />
                    </svg>
                    {{ sounds.muted.value ? 'Sound off' : 'Sound on' }}
                </button>
            </div>
        </div>

        <div
            v-if="phase === 'countdown'"
            class="flex flex-col items-center gap-6 py-12"
            aria-live="assertive"
        >
            <p
                :key="countdown"
                class="countdown font-display text-[11rem] leading-none"
                :class="COUNTDOWN_COLOURS[countdown]"
            >
                {{ countdown }}
            </p>
            <p class="text-lg text-muted-foreground">
                {{
                    desktop
                        ? 'Fingers on W, A, S and D.'
                        : 'Tap the meaning you know.'
                }}
            </p>
        </div>

        <template v-else-if="question && phase !== 'result'">
            <PipTimer :remaining-ms="remainingMs" :total-ms="seconds * 1000" />
            <h1
                class="max-w-full text-center font-display text-[clamp(3.25rem,10vw,8.5rem)] leading-[0.95] tracking-[-0.045em] break-words"
            >
                {{ question.prompt }}
            </h1>
            <GameBoard
                :options="question.options"
                :desktop="desktop"
                :disabled="phase !== 'playing'"
                :picked="picked"
                :held="held"
                :wrong="false"
                @choose="game.choose"
            />
            <p class="text-sm text-muted-foreground">
                {{
                    desktop
                        ? 'Press W, A, S or D, or click a block. Switching tabs ends the run.'
                        : 'Tap a block. Switching apps ends the run.'
                }}
            </p>
        </template>

        <div
            v-else-if="phase === 'loading' || phase === 'checking'"
            class="py-24 text-lg text-muted-foreground"
            aria-live="polite"
        >
            {{ phase === 'loading' ? 'Shuffling the words…' : 'Checking…' }}
        </div>

        <div
            v-else-if="result"
            class="flex w-full flex-col items-center gap-7 text-center"
            aria-live="polite"
        >
            <template v-if="passed">
                <Confetti />
                <p
                    class="chip bg-success px-3 py-1 text-[0.9375rem] font-bold text-background"
                >
                    Passed
                </p>
                <h1 class="font-display text-7xl sm:text-8xl">Perfect!</h1>
                <p class="text-lg text-muted-foreground">
                    All {{ result.total }} words, no mistakes.
                </p>
            </template>

            <template v-else-if="result.result === 'failed'">
                <div class="flex flex-col items-center gap-2">
                    <p
                        class="chip bg-danger-soft px-3 py-1 text-[0.9375rem] font-bold text-destructive"
                    >
                        <svg
                            aria-hidden="true"
                            class="size-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="3"
                            stroke-linecap="round"
                        >
                            <path d="M6 6l12 12M18 6L6 18" />
                        </svg>
                        Run over
                    </p>
                    <h1 class="font-display text-5xl sm:text-6xl">
                        {{ failureLabel ?? 'Wrong answer' }}
                    </h1>
                    <p class="max-w-xl text-lg text-muted-foreground">
                        <template v-if="result.reason === 'timeout'"
                            >You ran out of time on word
                            {{ (result.reached ?? 0) + 1 }}.</template
                        >
                        <template v-else-if="result.reason === 'focus_lost'"
                            >Runs stop when the game is hidden, so nobody can
                            look answers up.</template
                        >
                        <template v-else-if="question"
                            >That's not what
                            <strong class="text-foreground">{{
                                question.prompt
                            }}</strong>
                            means. The right answer stays hidden.</template
                        >
                    </p>
                </div>
                <div v-if="!failureLabel && question" class="w-full max-w-3xl">
                    <GameBoard
                        :options="question.options"
                        :desktop="desktop"
                        :disabled="true"
                        :picked="picked"
                        :wrong="true"
                    />
                </div>
            </template>

            <div
                v-else-if="result.result === 'interrupted'"
                class="flex flex-col items-center gap-2"
                role="alert"
            >
                <p class="chip px-3 py-1 text-[0.9375rem] font-bold">
                    Run stopped
                </p>
                <h1 class="font-display text-5xl sm:text-6xl">
                    {{
                        result.offline
                            ? 'Connection problem'
                            : "This run can't continue"
                    }}
                </h1>
                <p class="max-w-xl text-lg text-muted-foreground">
                    {{ result.message }}
                </p>
            </div>

            <h1 v-else class="font-display text-4xl">
                This quiz is no longer available.
            </h1>

            <dl
                v-if="result.result === 'passed' || result.result === 'failed'"
                class="flex flex-wrap justify-center gap-3"
            >
                <div
                    v-if="result.result === 'failed'"
                    class="rounded-2xl border-2 bg-card px-6 py-3.5"
                >
                    <dt class="text-sm text-muted-foreground">You got</dt>
                    <dd class="font-display text-[1.75rem]">
                        {{ result.reached }} of {{ result.total }} right
                    </dd>
                </div>
                <div
                    v-if="result.attempt"
                    class="rounded-2xl border-2 bg-card px-6 py-3.5"
                >
                    <dt class="text-sm text-muted-foreground">Attempt</dt>
                    <dd class="font-display text-[1.75rem]">
                        {{ result.attempt }}
                    </dd>
                </div>
                <div
                    v-if="result.attempt"
                    class="rounded-2xl border-2 bg-card px-6 py-3.5"
                >
                    <dt class="text-sm text-muted-foreground">Your best</dt>
                    <dd class="font-display text-[1.75rem]">
                        {{ result.best }} of {{ result.total }}
                    </dd>
                </div>
            </dl>

            <div class="flex flex-wrap justify-center gap-3">
                <button
                    v-if="result.result !== 'abandoned'"
                    type="button"
                    class="btn h-14 btn-primary px-6 text-lg font-extrabold"
                    @click="game.start()"
                >
                    {{
                        result.result === 'interrupted'
                            ? 'Start a new run'
                            : 'Play again'
                    }}
                    <span v-if="desktop" class="kbd" aria-hidden="true"
                        >Enter</span
                    >
                </button>
                <button
                    type="button"
                    class="btn h-14 border-foreground px-6 text-lg"
                    @click="phase = 'idle'"
                >
                    Back to the quiz
                </button>
            </div>
        </div>
    </section>
</template>

<style scoped>
.countdown {
    animation: tick 900ms ease-out both;
}

@keyframes tick {
    from {
        transform: scale(1.25);
        opacity: 0;
    }
    30% {
        transform: scale(1);
        opacity: 1;
    }
}

@media (prefers-reduced-motion: reduce) {
    .countdown {
        animation: none;
    }
}
</style>
