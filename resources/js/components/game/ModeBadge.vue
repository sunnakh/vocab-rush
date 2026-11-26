<script setup lang="ts">
defineProps<{ mode: 'strict' | 'casual' }>();
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold tracking-wide uppercase"
        :class="
            mode === 'strict'
                ? 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300'
                : 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300'
        "
    >
        {{ mode === 'strict' ? 'Strict' : 'Casual' }}
    </span>
</template>
