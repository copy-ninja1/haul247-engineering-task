import Link from "next/link";

export default function HomePage() {
  return (
    <main className="bg-surface flex min-h-screen flex-col items-center justify-center px-6 py-16">
      <div className="max-w-lg text-center">
        <p className="text-accent text-sm font-semibold uppercase tracking-wide">
          Haul247 · Freight Ops
        </p>
        <h1 className="text-foreground mt-3 text-3xl font-semibold tracking-tight">
          Logistics operations dashboard
        </h1>
        <p className="text-muted mt-4 text-base leading-relaxed">
          Manage freight bookings, fleet trucks, live tracking, Paystack
          payments, and AI delay risk analysis - connected to the Laravel API in
          this assessment.
        </p>
        <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
          <Link
            href="/login"
            className="bg-accent text-accent-foreground rounded-lg px-6 py-2.5 text-sm font-medium hover:opacity-90"
          >
            Sign in to dashboard
          </Link>
          <Link
            href="/login"
            className="text-muted rounded-lg border border-border px-6 py-2.5 text-sm font-medium hover:bg-surface-elevated"
          >
            Demo: operator@gmail.com
          </Link>
        </div>
        <p className="text-muted mt-6 text-xs">
          API docs:{" "}
          <a
            href="http://localhost:8000/docs/api"
            className="text-accent hover:underline"
            target="_blank"
            rel="noreferrer"
          >
            localhost:8000/docs/api
          </a>
        </p>
      </div>
    </main>
  );
}
