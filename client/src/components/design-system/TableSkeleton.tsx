"use client";

import { Skeleton } from "@heroui/react";

export function TableSkeleton({
  rows = 5,
  columns = 4,
}: {
  rows?: number;
  columns?: number;
}) {
  return (
    <div
      className="space-y-3 rounded-xl border border-border bg-surface/50 p-4"
      aria-busy="true"
      aria-label="Loading table"
    >
      <div className="flex gap-4 border-b border-border pb-3">
        {Array.from({ length: columns }).map((_, index) => (
          <Skeleton key={index} className="h-4 flex-1 rounded-md" />
        ))}
      </div>
      {Array.from({ length: rows }).map((_, rowIndex) => (
        <div key={rowIndex} className="flex gap-4">
          {Array.from({ length: columns }).map((_, colIndex) => (
            <Skeleton key={colIndex} className="h-4 flex-1 rounded-md" />
          ))}
        </div>
      ))}
    </div>
  );
}
