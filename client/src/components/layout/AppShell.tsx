"use client";

import { useAtom } from "jotai";
import { sidebarCollapsedAtom } from "@/atoms/ui/sidebar";
import { AppSidebar } from "./AppSidebar";
import { AppNavbar } from "./AppNavbar";
import { MobileNav } from "./MobileNav";
import { CommandPalette } from "./CommandPalette";
import { cn } from "@/lib/cn";

export function AppShell({ children }: { children: React.ReactNode }) {
  const [collapsed] = useAtom(sidebarCollapsedAtom);

  return (
    <div className="flex min-h-screen bg-surface">
      <AppSidebar />
      <div
        className={cn(
          "flex min-h-screen flex-1 flex-col transition-[margin] duration-[250ms] ease-[cubic-bezier(0.23,1,0.32,1)]",
          collapsed ? "lg:ml-[72px]" : "lg:ml-60",
        )}
      >
        <AppNavbar />
        <main className="flex-1 p-4 pb-20 md:p-6 lg:pb-6">{children}</main>
      </div>
      <MobileNav />
      <CommandPalette />
    </div>
  );
}
