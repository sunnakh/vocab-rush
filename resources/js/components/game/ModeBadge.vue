<script setup lang="ts">
import type { QuizMode } from '@/types';

defineProps<{ mode: QuizMode }>();
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[0.8125rem] font-bold"
        :class="
            mode === 'strict'
                ? 'bg-foreground text-background'
                : 'bg-casual text-foreground'
        "
        :title="
            mode === 'strict'
                ? 'Strict: the server checks every answer and keeps time.'
                : 'Casual: answers are checked in your browser.'
        "
    >
        {{ mode === 'strict' ? 'Strict' : 'Casual' }}
    </span>
</template>
