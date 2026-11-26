<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string }>();
</script>

<template>
    <Head :title="title" />
    <div class="py-20 text-center">
        <p class="text-xl font-semibold">This quiz is no longer available</p>
    </div>
</template>
