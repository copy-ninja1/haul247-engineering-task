import { atomWithStorage } from "jotai/utils";

export type SessionState = {
  accessToken: string;
  refreshToken: string | null;
  expiresAt: number;
} | null;

export const sessionAtom = atomWithStorage<SessionState>(
  "freight_session",
  null,
);
