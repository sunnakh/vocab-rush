<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    /** Words answered right in the best run. */
    reached: number;
    total: number;
    /** Light empty squares, for dark panels. */
    inverse?: boolean;
    small?: boolean;
}>();

// One square per word; the ones reached take the key colours in W, A, S, D order.
const KEYS = ['bg-key-w', 'bg-key-a', 'bg-key-s', 'bg-key-d'];
const squares = computed(() =>
    Array.from({ length: props.total }, (_, i) =>
        i < props.reached
            ? KEYS[i % KEYS.length]
            : props.inverse
              ? 'bg-white/15'
              : 'bg-muted',
    ),
);
</script>

<template>
    <span class="flex flex-wrap gap-1" aria-hidden="true">
        <span
            v-for="(colour, i) in squares"
            :key="i"
            :class="[
                colour,
                small ? 'size-2 rounded-[2px]' : 'size-3.5 rounded-[4px]',
            ]"
        />
    </span>
</template>
