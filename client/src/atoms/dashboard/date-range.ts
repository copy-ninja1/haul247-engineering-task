import { atom } from "jotai";

export const dateRangeAtom = atom<{ from: Date; to: Date }>({
  from: new Date(Date.now() - 30 * 24 * 60 * 60 * 1000),
  to: new Date(),
});

export const selectedMetricsAtom = atom<string[]>([
  "shipments",
  "payments",
  "deliveries",
]);
