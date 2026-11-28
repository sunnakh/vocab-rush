import { onBeforeUnmount, onMounted, ref } from 'vue';
import {
    answer as answerRoute,
    store as startRoute,
    submit as submitRoute,
} from '@/actions/App/Http/Controllers/RunController';
import { postJson } from '@/lib/api';
import type { QuizMode } from '@/types';

export type Phase =
    | 'idle'
    | 'loading'
    | 'countdown'
    | 'playing'
    | 'checking'
    | 'result';

export type GameQuestion = { index: number; prompt: string; options: string[] };

export type FailureReason = 'wrong_answer' | 'timeout' | 'focus_lost';

export type RunResult = {
    /** `interrupted`: the run stopped on our side (no response, or the server refused the request). */
    result: 'passed' | 'failed' | 'abandoned' | 'interrupted';
    /** Why an interrupted run stopped, in words for the player. */
    message?: string;
    /** True when no response arrived, false when the server refused the request. */
    offline?: boolean;
    reason?: FailureReason | null;
    reached?: number;
    total?: number;
    attempt?: number;
    best?: number;
};

type Answer = { displayedIndex: number } | { reason: FailureReason };

type RunInfo = { id: string; total: number; seconds_per_question: number };

type StrictStart = { run: RunInfo; question: GameQuestion };

type CasualQuestion = {
    id: number;
    prompt: string;
    options: string[];
    answer_hash: string;
};

type CasualStart = {
    run: RunInfo;
    salt: string;
    questions: CasualQuestion[];
};

type LogEntry = {
    question_id: number;
    chosen_option_index: number | null;
    reason?: FailureReason;
    time_ms: number;
};

const COUNTDOWN_FROM = 3;

function shuffle<T>(items: T[]): T[] {
    const copy = [...items];

    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }

    return copy;
}

async function sha256(text: string): Promise<string> {
    const digest = await crypto.subtle.digest(
        'SHA-256',
        new TextEncoder().encode(text),
    );

    return Array.from(new Uint8Array(digest), (b) =>
        b.toString(16).padStart(2, '0'),
    ).join('');
}

const wait = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms));

const NOT_STARTED =
    "Couldn't reach the server, so the run didn't start. Check your connection and start a new run.";

// The server may have saved the answer before the response was lost, so the run's outcome is
// unknown. It is never resent: a new run is the only way on.
const UNCONFIRMED =
    "The connection dropped before the server replied, so this run can't be finished. Check your connection and start a new run.";

/**
 * One quiz run, either mode.
 *
 * Strict: the server owns order, timing and correctness. The countdown runs before the run is
 * requested so it never uses the answer window, and the timer here is display-only (it pauses
 * while "checking…").
 *
 * Casual: the browser gets every question with a salted hash of the correct option, shuffles,
 * times and checks locally, then submits the answer log for the server to re-check.
 */
