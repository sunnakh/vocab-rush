<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import * as Studio from '@/actions/App/Http/Controllers/StudioController';
import ModeBadge from '@/components/game/ModeBadge.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { count } from '@/lib/utils';
import { show as quizShow } from '@/routes/quizzes';
import type { QuizMode } from '@/types';

type StudioQuiz = {
    ulid: string;
    title: string;
    mode: QuizMode;
    status: 'draft' | 'published' | 'unpublished';
    is_listed: boolean;
    question_count: number;
    runs_count: number;
};

defineProps<{ quizzes: StudioQuiz[] }>();

const page = usePage();
const errors = computed(() => Object.values(page.props.errors ?? {}));
const publishing = ref<StudioQuiz | null>(null);

function publish(isListed: boolean): void {
    if (!publishing.value) {
        return;
    }

    router.post(
        Studio.publish.url(publishing.value.ulid),
        { is_listed: isListed },
        { preserveScroll: true, onFinish: () => (publishing.value = null) },
    );
}

function post(url: string): void {
    router.post(url, {}, { preserveScroll: true });
}

function destroy(quiz: StudioQuiz): void {
    if (confirm(`Delete the draft “${quiz.title}”? This cannot be undone.`)) {
        router.delete(Studio.destroy.url(quiz.ulid), { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Creator Studio" />

    <div class="space-y-8">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-4xl">Your quizzes</h1>
                <p class="mt-1 text-muted-foreground">
                    Drafts can be edited and test-played. Published quizzes are
                    locked.
                </p>
            </div>
            <Link :href="Studio.create.url()" class="btn btn-primary"
                >New quiz</Link
            >
        </header>

        <div
            v-if="errors.length"
            class="rounded-2xl bg-danger-soft px-5 py-4 text-destructive"
            role="alert"
        >
            <p class="font-bold">This quiz can't be published yet:</p>
            <ul class="mt-1 list-disc pl-5 text-sm">
                <li v-for="error in errors" :key="error">{{ error }}</li>
            </ul>
        </div>

        <div
            v-if="quizzes.length === 0"
            class="max-w-md rounded-2xl border-2 border-dashed p-8"
        >
            <p class="font-display text-2xl">No quizzes yet</p>
            <p class="mt-2 text-muted-foreground">
                Start with a few words you know well. You need 5 to publish.
            </p>
        </div>

        <ul v-else class="space-y-3">
            <li
                v-for="quiz in quizzes"
                :key="quiz.ulid"
                class="flex flex-col gap-4 rounded-2xl border-2 bg-card p-5 sm:flex-row sm:items-center sm:gap-6"
            >
                <div class="min-w-0 space-y-2 sm:flex-1">
                    <p class="font-display text-xl">{{ quiz.title }}</p>
                    <p class="flex flex-wrap items-center gap-1.5 text-sm">
                        <ModeBadge :mode="quiz.mode" />
                        <span
                            class="chip font-bold"
                            :class="{
                                'bg-key-a text-[#17151f]':
                                    quiz.status === 'draft',
                                'bg-success text-background':
                                    quiz.status === 'published',
                            }"
                            >{{
                                {
                                    draft: 'Draft',
                                    published: quiz.is_listed
                                        ? 'Published'
                                        : 'Published, unlisted',
                                    unpublished: 'Unpublished',
                                }[quiz.status]
                            }}</span
                        >
                        <span class="chip">{{
                            count(quiz.question_count, 'word')
                        }}</span>
                        <span v-if="quiz.status !== 'draft'" class="chip">{{
                            count(quiz.runs_count, 'play')
                        }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap gap-2 text-sm">
                    <template v-if="quiz.status === 'draft'">
                        <Link :href="Studio.edit.url(quiz.ulid)" class="btn"
                            >Edit</Link
                        >
                        <Link :href="quizShow.url(quiz.ulid)" class="btn"
                            >Test play</Link
                        >
                        <button
                            type="button"
                            class="btn btn-primary"
                            @click="publishing = quiz"
                        >
                            Publish
                        </button>
                        <button
                            type="button"
                            class="btn btn-danger"
                            @click="destroy(quiz)"
                        >
                            Delete
                        </button>
                    </template>
                    <template v-else>
                        <Link :href="quizShow.url(quiz.ulid)" class="btn"
                            >View</Link
                        >
                        <Link :href="Studio.stats.url(quiz.ulid)" class="btn"
                            >Stats</Link
                        >
                        <button
                            v-if="quiz.status === 'published'"
                            type="button"
                            class="btn"
                            @click="post(Studio.unpublish.url(quiz.ulid))"
                        >
                            Unpublish
                        </button>
                        <button
                            v-else
                            type="button"
                            class="btn"
                            @click="publishing = quiz"
                        >
                            Publish again
                        </button>
                        <button
                            type="button"
                            class="btn"
                            @click="post(Studio.duplicate.url(quiz.ulid))"
                        >
                            Duplicate
                        </button>
                    </template>
                </div>
            </li>
        </ul>
    </div>

    <Dialog
        :open="publishing !== null"
        @update:open="(open) => !open && (publishing = null)"
    >
        <DialogContent>
            <DialogHeader>
                <DialogTitle class="font-display text-2xl"
                    >Publish “{{ publishing?.title }}”</DialogTitle
                >
                <DialogDescription>
                    Published quizzes can't be edited. To change one later,
                    duplicate it as a new draft.
                </DialogDescription>
            </DialogHeader>
            <div class="grid gap-3 sm:grid-cols-2">
                <button
                    type="button"
                    class="btn flex-col items-start justify-start gap-1 rounded-2xl p-4 text-left"
                    @click="publish(true)"
                >
                    <span class="font-display text-lg">Listed</span>
                    <span class="text-sm font-normal text-muted-foreground"
                        >Anyone can find it on Explore.</span
                    >
                </button>
                <button
                    type="button"
                    class="btn flex-col items-start justify-start gap-1 rounded-2xl p-4 text-left"
                    @click="publish(false)"
                >
                    <span class="font-display text-lg">Unlisted</span>
                    <span class="text-sm font-normal text-muted-foreground"
                        >Only people with the link can play.</span
                    >
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
