export type NavItem = {
  href: string;
  label: string;
  permission: string | null;
  icon: string;
};

export const NAV_ITEMS: NavItem[] = [
  { href: "/dashboard", label: "Dashboard", permission: null, icon: "◫" },
  { href: "/shipments", label: "Shipments", permission: "shipments.view", icon: "▣" },
  { href: "/trucks", label: "Trucks", permission: "trucks.view", icon: "▤" },
  { href: "/tracking", label: "Tracking", permission: "tracking.view", icon: "◎" },
  { href: "/payments", label: "Payments", permission: "payments.view", icon: "₦" },
  { href: "/audit", label: "Audit", permission: "audit.view", icon: "≡" },
  { href: "/settings", label: "Settings", permission: null, icon: "⚙" },
];
