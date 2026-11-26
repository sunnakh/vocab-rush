<script setup lang="ts">
/** The rules of a run, in the order a player meets them. */
const STEPS = [
    {
        title: 'Count down',
        text: '3, 2, 1. The timer starts only when the first word appears.',
        tone: 'bg-key-w text-white',
    },
    {
        title: 'Pick the meaning',
        text: 'Four meanings, one right. Answer with W, A, S or D, or tap. Each word gets 2 to 10 seconds.',
        tone: 'bg-key-a text-[#17151f]',
    },
    {
        title: 'Get every word right',
        text: 'A wrong pick, a timeout or leaving the tab ends the run. Clear every word to pass.',
        tone: 'bg-key-s text-[#17151f]',
    },
];
</script>

<template>
    <section aria-labelledby="how-title" class="space-y-5">
        <h2 id="how-title" class="font-display text-3xl">How a run works</h2>
        <ol class="grid gap-3 md:grid-cols-3">
            <li
                v-for="(step, i) in STEPS"
                :key="step.title"
                class="flex flex-col gap-3 rounded-2xl border-2 bg-card p-5"
            >
                <span
                    class="grid size-10 place-items-center rounded-xl font-display text-xl"
                    :class="step.tone"
                    aria-hidden="true"
                    >{{ i + 1 }}</span
                >
                <h3 class="font-display text-xl">{{ step.title }}</h3>
                <p class="text-muted-foreground">{{ step.text }}</p>
            </li>
        </ol>
        <ul class="space-y-2 text-sm text-muted-foreground">
            <li class="flex items-center gap-2.5">
                <span
                    class="shrink-0 rounded-full bg-foreground px-2.5 py-0.5 text-[0.8125rem] font-bold text-background"
                    >Strict</span
                >
                The server keeps time and checks every answer.
            </li>
            <li class="flex items-center gap-2.5">
                <span
                    class="shrink-0 rounded-full bg-casual px-2.5 py-0.5 text-[0.8125rem] font-bold text-foreground"
                    >Casual</span
                >
                Answers are checked instantly in your browser.
            </li>
        </ul>
    </section>
</template>
