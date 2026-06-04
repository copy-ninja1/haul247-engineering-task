import Link from "next/link";
import { Card } from "@/components/design-system/Card";

export default function ForgotPasswordPage() {
  return (
    <Card
      title="Password reset"
      description="Self-service reset is not enabled yet. Contact your administrator."
    >
      <Link href="/login" className="interactive-link text-accent text-sm">
        Back to sign in
      </Link>
    </Card>
  );
}
