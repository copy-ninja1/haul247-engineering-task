import { atomWithStorage } from "jotai/utils";

export const sidebarCollapsedAtom = atomWithStorage(
  "freight_sidebar_collapsed",
  false,
);

export const commandPaletteOpenAtom = atomWithStorage(
  "freight_command_palette",
  false,
);
