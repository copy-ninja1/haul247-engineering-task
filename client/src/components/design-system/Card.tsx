"use client";

import { Surface } from "@heroui/react";
import { cn } from "@/lib/cn";
import type { ReactNode } from "react";

export function Card({
  children,
  className,
  title,
  description,
  interactive,
}: {
  children: ReactNode;
  className?: string;
  title?: string;
  description?: string;

  interactive?: boolean;
}) {
  return (
    <Surface
      variant="secondary"
      className={cn(
        "rounded-2xl border border-border bg-surface-elevated p-5 shadow-[var(--shadow-sm)]",
        "ring-1 ring-foreground/[0.03] dark:ring-white/[0.04]",
        interactive && "hover-lift",
        className,
      )}
    >
      {title ? (
        <div className="mb-4">
          <h3 className="text-foreground text-sm font-semibold tracking-tight">
            {title}
          </h3>
          {description ? (
            <p className="text-muted mt-1 text-xs leading-relaxed">{description}</p>
          ) : null}
        </div>
      ) : null}
      {children}
    </Surface>
  );
}