export function useGame(quizUlid: string, mode: QuizMode) {
    const phase = ref<Phase>('idle');
    const countdown = ref(COUNTDOWN_FROM);
    const question = ref<GameQuestion | null>(null);
    const total = ref(0);
    const seconds = ref(0);
    const remainingMs = ref(0);
    const picked = ref<number | null>(null);
    const result = ref<RunResult | null>(null);
    const error = ref<string | null>(null);

    let runId = '';
    let deadline = 0;
    let shownAt = 0;
    let frame = 0;

    // Casual state: shuffled questions, each with its displayed option order and correct original index.
    let casual: {
        id: number;
        prompt: string;
        options: string[];
        order: number[];
        correct: number;
    }[] = [];
    let log: LogEntry[] = [];

    function stopTimer(): void {
        cancelAnimationFrame(frame);
    }

    function tick(): void {
        remainingMs.value = Math.max(0, deadline - performance.now());

        if (remainingMs.value === 0) {
            void answer({ reason: 'timeout' });

            return;
        }

        frame = requestAnimationFrame(tick);
    }

    function showQuestion(next: GameQuestion): void {
        question.value = next;
        picked.value = null;
        phase.value = 'playing';
        shownAt = performance.now();
        deadline = shownAt + seconds.value * 1000;
        tick();
    }

    function showCasual(index: number): void {
        const q = casual[index];
        showQuestion({
            index,
            prompt: q.prompt,
            options: q.order.map((original) => q.options[original]),
        });
    }

    function interrupt(message: string, offline = true): void {
        stopTimer();
        result.value = { result: 'interrupted', message, offline };
        phase.value = 'result';
    }

    /** The server refused the request: show its reason when it gave one. */
    function refused(data: unknown): string {
        const reason = (data as { message?: string }).message;

        return `${reason ? `${reason} ` : ''}Start a new run to play again.`;
    }

    function fail(status: number, data: unknown): void {
        if (status === 0) {
            return interrupt(NOT_STARTED);
        }

        phase.value = 'idle';
        error.value =
            status === 429
                ? 'Too many runs. Wait a minute and try again.'
                : ((data as { message?: string }).message ??
                  'Could not start the run.');
    }

    async function countDown(): Promise<void> {
        phase.value = 'countdown';

        for (let n = COUNTDOWN_FROM; n > 0; n--) {
            countdown.value = n;
            await wait(1000);
        }
    }

    async function start(): Promise<void> {
        if (phase.value !== 'idle' && phase.value !== 'result') {
            return;
        }

        error.value = null;
        result.value = null;
        question.value = null;

        if (mode === 'strict') {
            await countDown();
            phase.value = 'checking';
            const { status, data } = await postJson<StrictStart>(
                startRoute.url(quizUlid),
            );

            if (status !== 201) {
                return fail(status, data);
            }

            runId = data.run.id;
            total.value = data.run.total;
            seconds.value = data.run.seconds_per_question;
            showQuestion(data.question);

            return;
        }

        // Casual: load and precompute before the countdown so every check is instant.
        phase.value = 'loading';
        const { status, data } = await postJson<CasualStart>(
            startRoute.url(quizUlid),
        );

        if (status !== 201) {
            return fail(status, data);
        }

        runId = data.run.id;
        total.value = data.run.total;
        seconds.value = data.run.seconds_per_question;
        log = [];
        casual = await Promise.all(
            shuffle(data.questions).map(async (q) => {
                const hashes = await Promise.all(
                    q.options.map((text) =>
                        sha256(`${data.salt}:${q.id}:${text}`),
                    ),
                );

                return {
                    id: q.id,
                    prompt: q.prompt,
                    options: q.options,
                    order: shuffle([0, 1, 2, 3]),
                    correct: hashes.indexOf(q.answer_hash),
                };
            }),
        );

        await countDown();
        showCasual(0);
    }

    async function answer(given: Answer): Promise<void> {
        if (phase.value !== 'playing' || question.value === null) {
            return;
        }

        stopTimer();

        if (mode === 'strict') {
            return answerStrict(question.value.index, given);
        }

        return answerCasual(question.value.index, given);
    }

    async function answerStrict(index: number, given: Answer): Promise<void> {
        phase.value = 'checking';

        const { status, data } = await postJson<
            { result: 'correct'; question: GameQuestion } | RunResult
        >(
            answerRoute.url(runId),
            'reason' in given
                ? { index, reason: given.reason }
                : { index, displayed_index: given.displayedIndex },
        );

        if (status === 0) {
            return interrupt(UNCONFIRMED);
        }

        if (status !== 200) {
            return interrupt(refused(data), false);
        }

        if (data.result === 'correct') {
            showQuestion(data.question);

            return;
        }

        result.value = data;
        phase.value = 'result';
    }

    async function answerCasual(index: number, given: Answer): Promise<void> {
        const q = casual[index];
        const timeMs = Math.round(performance.now() - shownAt);
        const chosen = 'reason' in given ? null : q.order[given.displayedIndex];

        log.push({
            question_id: q.id,
            chosen_option_index: chosen,
            ...('reason' in given ? { reason: given.reason } : {}),
            time_ms: timeMs,
        });

        if (chosen === q.correct && index + 1 < casual.length) {
            showCasual(index + 1);

            return;
        }

        // The run ended (fail or last question): the server re-checks the log and decides.
        phase.value = 'checking';
        const { status, data } = await postJson<RunResult>(
            submitRoute.url(runId),
            { log },
        );

        if (status === 0) {
            return interrupt(UNCONFIRMED);
        }

        if (status !== 200) {
            return interrupt(refused(data), false);
        }

        result.value = data;
        phase.value = 'result';
    }

    function choose(displayedIndex: number): void {
        if (phase.value === 'playing') {
            picked.value = displayedIndex;
            void answer({ displayedIndex });
        }
    }

    // Leaving the tab while a question's timer runs ends the run.
    function onVisibilityChange(): void {
        if (document.visibilityState === 'hidden') {
            void answer({ reason: 'focus_lost' });
        }
    }

    onMounted(() =>
        document.addEventListener('visibilitychange', onVisibilityChange),
    );
    onBeforeUnmount(() => {
        stopTimer();
        document.removeEventListener('visibilitychange', onVisibilityChange);
    });

    return {
        phase,
        countdown,
        question,
        total,
        seconds,
        remainingMs,
        picked,
        result,
        error,
        start,
        choose,
    };
}
