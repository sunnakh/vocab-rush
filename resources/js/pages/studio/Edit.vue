<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import * as Studio from '@/actions/App/Http/Controllers/StudioController';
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

function fieldError(path: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[path];
}
</script>

<template>
    <Head :title="quiz ? `Edit ${quiz.title}` : 'New quiz'" />

    <form class="space-y-8" @submit.prevent="save">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">
                {{ quiz ? 'Edit draft' : 'New quiz' }}
            </h1>
            <div class="flex gap-2 text-sm">
                <Link
                    :href="Studio.index.url()"
                    class="rounded-md border px-4 py-2"
                    >Back to studio</Link
                >
                <Link
                    v-if="quiz"
                    :href="quizShow.url(quiz.ulid)"
                    class="rounded-md border px-4 py-2"
                    >Test play</Link
                >
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-md bg-primary px-4 py-2 font-medium text-primary-foreground disabled:opacity-50"
                >
                    Save draft
                </button>
            </div>
        </div>

        <section class="grid gap-4 rounded-xl border p-4">
            <label class="grid gap-1 text-sm">
                <span class="font-medium">Title</span>
                <input
                    v-model="form.title"
                    maxlength="80"
                    required
                    class="h-9 rounded-md border bg-transparent px-3"
                />
                <InputError :message="form.errors.title" />
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-medium">Description</span>
                <textarea
                    v-model="form.description"
                    maxlength="500"
                    rows="2"
                    class="rounded-md border bg-transparent px-3 py-2"
                />
                <InputError :message="form.errors.description" />
            </label>
            <div class="flex flex-wrap gap-6 text-sm">
                <fieldset class="grid gap-1">
                    <legend class="font-medium">Mode</legend>
                    <div class="flex gap-4">
                        <label class="flex items-center gap-2">
                            <input
                                v-model="form.mode"
                                type="radio"
                                value="strict"
                            />
                            Strict (checked on the server)
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="form.mode"
                                type="radio"
                                value="casual"
                            />
                            Casual (checked in the browser)
                        </label>
                    </div>
                </fieldset>
                <label class="grid gap-1">
                    <span class="font-medium">Seconds per question</span>
                    <input
                        v-model.number="form.seconds_per_question"
                        type="number"
                        min="2"
                        max="10"
                        class="h-9 w-24 rounded-md border bg-transparent px-3"
                    />
                    <InputError :message="form.errors.seconds_per_question" />
                </label>
            </div>
        </section>

        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">
                    Questions ({{ form.questions.length }}/{{ MAX_QUESTIONS }})
                </h2>
                <p class="text-xs text-muted-foreground">
                    Publishing needs 5–15 complete questions. Play order and
                    option order are always shuffled.
                </p>
            </div>

            <div
                v-for="(question, qi) in form.questions"
                :key="question.id ?? `new-${qi}`"
                class="space-y-3 rounded-xl border p-4"
            >
                <div class="flex items-center gap-3">
                    <span class="text-sm font-semibold">{{ qi + 1 }}.</span>
                    <input
                        v-model="question.prompt"
                        maxlength="200"
                        placeholder="Prompt, e.g. a word"
                        class="h-9 flex-1 rounded-md border bg-transparent px-3 text-sm"
                    />
                    <button
                        type="button"
                        class="text-sm text-rose-600"
                        @click="removeQuestion(qi)"
                    >
                        Remove
                    </button>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="(_, oi) in question.options"
                        :key="oi"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            v-model="question.correct_option_index"
                            type="radio"
                            :name="`correct-${qi}`"
                            :value="oi"
                            title="Correct answer"
                        />
                        <input
                            v-model="question.options[oi]"
                            maxlength="80"
                            :placeholder="`Option ${oi + 1}`"
                            class="h-9 flex-1 rounded-md border bg-transparent px-3"
                        />
                    </label>
                </div>
                <p class="text-xs text-muted-foreground">
                    Select the radio button next to the correct option.
                </p>
                <InputError :message="fieldError(`questions.${qi}.prompt`)" />
            </div>

            <button
                v-if="form.questions.length < MAX_QUESTIONS"
                type="button"
                class="w-full rounded-xl border border-dashed p-3 text-sm hover:border-primary"
                @click="addQuestion"
            >
                + Add question
            </button>
            <InputError :message="form.errors.questions" />
        </section>
    </form>
</template>
