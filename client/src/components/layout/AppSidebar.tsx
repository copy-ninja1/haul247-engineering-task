"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useAtom } from "jotai";
import { Button } from "@heroui/react";
import { sidebarCollapsedAtom } from "@/atoms/ui/sidebar";
import { usePermissions } from "@/hooks/use-permissions";
import { cn } from "@/lib/cn";
import { NAV_ITEMS } from "./nav-items";

export function AppSidebar() {
  const pathname = usePathname();
  const [collapsed, setCollapsed] = useAtom(sidebarCollapsedAtom);
  const { can } = usePermissions();

  const visible = NAV_ITEMS.filter(
    (item) => !item.permission || can(item.permission),
  );

  return (
    <aside
      className={cn(
        "fixed inset-y-0 left-0 z-40 hidden flex-col border-r border-border bg-surface-elevated/95 backdrop-blur-sm transition-[width] duration-[250ms] ease-[cubic-bezier(0.23,1,0.32,1)] lg:flex",
        collapsed ? "w-[72px]" : "w-60",
      )}
    >
      <div className="flex h-14 items-center border-b border-border px-4">
        {!collapsed ? (
          <span className="text-foreground text-sm font-semibold tracking-tight">
            Haul247 Ops
          </span>
        ) : (
          <span className="text-accent text-sm font-bold">H</span>
        )}
      </div>
      <nav className="flex-1 space-y-0.5 p-2">
        {visible.map((item) => {
          const active = pathname.startsWith(item.href);
          return (
            <Link
              key={item.href}
              href={item.href}
              className={cn(
                "pressable relative flex items-center rounded-xl px-3 py-2 text-sm font-medium transition-[color,background-color] duration-200 ease-out",
                active
                  ? "bg-accent/10 text-accent"
                  : "text-muted hover:bg-surface hover:text-foreground",
                collapsed && "justify-center px-2",
              )}
              title={collapsed ? item.label : undefined}
            >
              {active ? (
                <span
                  className="bg-accent absolute top-1/2 left-0 h-5 w-0.5 -translate-y-1/2 rounded-full"
                  aria-hidden
                />
              ) : null}
              <span
                className={cn(
                  "w-5 shrink-0 text-center transition-transform duration-200 ease-out",
                  !collapsed && "mr-2",
                  active && "scale-110",
                )}
                aria-hidden
              >
                {item.icon}
              </span>
              {!collapsed ? (
                <span className="truncate">{item.label}</span>
              ) : null}
            </Link>
          );
        })}
      </nav>
      <div className="border-t border-border p-2">
        <Button
          variant="ghost"
          size="sm"
          className="pressable w-full"
          onPress={() => setCollapsed(!collapsed)}
        >
          {collapsed ? "→" : "← Collapse"}
        </Button>
      </div>
    </aside>
  );
}
