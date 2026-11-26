<script setup lang="ts">
import { computed } from 'vue';
import type { QuizCreator } from '@/types';

/** Who made a quiz: the Vocab Rush mark for the demo quizzes, else the creator's avatar or initials. */
const props = defineProps<{ creator: QuizCreator }>();

const initials = computed(() =>
    props.creator.name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join(''),
);
</script>

<template>
    <span class="flex min-w-0 items-center gap-2">
        <svg
            v-if="creator.official"
            class="size-6 shrink-0"
            viewBox="0 0 32 32"
            aria-hidden="true"
        >
            <rect width="32" height="32" rx="7" fill="#17151f" />
            <rect
                x="12"
                y="7"
                width="8"
                height="8"
                rx="1.5"
                fill="var(--key-w)"
            />
            <rect
                x="3"
                y="17"
                width="8"
                height="8"
                rx="1.5"
                fill="var(--key-a)"
            />
            <rect
                x="12"
                y="17"
                width="8"
                height="8"
                rx="1.5"
                fill="var(--key-s)"
            />
            <rect
                x="21"
                y="17"
                width="8"
                height="8"
                rx="1.5"
                fill="var(--key-d)"
            />
        </svg>
        <img
            v-else-if="creator.avatar_url"
            :src="creator.avatar_url"
            alt=""
            class="size-6 shrink-0 rounded-full"
            referrerpolicy="no-referrer"
        />
        <span
            v-else
            class="grid size-6 shrink-0 place-items-center rounded-full bg-muted text-[0.6875rem] font-bold text-foreground"
            aria-hidden="true"
            >{{ initials }}</span
        >
        <span class="truncate">{{
            creator.official ? 'Vocab Rush' : creator.name
        }}</span>
    </span>
</template>
