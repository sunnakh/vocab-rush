<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import * as Studio from '@/actions/App/Http/Controllers/StudioController';
import ModeBadge from '@/components/game/ModeBadge.vue';
import InputError from '@/components/InputError.vue';
import { show as quizShow } from '@/routes/quizzes';
import type { QuizMode } from '@/types';

type EditorQuestion = {
    id?: number;
    prompt: string;
    options: string[];
    correct_option_index: number | null;
};

const props = defineProps<{
    quiz: {
        ulid: string;
        title: string;
        description: string | null;
        mode: QuizMode;
        seconds_per_question: number;
        questions: EditorQuestion[];
    } | null;
}>();

const MAX_QUESTIONS = 15;

const form = useForm({
    title: props.quiz?.title ?? '',
    description: props.quiz?.description ?? '',
    mode: props.quiz?.mode ?? ('strict' as QuizMode),
    seconds_per_question: props.quiz?.seconds_per_question ?? 5,
    questions: (props.quiz?.questions ?? []).map((q) => ({
        ...q,
        options: [...q.options],
    })) as EditorQuestion[],
});

function addQuestion(): void {
    form.questions.push({
        prompt: '',
        options: ['', '', '', ''],
        correct_option_index: null,
    });
}

function removeQuestion(index: number): void {
    form.questions.splice(index, 1);
}

function save(): void {
    if (props.quiz) {
        form.put(Studio.update.url(props.quiz.ulid), { preserveScroll: true });
    } else {
        form.post(Studio.store.url());
    }
}

/** The field or word the Studio's publish errors linked to (`#word-5`, `#field-seconds`, `#words`). */
const flagged = ref<string | null>(null);

onMounted(() => {
    const id = window.location.hash.slice(1);
    const target = id ? document.getElementById(id) : null;

    if (!target) {
        return;
    }

    flagged.value = id;
    target.scrollIntoView({ block: 'start' });
    const field = target.matches('input, textarea')
        ? target
        : target.querySelector<HTMLElement>('input, textarea');
    field?.focus({ preventScroll: true });
});

function fieldError(path: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[path];
}
</script>

