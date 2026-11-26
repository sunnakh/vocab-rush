import { ref } from 'vue';

/** True while a run is on screen, so the layout can step back and leave the game the whole width. */
export const gameFocus = ref(false);
