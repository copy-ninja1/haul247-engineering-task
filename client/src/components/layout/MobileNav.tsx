"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { usePermissions } from "@/hooks/use-permissions";
import { cn } from "@/lib/cn";
import { NAV_ITEMS } from "./nav-items";

const MOBILE_NAV = NAV_ITEMS.filter((item) =>
  ["/dashboard", "/shipments", "/tracking", "/payments", "/trucks"].includes(
    item.href,
  ),
);

export function MobileNav() {
  const pathname = usePathname();
  const { can } = usePermissions();

  const visible = MOBILE_NAV.filter(
    (item) => !item.permission || can(item.permission),
  );

  return (
    <nav
      className="fixed inset-x-0 bottom-0 z-50 flex border-t border-border bg-surface-elevated/95 shadow-[0_-4px_24px_oklch(0_0_0/0.06)] backdrop-blur-md lg:hidden dark:shadow-[0_-4px_24px_oklch(0_0_0/0.3)]"
      aria-label="Mobile navigation"
    >
      {visible.map((item) => {
        const active = pathname.startsWith(item.href);
        return (
          <Link
            key={item.href}
            href={item.href}
            className={cn(
              "pressable relative flex flex-1 flex-col items-center gap-0.5 py-2.5 text-[10px] font-medium transition-colors duration-200 ease-out",
              active ? "text-accent" : "text-muted",
            )}
          >
            {active ? (
              <span
                className="bg-accent absolute top-1.5 left-1/2 size-1 -translate-x-1/2 rounded-full"
                aria-hidden
              />
            ) : null}
            <span
              className={cn(
                "text-base leading-none transition-transform duration-200 ease-out",
                active && "scale-110",
              )}
              aria-hidden
            >
              {item.icon}
            </span>
            {item.label}
          </Link>
        );
      })}
    </nav>
  );
}
