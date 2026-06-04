"use client";

import Link from "next/link";
import { Card } from "@/components/design-system/Card";
import { EmptyState } from "@/components/design-system/EmptyState";
import { TableSkeleton } from "@/components/design-system/TableSkeleton";
import { StatusChip } from "@/components/design-system/StatusChip";
import { Button } from "@/components/design-system/Button";
import type { Shipment } from "@/types/api";

export function ActiveBookingsTable({
  shipments,
  isLoading,
  onCreateBooking,
  canCreate,
}: {
  shipments: Shipment[];
  isLoading?: boolean;
  onCreateBooking?: () => void;
  canCreate?: boolean;
}) {
  if (isLoading) {
    return (
      <Card title="Active bookings">
        <TableSkeleton rows={4} columns={4} />
      </Card>
    );
  }

  if (shipments.length === 0) {
    return (
      <Card title="Active bookings">
        <EmptyState
          title="No active bookings"
          description="Create a shipment to start freight operations. After creating, assign a truck and set status to In transit for live tracking."
          action={
            canCreate && onCreateBooking ? (
              <Button onPress={onCreateBooking}>Create booking</Button>
            ) : (
              <Link
                href="/shipments"
                className="bg-surface text-foreground inline-flex rounded-lg border border-border px-4 py-2 text-sm font-medium hover:bg-surface-elevated"
              >
                View all shipments
              </Link>
            )
          }
        />
      </Card>
    );
  }

  return (
    <Card title="Active bookings">
      <div className="overflow-x-auto">
        <table className="w-full min-w-[520px] text-left text-sm">
          <thead>
            <tr className="border-b border-border text-muted">
              <th className="pb-2 pr-4 font-medium">Reference</th>
              <th className="pb-2 pr-4 font-medium">Route</th>
              <th className="pb-2 pr-4 font-medium">Status</th>
              <th className="pb-2 font-medium">Truck</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {shipments.map((s) => (
              <tr key={s.uuid} className="hover:bg-surface/50">
                <td className="py-3 pr-4">
                  <Link
                    href={`/shipments/${s.uuid}`}
                    className="text-accent font-medium hover:underline"
                  >
                    {s.reference}
                  </Link>
                </td>
                <td className="text-muted max-w-[220px] truncate py-3 pr-4">
                  {s.origin_address} → {s.destination_address}
                </td>
                <td className="py-3 pr-4">
                  <StatusChip status={s.status} type="shipment" />
                </td>
                <td className="text-muted py-3">
                  {s.truck?.registration_number ?? "Unassigned"}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <div className="mt-4 flex justify-end">
        <Link
          href="/shipments"
          className="text-accent text-sm font-medium hover:underline"
        >
          View all shipments →
        </Link>
      </div>
    </Card>
  );
}
