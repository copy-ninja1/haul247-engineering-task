"use client";

import Link from "next/link";
import { PageHeader } from "@/components/design-system/PageHeader";
import { Card } from "@/components/design-system/Card";
import { CardGridSkeleton } from "@/components/design-system/CardGridSkeleton";
import { EmptyState } from "@/components/design-system/EmptyState";
import { StatusChip } from "@/components/design-system/StatusChip";
import { useShipmentsQuery } from "@/services/shipments/shipments.queries";

export default function TrackingPage() {
  const { data, isLoading } = useShipmentsQuery({
    per_page: 50,
    status: "IN_TRANSIT",
  });

  const shipments = data?.data ?? [];

  return (
    <div>
      <PageHeader
        title="Live tracking"
        description="Shipments currently in transit - open a load for map and location updates"
      />
      {isLoading ? (
        <CardGridSkeleton count={6} />
      ) : shipments.length === 0 ? (
        <EmptyState
          title="No shipments in transit"
          description="Open a shipment, assign a truck, and set status to In transit. Then record GPS updates on the Tracking tab of the shipment detail page."
          action={
            <Link
              href="/shipments"
              className="bg-accent text-accent-foreground inline-flex rounded-lg px-4 py-2 text-sm font-medium hover:opacity-90"
            >
              Go to shipments
            </Link>
          }
        />
      ) : (
        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
          {shipments.map((s) => (
            <Card key={s.uuid} title={s.reference}>
              <StatusChip status={s.status} type="shipment" />
              <p className="text-muted mt-2 line-clamp-2 text-sm">
                {s.origin_address} → {s.destination_address}
              </p>
              <p className="text-muted mt-1 text-xs">
                Truck: {s.truck?.registration_number ?? "Unassigned"}
              </p>
              <Link
                href={`/shipments/${s.uuid}`}
                className="text-accent mt-3 inline-block text-sm font-medium hover:underline"
              >
                View live map & history →
              </Link>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}
