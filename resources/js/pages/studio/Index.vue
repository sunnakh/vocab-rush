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

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">My quizzes</h1>
            <Link
                :href="Studio.create.url()"
                class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                >New quiz</Link
            >
        </div>

        <div
            v-if="errors.length"
            class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-300"
        >
            <p class="font-semibold">This quiz can't be published yet:</p>
            <ul class="mt-1 list-disc pl-5">
                <li v-for="error in errors" :key="error">{{ error }}</li>
            </ul>
        </div>

        <p
            v-if="quizzes.length === 0"
            class="py-12 text-center text-muted-foreground"
        >
            You haven't made a quiz yet.
        </p>

        <ul v-else class="divide-y rounded-xl border">
            <li
                v-for="quiz in quizzes"
                :key="quiz.ulid"
                class="flex flex-wrap items-center gap-3 p-4"
            >
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ quiz.title }}</p>
                    <p
                        class="mt-1 flex items-center gap-2 text-xs text-muted-foreground"
                    >
                        <ModeBadge :mode="quiz.mode" />
                        <span class="capitalize">{{ quiz.status }}</span>
                        <span v-if="quiz.status === 'published'">
                            · {{ quiz.is_listed ? 'Listed' : 'Unlisted' }}</span
                        >
                        · {{ quiz.question_count }} questions ·
                        {{ quiz.runs_count }} plays
                    </p>
                </div>

                <div class="flex flex-wrap gap-2 text-sm">
                    <template v-if="quiz.status === 'draft'">
                        <Link
                            :href="Studio.edit.url(quiz.ulid)"
                            class="rounded border px-3 py-1"
                            >Edit</Link
                        >
                        <Link
                            :href="quizShow.url(quiz.ulid)"
                            class="rounded border px-3 py-1"
                            >Test play</Link
                        >
                        <button
                            type="button"
                            class="rounded border px-3 py-1"
                            @click="publishing = quiz"
                        >
                            Publish
                        </button>
                        <button
                            type="button"
                            class="rounded border px-3 py-1 text-rose-600"
                            @click="destroy(quiz)"
                        >
                            Delete
                        </button>
                    </template>
                    <template v-else>
                        <Link
                            :href="quizShow.url(quiz.ulid)"
                            class="rounded border px-3 py-1"
                            >View</Link
                        >
                        <Link
                            :href="Studio.stats.url(quiz.ulid)"
                            class="rounded border px-3 py-1"
                            >Stats</Link
                        >
                        <button
                            v-if="quiz.status === 'published'"
                            type="button"
                            class="rounded border px-3 py-1"
                            @click="post(Studio.unpublish.url(quiz.ulid))"
                        >
                            Unpublish
                        </button>
                        <button
                            v-else
                            type="button"
                            class="rounded border px-3 py-1"
                            @click="publishing = quiz"
                        >
                            Publish again
                        </button>
                        <button
                            type="button"
                            class="rounded border px-3 py-1"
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
                <DialogTitle>Publish “{{ publishing?.title }}”</DialogTitle>
                <DialogDescription>
                    Published quizzes can't be edited. To change one later,
                    duplicate it as a new draft.
                </DialogDescription>
            </DialogHeader>
            <div class="grid gap-3 sm:grid-cols-2">
                <button
                    type="button"
                    class="rounded-lg border p-4 text-left hover:border-primary"
                    @click="publish(true)"
                >
                    <p class="font-semibold">Listed</p>
                    <p class="text-sm text-muted-foreground">
                        Shown on Explore.
                    </p>
                </button>
                <button
                    type="button"
                    class="rounded-lg border p-4 text-left hover:border-primary"
                    @click="publish(false)"
                >
                    <p class="font-semibold">Unlisted</p>
                    <p class="text-sm text-muted-foreground">
                        Only people with the link can play.
                    </p>
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
