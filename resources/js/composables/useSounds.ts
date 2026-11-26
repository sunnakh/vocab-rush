import { ref } from 'vue';
// Placeholder effects: swap the files in resources/sounds for the real ones.
import failUrl from '../../sounds/fail.wav';
import loopUrl from '../../sounds/game-loop.wav';
import winUrl from '../../sounds/win.wav';

const MUTE_KEY = 'vocab-rush:muted';

// Storage can throw (private mode, disabled storage), so mute falls back to "on sound".
function readMuted(): boolean {
    try {
        return localStorage.getItem(MUTE_KEY) === '1';
    } catch {
        return false;
    }
}

function writeMuted(muted: boolean): void {
    try {
        localStorage.setItem(MUTE_KEY, muted ? '1' : '0');
    } catch {
        // Not persisted; the toggle still works for this page.
    }
}

/** Three sound slots: the in-game loop, fail and win, with a per-device mute toggle. */
export function useSounds() {
    const muted = ref(readMuted());
    let loop: HTMLAudioElement | null = null;

    function play(url: string): void {
        if (!muted.value) {
            void new Audio(url).play().catch(() => {});
        }
    }

    function startLoop(): void {
        if (muted.value) {
            return;
        }

        loop ??= Object.assign(new Audio(loopUrl), { loop: true });
        void loop.play().catch(() => {});
    }

    function stopLoop(): void {
        loop?.pause();
    }

    function toggleMute(): void {
        muted.value = !muted.value;
        writeMuted(muted.value);

        if (muted.value) {
            stopLoop();
        }
    }

    return {
        muted,
        toggleMute,
        startLoop,
        stopLoop,
        playFail: () => play(failUrl),
        playWin: () => play(winUrl),
    };
}
