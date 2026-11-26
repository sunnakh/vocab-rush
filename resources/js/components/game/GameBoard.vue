<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    options: string[];
    desktop: boolean;
    disabled: boolean;
    picked: number | null;
    wrong: boolean;
}>();

const emit = defineEmits<{ choose: [displayedIndex: number] }>();

const KEYS = ['W', 'A', 'S', 'D'];

// Desktop: W centred on top, A / S / D underneath. Touch: a plain 2×2 grid.
const slots = computed(() =>
    props.options.map((text, index) => ({
        text,
        index,
        key: KEYS[index],
        position: props.desktop
            ? [
                  'row-start-1 col-span-2 col-start-3',
                  'row-start-2 col-span-2 col-start-1',
                  'row-start-2 col-span-2 col-start-3',
                  'row-start-2 col-span-2 col-start-5',
              ][index]
            : '',
    })),
);
</script>

<template>
    <div class="grid gap-3" :class="desktop ? 'grid-cols-6' : 'grid-cols-2'">
        <button
            v-for="slot in slots"
            :key="slot.index"
            type="button"
            :disabled="disabled"
            class="relative flex min-h-20 items-center justify-center rounded-xl border-2 px-4 py-3 text-center text-lg font-medium transition-colors"
            :class="[
                slot.position,
                picked === slot.index
                    ? wrong
                        ? 'border-rose-500 bg-rose-500 text-white'
                        : 'border-primary bg-primary/10'
                    : 'border-border bg-card hover:border-primary/60',
            ]"
            @click="emit('choose', slot.index)"
        >
            <kbd
                v-if="desktop"
                class="absolute top-2 left-2 rounded border px-1.5 text-xs text-muted-foreground"
                >{{ slot.key }}</kbd
            >
            {{ slot.text }}
        </button>
    </div>
</template>
