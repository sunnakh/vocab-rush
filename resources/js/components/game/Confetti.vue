<script setup lang="ts">
/** Win confetti made of falling letters in the four key colours. */
const COLORS = ['var(--key-w)', 'var(--key-a)', 'var(--key-s)', 'var(--key-d)'];
const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

const pieces = Array.from({ length: 70 }, (_, i) => ({
    letter: LETTERS[Math.floor(Math.random() * LETTERS.length)],
    left: `${Math.random() * 100}%`,
    size: `${1 + Math.random() * 1.75}rem`,
    delay: `${Math.random() * 0.7}s`,
    duration: `${2 + Math.random() * 1.6}s`,
    color: COLORS[i % COLORS.length],
    spin: `${(Math.random() > 0.5 ? 1 : -1) * (180 + Math.random() * 360)}deg`,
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
            class="letter absolute top-0 font-display"
            :style="{
                left: piece.left,
                fontSize: piece.size,
                color: piece.color,
                animationDelay: piece.delay,
                animationDuration: piece.duration,
                '--spin': piece.spin,
            }"
            >{{ piece.letter }}</span
        >
    </div>
</template>

<style scoped>
.letter {
    transform: translateY(-3rem);
    animation-name: fall;
    animation-timing-function: cubic-bezier(0.3, 0.1, 0.7, 1);
    animation-fill-mode: forwards;
}

@keyframes fall {
    to {
        transform: translateY(110vh) rotate(var(--spin));
    }
}

@media (prefers-reduced-motion: reduce) {
    .letter {
        display: none;
    }
}
</style>
