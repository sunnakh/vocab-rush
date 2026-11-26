<script setup lang="ts">
const props = defineProps<{
    options: string[];
    desktop: boolean;
    disabled: boolean;
    picked: number | null;
    /** The run ended on this pick: show it in red, everything else greyed out. */
    wrong: boolean;
    /** The slot whose physical key is held down right now. */
    held?: number | null;
}>();

const emit = defineEmits<{ choose: [displayedIndex: number] }>();

const KEYS = ['W', 'A', 'S', 'D'];

// Each key owns a colour, on desktop and touch alike.
const COLOURS = [
    'bg-key-w text-white',
    'bg-key-a text-[#17151f]',
    'bg-key-s text-[#17151f]',
    'bg-key-d text-white',
];

// Desktop mirrors the keys: W centred on top, A / S / D underneath. Touch is a plain 2×2 grid.
const DESKTOP_SLOTS = [
    'col-start-2 row-start-1',
    'col-start-1 row-start-2',
    'col-start-2 row-start-2',
    'col-start-3 row-start-2',
];

function tone(index: number): string {
    if (props.wrong) {
        return index === props.picked
            ? 'bg-danger text-white'
            : 'bg-muted text-muted-foreground';
    }

    const dimmed = props.picked !== null && props.picked !== index;

    return `${COLOURS[index]} ${dimmed ? 'opacity-55' : ''}`;
}
</script>

<template>
    <div
        class="grid w-full gap-2.5 sm:gap-3.5"
        :class="desktop ? 'max-w-5xl grid-cols-3' : 'grid-cols-2'"
    >
        <button
            v-for="(text, index) in options"
            :key="index"
            type="button"
            :disabled="disabled"
            :aria-keyshortcuts="desktop ? KEYS[index] : undefined"
            class="flex flex-col justify-between gap-3 rounded-[1.25rem] p-4 text-left transition-transform duration-75 select-none enabled:active:scale-[0.97] motion-reduce:transition-none sm:px-5"
            :class="[
                desktop ? `${DESKTOP_SLOTS[index]} min-h-28` : 'min-h-32',
                tone(index),
                {
                    'scale-[0.97] ring-4 ring-foreground ring-offset-4 ring-offset-background':
                        !wrong && (held === index || picked === index),
                },
            ]"
            @click="emit('choose', index)"
        >
            <span class="flex w-full items-center justify-between gap-2">
                <span
                    v-if="desktop"
                    class="font-mono text-xl font-medium"
                    aria-hidden="true"
                    >{{ KEYS[index] }}</span
                >
                <span
                    v-if="wrong && picked === index"
                    class="ml-auto inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-0.5 text-xs font-extrabold text-[#b01e15]"
                >
                    <svg
                        aria-hidden="true"
                        class="size-3"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="3.5"
                        stroke-linecap="round"
                    >
                        <path d="M6 6l12 12M18 6L6 18" />
                    </svg>
                    Your pick
                </span>
                <span
                    v-else-if="!wrong && picked === index && disabled"
                    class="ml-auto rounded-full bg-white/25 px-2.5 py-0.5 text-xs font-bold"
                    >Checking…</span
                >
            </span>
            <span class="text-lg leading-snug font-bold sm:text-xl">{{
                text
            }}</span>
        </button>
    </div>
</template>
