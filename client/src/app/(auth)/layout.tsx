import type { ReactNode } from "react";
import { FadeIn } from "@/components/motion/FadeIn";

export default function AuthLayout({ children }: { children: ReactNode }) {
  return (
    <div className="relative flex min-h-screen">
      <div className="auth-mesh absolute inset-0 -z-10" aria-hidden />
      <div
        className="auth-grid pointer-events-none absolute inset-0 -z-10 hidden lg:block"
        aria-hidden
      />

      <aside className="relative hidden w-[44%] max-w-xl flex-col justify-between border-r border-border/60 p-10 lg:flex xl:p-14">
        <div>
          <p className="text-accent text-xs font-semibold uppercase tracking-[0.2em]">
            Haul247
          </p>
          <h1 className="text-foreground mt-6 text-3xl font-semibold tracking-tight xl:text-4xl">
            Freight operations,
            <br />
            <span className="text-muted">without the friction.</span>
          </h1>
          <p className="text-muted mt-4 max-w-sm text-sm leading-relaxed">
            Bookings, fleet tracking, payments, and audit - one workspace for
            your logistics team.
          </p>
        </div>
        <ul className="text-muted space-y-3 text-sm">
          <li className="flex items-center gap-2">
            <span className="bg-accent/15 text-accent flex size-6 items-center justify-center rounded-full text-xs">
              ✓
            </span>
            Live shipment tracking
          </li>
          <li className="flex items-center gap-2">
            <span className="bg-accent/15 text-accent flex size-6 items-center justify-center rounded-full text-xs">
              ✓
            </span>
            Role-based access control
          </li>
          <li className="flex items-center gap-2">
            <span className="bg-accent/15 text-accent flex size-6 items-center justify-center rounded-full text-xs">
              ✓
            </span>
            Payment reconciliation
          </li>
        </ul>
      </aside>

      <div className="flex flex-1 items-center justify-center p-4 sm:p-6 lg:p-10">
        <FadeIn className="enter-fade w-full max-w-md">{children}</FadeIn>
      </div>
    </div>
  );
}
