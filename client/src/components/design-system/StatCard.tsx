import type { ReactNode } from "react";
import { Card } from "./Card";

export function StatCard({
  label,
  value,
  hint,
}: {
  label: string;
  value: string | number;
  hint?: ReactNode;
}) {
  return (
    <Card className="min-w-[140px]" interactive>
      <p className="text-muted text-xs font-medium uppercase tracking-wide">
        {label}
      </p>
      <p className="text-foreground mt-2 text-2xl font-semibold tabular-nums">
        {value}
      </p>
      {hint ? <p className="text-muted mt-1 text-xs">{hint}</p> : null}
    </Card>
  );
}
