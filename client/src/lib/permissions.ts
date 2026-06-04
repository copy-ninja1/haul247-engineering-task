const ROLE_PERMISSIONS: Record<string, string[]> = {
  super_admin: [
    "shipments.view",
    "shipments.create",
    "shipments.update",
    "shipments.delete",
    "trucks.view",
    "trucks.create",
    "trucks.update",
    "trucks.delete",
    "payments.view",
    "payments.create",
    "payments.update",
    "tracking.view",
    "tracking.create",
    "users.manage",
    "audit.view",
  ],
  admin: [
    "shipments.view",
    "shipments.create",
    "shipments.update",
    "shipments.delete",
    "trucks.view",
    "trucks.create",
    "trucks.update",
    "trucks.delete",
    "payments.view",
    "payments.create",
    "payments.update",
    "tracking.view",
    "tracking.create",
    "users.manage",
    "audit.view",
  ],
  operator: [
    "shipments.view",
    "shipments.create",
    "shipments.update",
    "trucks.view",
    "trucks.create",
    "trucks.update",
    "tracking.view",
    "tracking.create",
  ],
  driver: ["shipments.view", "tracking.view", "tracking.create"],
  finance: [
    "shipments.view",
    "payments.view",
    "payments.create",
    "payments.update",
  ],
};

export function permissionsFromRoles(roles: string[]): Set<string> {
  const perms = new Set<string>();
  for (const role of roles) {
    for (const p of ROLE_PERMISSIONS[role] ?? []) {
      perms.add(p);
    }
  }
  return perms;
}

export function hasPermission(
  permissions: Set<string>,
  permission: string,
): boolean {
  return permissions.has(permission);
}
