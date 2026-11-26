import { onBeforeUnmount, onMounted, ref } from 'vue';
import {
    answer as answerRoute,
    store as startRoute,
} from '@/actions/App/Http/Controllers/RunController';
import { postJson } from '@/lib/api';

export type Phase = 'idle' | 'countdown' | 'playing' | 'checking' | 'result';

export type GameQuestion = { index: number; prompt: string; options: string[] };

export type RunResult = {
    result: 'passed' | 'failed' | 'abandoned';
    reason?: 'wrong_answer' | 'timeout' | 'focus_lost' | null;
    reached?: number;
    total?: number;
    attempt?: number;
    best?: number;
};

type StartResponse = {
    run: { id: string; total: number; seconds_per_question: number };
    question: GameQuestion;
};

type AnswerResponse = { result: 'correct'; question: GameQuestion } | RunResult;

const COUNTDOWN_FROM = 3;

/**
 * Strict play. The server owns timing and correctness; the timer here is for display only and
 * pauses while an answer is being checked.
 */
export function useGame(quizUlid: string) {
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
    let frame = 0;

    function stopTimer(): void {
        cancelAnimationFrame(frame);
    }

    function tick(): void {
        remainingMs.value = Math.max(0, deadline - performance.now());

        if (remainingMs.value === 0) {
            void submit({ reason: 'timeout' });

            return;
        }

        frame = requestAnimationFrame(tick);
    }

    function showQuestion(next: GameQuestion): void {
        question.value = next;
        picked.value = null;
        phase.value = 'playing';
        deadline = performance.now() + seconds.value * 1000;
        tick();
    }

    async function start(): Promise<void> {
        if (phase.value !== 'idle' && phase.value !== 'result') {
            return;
        }

        error.value = null;
        result.value = null;
        question.value = null;
        phase.value = 'countdown';

        // The countdown runs before the run is requested, so it never uses the answer window.
        for (let n = COUNTDOWN_FROM; n > 0; n--) {
            countdown.value = n;
            await new Promise((resolve) => setTimeout(resolve, 1000));
        }

        phase.value = 'checking';
        const { status, data } = await postJson<StartResponse>(
            startRoute.url(quizUlid),
        );

        if (status !== 201) {
            phase.value = 'idle';
            error.value =
                status === 429
                    ? 'Too many runs. Wait a minute and try again.'
                    : ((data as { message?: string }).message ??
                      'Could not start the run.');

            return;
        }

        runId = data.run.id;
        total.value = data.run.total;
        seconds.value = data.run.seconds_per_question;
        showQuestion(data.question);
    }

    async function submit(
        body: { displayed_index: number } | { reason: string },
    ): Promise<void> {
        if (phase.value !== 'playing' || question.value === null) {
            return;
        }

        stopTimer();
        phase.value = 'checking';

        const { status, data } = await postJson<AnswerResponse>(
            answerRoute.url(runId),
            { index: question.value.index, ...body },
        );

        if (status !== 200) {
            phase.value = 'result';
            result.value = { result: 'abandoned' };

            return;
        }

        if (data.result === 'correct') {
            showQuestion(data.question);

            return;
        }

        result.value = data;
        phase.value = 'result';
    }

    function choose(displayedIndex: number): void {
        if (phase.value === 'playing') {
            picked.value = displayedIndex;
            void submit({ displayed_index: displayedIndex });
        }
    }

    // Leaving the tab while a question's timer runs ends the run.
    function onVisibilityChange(): void {
        if (document.visibilityState === 'hidden') {
            void submit({ reason: 'focus_lost' });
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
