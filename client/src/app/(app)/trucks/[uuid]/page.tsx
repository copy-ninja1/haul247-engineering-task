"use client";

import { use } from "react";
import { PageHeader } from "@/components/design-system/PageHeader";
import { StatusChip } from "@/components/design-system/StatusChip";
import { Card } from "@/components/design-system/Card";
import Link from "next/link";
import { EmptyState } from "@/components/design-system/EmptyState";
import { PageSkeleton } from "@/components/design-system/PageSkeleton";
import { ShipmentMap } from "@/components/features/maps/ShipmentMap";
import { useTruckQuery } from "@/services/trucks/trucks.queries";

export default function TruckDetailPage({
  params,
}: {
  params: Promise<{ uuid: string }>;
}) {
  const { uuid } = use(params);
  const { data: truck, isLoading } = useTruckQuery(uuid);

  if (isLoading) return <PageSkeleton />;
  if (!truck) {
    return (
      <EmptyState
        title="Truck not found"
        description="This truck may have been removed or the link is incorrect."
        action={
          <Link
            href="/trucks"
            className="text-accent text-sm font-medium hover:underline"
          >
            Back to trucks →
          </Link>
        }
      />
    );
  }

  return (
    <div>
      <PageHeader
        title={truck.registration_number}
        description={`Capacity: ${truck.capacity_tons}t`}
        actions={<StatusChip status={truck.status} type="truck" />}
      />
      <Card title="Current location" className="mt-4">
        <ShipmentMap
          live={
            truck.current_latitude != null
              ? {
                  lat: truck.current_latitude,
                  lng: truck.current_longitude!,
                  label: "Truck",
                }
              : null
          }
        />
      </Card>
    </div>
  );
}
