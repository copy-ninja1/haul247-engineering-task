"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  Tooltip,
  ResponsiveContainer,
  PieChart,
  Pie,
  Cell,
} from "recharts";
import { PageHeader } from "@/components/design-system/PageHeader";
import { StatCard } from "@/components/design-system/StatCard";
import { StatCardsSkeleton } from "@/components/design-system/StatCardsSkeleton";
import { ChartSkeleton } from "@/components/design-system/ChartSkeleton";
import { EmptyState } from "@/components/design-system/EmptyState";
import { Card } from "@/components/design-system/Card";
import { Button } from "@/components/design-system/Button";
import { DemoTourBanner } from "@/components/layout/DemoTourBanner";
import { ActiveBookingsTable } from "@/features/dashboard/ActiveBookingsTable";
import { ShipmentFormDrawer } from "@/features/shipments/ShipmentFormDrawer";
import { usePermissions } from "@/hooks/use-permissions";
import { useShipmentsQuery } from "@/services/shipments/shipments.queries";
import { usePaymentsQuery } from "@/services/payments/payments.queries";
import {
  ACTIVE_SHIPMENT_STATUSES,
  formatShipmentStatus,
} from "@/lib/shipment-labels";

const PIE_COLORS = ["#6366f1", "#22c55e", "#f59e0b", "#ef4444", "#94a3b8"];

export default function DashboardPage() {
  const [drawerOpen, setDrawerOpen] = useState(false);
  const router = useRouter();
  const { can } = usePermissions();
  const shipments = useShipmentsQuery({ per_page: 100 });
  const payments = usePaymentsQuery({ per_page: 50 });

  const rows = shipments.data?.data ?? [];
  const activeBookings = rows.filter((s) =>
    ACTIVE_SHIPMENT_STATUSES.includes(s.status),
  );

  const statusCounts = rows.reduce<Record<string, number>>((acc, s) => {
    const label = formatShipmentStatus(s.status);
    acc[label] = (acc[label] ?? 0) + 1;
    return acc;
  }, {});

  const pieData = Object.entries(statusCounts).map(([name, value]) => ({
    name,
    value,
  }));

  const barData = Object.entries(
    (payments.data?.data ?? []).reduce<Record<string, number>>((acc, p) => {
      const day = p.created_at?.slice(0, 10) ?? "unknown";
      acc[day] = (acc[day] ?? 0) + p.amount_kobo / 100;
      return acc;
    }, {}),
  )
    .slice(-7)
    .map(([date, amount]) => ({ date, amount }));

  const pendingPayments =
    payments.data?.data.filter((p) => p.status === "PENDING").length ?? 0;

  const isLoading = shipments.isLoading || payments.isLoading;

  return (
    <div>
      <PageHeader
        title="Operations dashboard"
        description="Active freight bookings, payments, and fleet overview"
        actions={
          can("shipments.create") ? (
            <Button onPress={() => setDrawerOpen(true)}>New booking</Button>
          ) : null
        }
      />
      <DemoTourBanner />
      {isLoading ? (
        <div className="mb-6">
          <StatCardsSkeleton count={4} />
        </div>
      ) : (
        <div className="stagger-children mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <StatCard
            label="Active bookings"
            value={activeBookings.length}
            hint="Pending, accepted, in transit"
          />
          <StatCard
            label="In transit"
            value={rows.filter((s) => s.status === "IN_TRANSIT").length}
            hint="Live loads on the road"
          />
          <StatCard
            label="Delivered"
            value={rows.filter((s) => s.status === "DELIVERED").length}
          />
          <StatCard
            label="Pending payments"
            value={pendingPayments}
            hint={
              pendingPayments > 0 ? (
                <Link href="/payments" className="text-accent hover:underline">
                  Reconcile in Payments →
                </Link>
              ) : (
                "All clear"
              )
            }
          />
        </div>
      )}

      <div className="mb-6">
        <ActiveBookingsTable
          shipments={activeBookings.slice(0, 8)}
          isLoading={shipments.isLoading}
          onCreateBooking={() => setDrawerOpen(true)}
          canCreate={can("shipments.create")}
        />
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <Card title="Shipment status mix">
          <div className="h-64">
            {shipments.isLoading ? (
              <ChartSkeleton />
            ) : pieData.length > 0 ? (
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie
                    data={pieData}
                    dataKey="value"
                    nameKey="name"
                    cx="50%"
                    cy="50%"
                    outerRadius={80}
                    label
                  >
                    {pieData.map((_, i) => (
                      <Cell key={i} fill={PIE_COLORS[i % PIE_COLORS.length]} />
                    ))}
                  </Pie>
                  <Tooltip />
                </PieChart>
              </ResponsiveContainer>
            ) : (
              <EmptyState
                title="No shipment data yet"
                description="Create a shipment to see status distribution here."
              />
            )}
          </div>
        </Card>
        <Card title="Payment volume (₦, last 7 days)">
          <div className="h-64">
            {payments.isLoading ? (
              <ChartSkeleton />
            ) : barData.length > 0 ? (
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={barData}>
                  <XAxis dataKey="date" tick={{ fontSize: 11 }} />
                  <YAxis tick={{ fontSize: 11 }} />
                  <Tooltip />
                  <Bar dataKey="amount" fill="#6366f1" radius={[4, 4, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            ) : (
              <EmptyState
                title="No payment volume yet"
                description="Initiate Paystack checkout from a shipment's Payments tab."
                action={
                  <Link
                    href="/shipments"
                    className="text-accent text-sm font-medium hover:underline"
                  >
                    Browse shipments →
                  </Link>
                }
              />
            )}
          </div>
        </Card>
      </div>

      <ShipmentFormDrawer
        isOpen={drawerOpen}
        onClose={() => setDrawerOpen(false)}
        onCreated={(uuid) => {
          setDrawerOpen(false);
          router.push(`/shipments/${uuid}`);
        }}
      />
    </div>
  );
}
