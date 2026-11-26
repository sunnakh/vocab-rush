<script setup lang="ts">
const COLORS = ['#f43f5e', '#f59e0b', '#10b981', '#3b82f6', '#a855f7'];

const pieces = Array.from({ length: 80 }, (_, i) => ({
    left: `${Math.random() * 100}%`,
    delay: `${Math.random() * 0.6}s`,
    duration: `${1.8 + Math.random() * 1.4}s`,
    color: COLORS[i % COLORS.length],
    rotate: `${Math.random() * 360}deg`,
}));
</script>

<template>
    <div
        class="pointer-events-none fixed inset-0 z-50 overflow-hidden"
        aria-hidden="true"
    >
        <span
            v-for="(piece, i) in pieces"
            :key="i"
            class="confetti absolute top-0 h-3 w-2 rounded-sm"
            :style="{
                left: piece.left,
                background: piece.color,
                animationDelay: piece.delay,
                animationDuration: piece.duration,
                rotate: piece.rotate,
            }"
        />
    </div>
</template>

<style scoped>
.confetti {
    transform: translateY(-2rem);
    animation-name: fall;
    animation-timing-function: ease-in;
    animation-fill-mode: forwards;
}

@keyframes fall {
    to {
        transform: translateY(105vh) rotate(720deg);
        opacity: 0.6;
    }
}

@media (prefers-reduced-motion: reduce) {
    .confetti {
        display: none;
    }
}
</style>
