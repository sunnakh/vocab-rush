<script setup lang="ts">
// The parent decides when this shows (it sets `hidden` / `flex`), so the root sets no display.
import { nextTick, onBeforeUnmount, ref } from 'vue';
import PipTimer from '@/components/game/PipTimer.vue';

/**
 * One sample word to try on the landing page. It waits for "Try one word", runs entirely in the
 * browser, uses a word from no quiz, and is never sent to the server or counted. W / A / S / D
 * only answer while focus is inside it.
 */
const PROMPT = 'Serendipity';
const OPTIONS = [
    'A careful plan',
    'A sudden fear',
    'A happy accident',
    'A long journey',
];
const CORRECT = 2;
const TOTAL_MS = 5000;

const KEYS = ['w', 'a', 's', 'd'];
const SLOTS = [
    'col-start-2 row-start-1',
    'col-start-1 row-start-2',
    'col-start-2 row-start-2',
    'col-start-3 row-start-2',
];
const TONES = [
    'bg-key-w text-white',
    'bg-key-a text-[#17151f]',
    'bg-key-s text-[#17151f]',
    'bg-key-d text-white',
];

const FEEDBACK = {
    idle: 'Five seconds, four meanings.',
    playing: 'Press W, A, S or D, or click.',
    right: 'Right. In a real run, the next word appears.',
    wrong: 'Not that one. In a real run, that ends it.',
    timeout: "Time's up. In a real run, that ends it.",
};

const root = ref<HTMLElement | null>(null);
const state = ref<'idle' | 'playing' | 'right' | 'wrong' | 'timeout'>('idle');
const picked = ref<number | null>(null);
const remainingMs = ref(TOTAL_MS);

let deadline = 0;
let frame = 0;

function tick(): void {
    remainingMs.value = Math.max(0, deadline - performance.now());

    if (remainingMs.value === 0) {
        state.value = 'timeout';

        return;
    }

    frame = requestAnimationFrame(tick);
}

async function play(): Promise<void> {
    cancelAnimationFrame(frame);
    state.value = 'playing';
    picked.value = null;
    deadline = performance.now() + TOTAL_MS;
    tick();
    // The start button is gone now; keep focus in the preview so W / A / S / D answer.
    await nextTick();
    root.value?.focus();
}

function choose(index: number): void {
    if (state.value !== 'playing') {
        return;
    }

    cancelAnimationFrame(frame);
    picked.value = index;
    state.value = index === CORRECT ? 'right' : 'wrong';
}

function onKeydown(event: KeyboardEvent): void {
    if (event.repeat || event.metaKey || event.ctrlKey || event.altKey) {
        return;
    }

    const slot = KEYS.indexOf(event.key.toLowerCase());

    if (slot !== -1 && state.value === 'playing') {
        event.preventDefault();
        choose(slot);
    }
}

onBeforeUnmount(() => cancelAnimationFrame(frame));
</script>

<template>
    <section
        ref="root"
        tabindex="-1"
        aria-label="Try one word"
        class="w-[23rem] shrink-0 flex-col items-center gap-4 rounded-2xl bg-white/[0.06] p-5 outline-none"
        @keydown="onKeydown"
    >
        <p class="self-start text-sm text-[#c9c5d6]">Try one word</p>
        <PipTimer :remaining-ms="remainingMs" :total-ms="TOTAL_MS" inverse />
        <p class="font-display text-4xl">
            {{ state === 'idle' ? '?' : PROMPT }}
        </p>
        <div class="grid w-full grid-cols-3 gap-2">
            <button
                v-for="(text, index) in OPTIONS"
                :key="index"
                type="button"
                :disabled="state !== 'playing'"
                :aria-keyshortcuts="KEYS[index].toUpperCase()"
                class="flex min-h-16 flex-col justify-between gap-1 rounded-xl p-2.5 text-left text-[0.8125rem] leading-tight font-bold transition-opacity focus-visible:outline-white motion-reduce:transition-none"
                :class="[
                    SLOTS[index],
                    picked === index && state === 'wrong'
                        ? 'bg-danger text-white'
                        : TONES[index],
                    state === 'idle' || (picked !== null && picked !== index)
                        ? 'opacity-40'
                        : '',
                    picked === index
                        ? 'ring-2 ring-white ring-offset-2 ring-offset-[#17151f]'
                        : '',
                ]"
                @click="choose(index)"
            >
                <span
                    class="font-mono text-xs font-medium"
                    aria-hidden="true"
                    >{{ KEYS[index].toUpperCase() }}</span
                >
                <template v-if="state !== 'idle'">{{ text }}</template>
            </button>
        </div>
        <div class="flex min-h-9 w-full items-center justify-between gap-3">
            <p class="text-sm text-[#c9c5d6]" aria-live="polite">
                {{ FEEDBACK[state] }}
            </p>
            <button
                v-if="state !== 'playing'"
                type="button"
                class="shrink-0 rounded-lg border-2 px-3 py-1 text-sm font-bold focus-visible:outline-white"
                :class="
                    state === 'idle'
                        ? 'border-white bg-white text-[#17151f]'
                        : 'border-white/30 hover:border-white'
                "
                @click="play"
            >
                {{ state === 'idle' ? 'Try one word' : 'Again' }}
            </button>
        </div>
    </section>
</template>
