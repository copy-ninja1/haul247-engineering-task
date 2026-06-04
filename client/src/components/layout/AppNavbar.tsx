"use client";

import { useState } from "react";
import { useTheme } from "next-themes";
import { useSetAtom } from "jotai";
import { Button, Avatar } from "@heroui/react";
import { useAtomValue } from "jotai";
import { commandPaletteOpenAtom } from "@/atoms/ui/sidebar";
import { userAtom } from "@/atoms/auth/user";
import { ConfirmModal } from "@/components/design-system/ConfirmModal";
import { useLogoutMutation } from "@/services/auth/auth.queries";

export function AppNavbar() {
  const { theme, setTheme } = useTheme();
  const user = useAtomValue(userAtom);
  const setPaletteOpen = useSetAtom(commandPaletteOpenAtom);
  const logout = useLogoutMutation();
  const [logoutConfirmOpen, setLogoutConfirmOpen] = useState(false);

  return (
    <header className="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-border bg-surface-elevated/80 px-4 shadow-[var(--shadow-sm)] backdrop-blur-md md:px-6">
      <Button
        variant="ghost"
        size="sm"
        onPress={() => setPaletteOpen(true)}
        className="pressable text-muted"
      >
        Search{" "}
        <kbd className="ml-2 rounded-md border border-border bg-surface px-1.5 py-0.5 font-mono text-[10px] text-muted">
          ⌘K
        </kbd>
      </Button>
      <div className="flex items-center gap-2">
        {user?.roles?.[0] ? (
          <span className="text-muted hidden rounded-full border border-border px-2 py-0.5 text-xs font-medium capitalize sm:inline">
            {user.roles[0]}
          </span>
        ) : null}
        <Button
          variant="ghost"
          size="sm"
          isIconOnly
          className="pressable"
          onPress={() => setTheme(theme === "dark" ? "light" : "dark")}
          aria-label="Toggle theme"
        >
          <span className="inline-block transition-transform duration-200 ease-out active:scale-90">
            {theme === "dark" ? "☀" : "☾"}
          </span>
        </Button>
        <Avatar size="sm">
          <Avatar.Fallback>{user?.name?.slice(0, 2).toUpperCase() ?? "U"}</Avatar.Fallback>
        </Avatar>
        <Button
          variant="ghost"
          size="sm"
          onPress={() => setLogoutConfirmOpen(true)}
          isDisabled={logout.isPending}
        >
          Log out
        </Button>
      </div>

      <ConfirmModal
        isOpen={logoutConfirmOpen}
        onOpenChange={setLogoutConfirmOpen}
        title="Log out?"
        cancelLabel="Stay signed in"
        confirmLabel="Log out"
        isConfirmDisabled={logout.isPending}
        onConfirm={() => {
          logout.mutate();
          setLogoutConfirmOpen(false);
        }}
      >
        <p className="text-muted text-sm">
          You will need to sign in again to access shipments, trucks, and
          settings on this device.
        </p>
      </ConfirmModal>
    </header>
  );
}
