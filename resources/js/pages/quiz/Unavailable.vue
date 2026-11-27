<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { home } from '@/routes';

defineProps<{ title: string }>();
</script>

<template>
    <Head :title="title" />
    <div class="flex max-w-xl flex-col items-start gap-4 py-16">
        <p class="chip font-semibold">No longer available</p>
        <h1 class="font-display text-4xl text-muted-foreground line-through">
            {{ title }}
        </h1>
        <p class="text-lg text-muted-foreground">
            Its creator took this quiz down, so it can't be played right now.
        </p>
        <Link :href="home.url()" class="btn btn-primary"
            >Find another quiz</Link
        >
    </div>
</template>
