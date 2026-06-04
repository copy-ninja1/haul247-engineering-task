"use client";

import { Skeleton } from "@heroui/react";

export function ChartSkeleton() {
  return (
    <Skeleton
      className="h-full w-full rounded-lg"
      aria-busy="true"
      aria-label="Loading chart"
    />
  );
}
