<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Toaster } from '@/components/ui/sonner';
import { home } from '@/routes';
</script>

<template>
    <div class="min-h-screen bg-background text-foreground">
        <header
            class="sticky top-0 z-10 flex h-14 items-center gap-4 border-b bg-background/90 px-4 backdrop-blur"
        >
            <Link :href="home.url()" class="text-lg font-bold tracking-tight"
                >Vocab Rush</Link
            >
        </header>

        <div class="mx-auto max-w-6xl px-4 py-6">
            <main class="min-w-0">
                <slot />
            </main>
        </div>
        <Toaster />
    </div>
</template>
