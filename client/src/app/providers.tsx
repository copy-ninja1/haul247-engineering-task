"use client";

import type { ReactNode } from "react";
import { AppToaster } from "@/components/ui/AppToaster";
import { QueryProvider } from "@/providers/query-provider";
import { ThemeProvider } from "@/providers/theme-provider";
import { JotaiProvider } from "@/providers/jotai-provider";

export function AppProviders({ children }: { children: ReactNode }) {
  return (
    <ThemeProvider>
      <JotaiProvider>
        <QueryProvider>
          {children}
          <AppToaster />
        </QueryProvider>
      </JotaiProvider>
    </ThemeProvider>
  );
}
