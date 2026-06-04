"use client";

import { useAtomValue } from "jotai";
import { permissionsAtom } from "@/atoms/auth/permissions";
import { hasPermission } from "@/lib/permissions";

export function usePermissions() {
  const permissions = useAtomValue(permissionsAtom);

  return {
    permissions,
    can: (permission: string) => hasPermission(permissions, permission),
  };
}
