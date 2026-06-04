"use client";

import { Skeleton } from "@heroui/react";

export function CardGridSkeleton({ count = 6 }: { count?: number }) {
  return (
    <div
      className="grid gap-4 md:grid-cols-2 lg:grid-cols-3"
      aria-busy="true"
      aria-label="Loading cards"
    >
      {Array.from({ length: count }).map((_, index) => (
        <div
          key={index}
          className="space-y-3 rounded-2xl border border-border bg-surface p-4"
        >
          <Skeleton className="h-5 w-32 rounded-md" />
          <Skeleton className="h-4 w-20 rounded-md" />
          <Skeleton className="h-4 w-full rounded-md" />
          <Skeleton className="h-3 w-24 rounded-md" />
          <Skeleton className="h-4 w-36 rounded-md" />
        </div>
      ))}
    </div>
  );
}
