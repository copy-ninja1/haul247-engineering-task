import { AuthBootstrap } from "@/components/features/auth/AuthBootstrap";
import { AppShell } from "@/components/layout/AppShell";

export default function AppLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <AuthBootstrap>
      <AppShell>{children}</AppShell>
    </AuthBootstrap>
  );
}