<template>
    <Head :title="quiz ? `Edit ${quiz.title}` : 'New quiz'" />

    <form class="max-w-3xl space-y-10" @submit.prevent="save">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <Link
                    :href="Studio.index.url()"
                    class="text-sm text-muted-foreground underline-offset-4 hover:underline"
                    >Back to your quizzes</Link
                >
                <h1 class="mt-1 font-display text-4xl">
                    {{ quiz ? 'Edit draft' : 'New quiz' }}
                </h1>
            </div>
            <div class="flex gap-2 text-sm">
                <Link v-if="quiz" :href="quizShow.url(quiz.ulid)" class="btn"
                    >Test play</Link
                >
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="btn btn-primary"
                >
                    Save draft
                </button>
            </div>
        </header>

        <section class="grid gap-5">
            <label class="grid gap-1.5">
                <span class="font-semibold">Title</span>
                <input
                    id="field-title"
                    v-model="form.title"
                    maxlength="80"
                    required
                    class="field font-display text-xl"
                />
                <InputError :message="form.errors.title" />
            </label>
            <label class="grid gap-1.5">
                <span class="font-semibold">Description</span>
                <textarea
                    v-model="form.description"
                    maxlength="500"
                    rows="2"
                    class="field"
                />
                <InputError :message="form.errors.description" />
            </label>
            <div class="flex flex-wrap items-start gap-8">
                <fieldset class="grid gap-1.5">
                    <legend class="mb-1.5 font-semibold">Mode</legend>
                    <div class="flex flex-wrap gap-3">
                        <label
                            v-for="option in [
                                {
                                    value: 'strict',
                                    help: 'Checked on the server',
                                },
                                {
                                    value: 'casual',
                                    help: 'Checked in the browser',
                                },
                            ]"
                            :key="option.value"
                            class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border-2 bg-card px-3 py-2 has-[:checked]:border-foreground has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-3 has-[:focus-visible]:outline-foreground"
                        >
                            <input
                                v-model="form.mode"
                                type="radio"
                                :value="option.value"
                                class="sr-only"
                            />
                            <ModeBadge :mode="option.value as QuizMode" />
                            <span class="text-sm text-muted-foreground">{{
                                option.help
                            }}</span>
                        </label>
                    </div>
                </fieldset>
                <label class="grid gap-1.5">
                    <span class="font-semibold">Seconds per word</span>
                    <input
                        id="field-seconds"
                        v-model.number="form.seconds_per_question"
                        type="number"
                        min="2"
                        max="10"
                        class="field w-24 scroll-mt-28 font-mono"
                        :class="
                            flagged === 'field-seconds' && 'border-destructive'
                        "
                    />
                    <InputError :message="form.errors.seconds_per_question" />
                </label>
            </div>
        </section>

        <section id="words" class="scroll-mt-28 space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 class="font-display text-2xl">
                    Words
                    <span class="text-muted-foreground"
                        >{{ form.questions.length }} of
                        {{ MAX_QUESTIONS }}</span
                    >
                </h2>
                <p class="text-sm text-muted-foreground">
                    Publishing needs 5 to 15 complete words. Order is always
                    shuffled.
                </p>
            </div>

            <div
                v-for="(question, qi) in form.questions"
                :id="`word-${qi + 1}`"
                :key="question.id ?? `new-${qi}`"
                class="flex scroll-mt-28 gap-4 rounded-2xl border-2 bg-card p-4"
                :class="
                    flagged === `word-${qi + 1}` &&
                    'border-destructive ring-4 ring-danger-soft'
                "
            >
                <span
                    class="grid size-11 shrink-0 place-items-center rounded-xl bg-muted font-display text-lg"
                    >{{ qi + 1 }}</span
                >
                <div class="min-w-0 flex-1 space-y-3">
                    <div class="flex items-center gap-3">
                        <input
                            v-model="question.prompt"
                            maxlength="200"
                            placeholder="The word, e.g. Ephemeral"
                            :aria-label="`Word ${qi + 1}`"
                            class="field font-display text-lg"
                        />
                        <button
                            type="button"
                            class="shrink-0 text-sm font-semibold text-destructive underline-offset-4 hover:underline"
                            @click="removeQuestion(qi)"
                        >
                            Remove
                        </button>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="(_, oi) in question.options"
                            :key="oi"
                            class="flex items-center gap-2"
                        >
                            <input
                                v-model="question.correct_option_index"
                                type="radio"
                                :name="`correct-${qi}`"
                                :value="oi"
                                :aria-label="`Option ${oi + 1} is correct`"
                                class="size-4 shrink-0 accent-[var(--success)]"
                            />
                            <input
                                v-model="question.options[oi]"
                                maxlength="80"
                                :placeholder="`Meaning ${oi + 1}`"
                                class="field"
                                :class="
                                    question.correct_option_index === oi &&
                                    'border-success'
                                "
                            />
                        </label>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Tick the circle next to the right meaning.
                    </p>
                    <p
                        v-if="flagged === `word-${qi + 1}`"
                        class="text-sm font-semibold text-destructive"
                    >
                        Publishing stopped at this word. Fix it, save the draft,
                        then publish again.
                    </p>
                    <InputError
                        :message="fieldError(`questions.${qi}.prompt`)"
                    />
                </div>
            </div>

            <button
                v-if="form.questions.length < MAX_QUESTIONS"
                type="button"
                class="min-h-14 w-full rounded-2xl border-2 border-dashed px-4 py-3 font-semibold hover:border-foreground"
                @click="addQuestion"
            >
                Add a word
            </button>
            <InputError :message="form.errors.questions" />
        </section>
    </form>
</template>
