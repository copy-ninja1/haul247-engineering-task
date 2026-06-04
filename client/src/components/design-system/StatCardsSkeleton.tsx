"use client";

import { Skeleton } from "@heroui/react";

export function StatCardsSkeleton({ count = 4 }: { count?: number }) {
  return (
    <div
      className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
      aria-busy="true"
      aria-label="Loading stats"
    >
      {Array.from({ length: count }).map((_, index) => (
        <div
          key={index}
          className="rounded-2xl border border-border bg-surface p-4"
        >
          <Skeleton className="h-3 w-24 rounded-md" />
          <Skeleton className="mt-3 h-8 w-16 rounded-lg" />
          <Skeleton className="mt-2 h-3 w-32 rounded-md" />
        </div>
      ))}
    </div>
  );
}
