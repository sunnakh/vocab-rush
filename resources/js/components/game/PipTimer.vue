<script setup lang="ts">
import { computed } from 'vue';

/**
 * One pip per second of the answer window. The current pip drains smoothly,
 * so even a 2-second timer shows time running out; the last two seconds blink.
 */
const props = defineProps<{
    remainingMs: number;
    totalMs: number;
    /** Light pips for a dark panel. */
    inverse?: boolean;
}>();

const pips = computed(() =>
    Array.from(
        { length: Math.max(1, Math.round(props.totalMs / 1000)) },
        (_, i) =>
            Math.min(1, Math.max(0, (props.remainingMs - i * 1000) / 1000)),
    ),
);
const urgent = computed(
    () => props.remainingMs > 0 && props.remainingMs <= 2000,
);
</script>

<template>
    <div
        class="flex w-full max-w-[34rem] justify-center gap-2 sm:gap-2.5"
        role="timer"
        :aria-label="`${Math.ceil(remainingMs / 1000)} seconds left`"
    >
        <span
            v-for="(fill, i) in pips"
            :key="i"
            class="h-3 max-w-11 flex-1 overflow-hidden rounded-full sm:h-3.5"
            :class="inverse ? 'bg-white/15' : 'bg-border'"
        >
            <span
                class="block h-full rounded-full"
                :class="[
                    inverse ? 'bg-white' : 'bg-foreground',
                    { blink: urgent && fill > 0 && fill < 1 },
                ]"
                :style="{ width: `${fill * 100}%` }"
            />
        </span>
    </div>
</template>

<style scoped>
.blink {
    animation: blink 0.6s steps(1, end) infinite;
}

@keyframes blink {
    50% {
        opacity: 0.25;
    }
}

@media (prefers-reduced-motion: reduce) {
    .blink {
        animation: none;
    }
}
</style>
