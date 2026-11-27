<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import CreatorRow from '@/components/game/CreatorRow.vue';
import ModeBadge from '@/components/game/ModeBadge.vue';
import { count } from '@/lib/utils';
import { show } from '@/routes/quizzes';
import type { QuizCard } from '@/types';

const props = defineProps<{
    quiz: QuizCard;
    /** Position in its list, so neighbouring cards get different colours. */
    index?: number;
}>();

// The word-count block cycles through the four key colours.
const BLOCKS = [
    'bg-key-w text-white',
    'bg-key-a text-[#17151f]',
    'bg-key-s text-[#17151f]',
    'bg-key-d text-white',
];
const block = computed(
    () =>
        BLOCKS[
            (props.index ??
                [...props.quiz.ulid].reduce((n, c) => n + c.charCodeAt(0), 0)) %
                BLOCKS.length
        ],
);
</script>

<template>
    <!-- One link per card (the title), stretched over the whole card. -->
    <article
        class="relative flex flex-col gap-4 rounded-[1.125rem] border-2 bg-card p-4 hover:border-foreground has-[a:focus-visible]:border-foreground has-[a:focus-visible]:outline-3 has-[a:focus-visible]:outline-offset-3 has-[a:focus-visible]:outline-foreground"
    >
        <div class="flex gap-4">
            <div
                class="flex size-[4.75rem] shrink-0 flex-col items-center justify-center rounded-[0.875rem]"
                :class="block"
                aria-hidden="true"
            >
                <span class="font-display text-[2rem] leading-none">{{
                    quiz.question_count
                }}</span>
                <span class="text-xs font-bold">{{
                    quiz.question_count === 1 ? 'word' : 'words'
                }}</span>
            </div>
            <div class="flex min-w-0 flex-1 flex-col gap-2.5">
                <h3 class="font-display text-xl leading-tight">
                    <Link
                        :href="show.url(quiz.ulid)"
                        class="after:absolute after:inset-0 after:rounded-[1.125rem] focus-visible:outline-none"
                        >{{ quiz.title }}</Link
                    >
                </h3>
                <p class="flex flex-wrap gap-1.5 tabular-nums">
                    <span class="sr-only"
                        >{{ count(quiz.question_count, 'word') }},
                    </span>
                    <ModeBadge :mode="quiz.mode" />
                    <span class="chip"
                        >{{ quiz.seconds_per_question }} s per word</span
                    >
                    <span class="chip"
                        >{{ quiz.upvotes_count }}
                        {{
                            quiz.upvotes_count === 1 ? 'upvote' : 'upvotes'
                        }}</span
                    >
                    <span class="chip"
                        >{{ quiz.runs_count }}
                        {{ quiz.runs_count === 1 ? 'play' : 'plays' }}</span
                    >
                </p>
            </div>
        </div>
        <div
            class="mt-auto flex items-center justify-between gap-3 border-t pt-3 text-sm"
        >
            <CreatorRow :creator="quiz.creator" class="text-muted-foreground" />
            <span class="shrink-0 font-bold" aria-hidden="true"
                >Play quiz →</span
            >
        </div>
    </article>
</template>
