import { atom } from "jotai";
import { permissionsFromRoles } from "@/lib/permissions";
import { userAtom } from "./user";

export const permissionsAtom = atom((get) => {
  const user = get(userAtom);
  if (!user?.roles?.length) return new Set<string>();
  return permissionsFromRoles(user.roles);
});
