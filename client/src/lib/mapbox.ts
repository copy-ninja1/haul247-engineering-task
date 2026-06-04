import { env } from "@/lib/env";

export function getMapboxToken(): string {
  return env.NEXT_PUBLIC_MAPBOX_TOKEN;
}

export function getMapStyle(isDark: boolean): string {
  return isDark
    ? "mapbox://styles/mapbox/dark-v11"
    : "mapbox://styles/mapbox/light-v11";
}
