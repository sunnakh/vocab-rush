<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BestBar from '@/components/game/BestBar.vue';
import { plays } from '@/routes';
import { show as quizShow } from '@/routes/quizzes';
import type { PlayerHome } from '@/types';

const props = defineProps<{ home: PlayerHome }>();

const user = computed(() => usePage().props.auth.user!);
const firstName = computed(() => user.value.name.split(' ')[0]);
const initials = computed(() =>
    user.value.name
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase(),
);

const next = computed(() => props.home.next);
const returning = computed(() => props.home.record.played > 0);
const lead = computed(() => {
    if (!next.value) {
        return "You've passed every quiz you've played.";
    }

    return next.value.attempts > 0
        ? 'Pick up where you left off.'
        : "Here's one you haven't played yet.";
});

const record = computed(() => [
    { label: 'Played', value: props.home.record.played },
    { label: 'Passed', value: props.home.record.passed },
    { label: 'Runs', value: props.home.record.runs },
]);
</script>

<template>
    <section
        aria-labelledby="welcome-title"
        class="rounded-3xl bg-[#17151f] px-5 py-6 text-[#f4f2fa] sm:px-10 sm:py-9 dark:border-2 dark:border-border"
    >
        <div class="flex items-center gap-4">
            <img
                v-if="user.avatar_url"
                :src="user.avatar_url"
                alt=""
                class="size-12 shrink-0 rounded-full sm:size-14"
                referrerpolicy="no-referrer"
            />
            <span
                v-else
                class="grid size-12 shrink-0 place-items-center rounded-full bg-key-d font-display text-lg text-white sm:size-14"
                aria-hidden="true"
                >{{ initials }}</span
            >
            <div>
                <h1
                    id="welcome-title"
                    class="font-display text-3xl text-balance sm:text-5xl"
                >
                    {{ returning ? 'Welcome back' : 'Welcome' }},
                    {{ firstName }}
                </h1>
                <p class="mt-1 text-[#c9c5d6] sm:text-lg">{{ lead }}</p>
            </div>
        </div>

        <div
            :class="[
                'mt-6 grid gap-4',
                returning && 'lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]',
            ]"
        >
            <div
                v-if="next"
                class="flex flex-col gap-5 rounded-2xl border border-white/10 bg-white/[0.06] p-5"
            >
                <div class="flex gap-4">
                    <div
                        class="flex size-16 shrink-0 flex-col items-center justify-center rounded-xl bg-white/10"
                        aria-hidden="true"
                    >
                        <span class="font-display text-2xl leading-none">{{
                            next.question_count
                        }}</span>
                        <span class="text-[0.6875rem] font-bold">words</span>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-display text-2xl text-balance">
                            {{ next.title }}
                        </h2>
                        <p class="mt-1 text-sm text-[#c9c5d6] tabular-nums">
                            <template v-if="next.attempts > 0"
                                >Best: {{ next.best_reached }} of
                                {{ next.question_count }} right,
                                {{ next.attempts }}
                                {{
                                    next.attempts === 1 ? 'run' : 'runs'
                                }}</template
                            >
                            <template v-else
                                >{{ next.question_count }} words, not played
                                yet</template
                            >
                        </p>
                    </div>
                </div>
                <BestBar
                    v-if="next.attempts > 0"
                    :reached="next.best_reached"
                    :total="next.question_count"
                    inverse
                />
                <Link
                    :href="quizShow.url(next.ulid)"
                    class="btn h-12 self-start border-white bg-white px-6 font-extrabold text-[#17151f] hover:border-white focus-visible:outline-white"
                    >{{ next.attempts > 0 ? 'Play again' : 'Play' }}</Link
                >
            </div>
            <p
                v-else
                class="rounded-2xl border border-white/10 bg-white/[0.06] p-5 font-display text-2xl text-balance"
            >
                Nothing left to beat here. New quizzes show up below as people
                publish them.
            </p>

            <div
                v-if="returning"
                class="flex flex-col gap-4 rounded-2xl border border-white/10 p-5"
            >
                <h2 class="font-display text-xl">Your record</h2>
                <dl class="grid grid-cols-3 gap-3">
                    <div v-for="item in record" :key="item.label">
                        <dt class="text-sm text-[#c9c5d6]">{{ item.label }}</dt>
                        <dd class="font-display text-4xl tabular-nums">
                            {{ item.value }}
                        </dd>
                    </div>
                </dl>
                <Link
                    :href="plays.url()"
                    class="mt-auto self-start text-sm font-semibold underline underline-offset-4 focus-visible:outline-white"
                    >See all your plays</Link
                >
            </div>
        </div>
    </section>
</template>
