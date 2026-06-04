"use client";

import { usePermissions } from "@/hooks/use-permissions";
import { formatShipmentStatus } from "@/lib/shipment-labels";
import { toast } from "@/lib/toast";
import { useUpdateShipmentStatusMutation } from "@/services/shipments/shipments.queries";
import type { Shipment } from "@/types/api";
import { AssignTruckSelect } from "@/features/shipments/AssignTruckSelect";
import { ShipmentStatusSelect } from "@/features/shipments/ShipmentStatusSelect";
import {
  getAllowedShipmentStatusTransitions,
  isTerminalShipmentStatus,
} from "@/lib/shipment-status-transitions";

export function ShipmentDetailActions({ shipment }: { shipment: Shipment }) {
  const { can } = usePermissions();
  const updateStatus = useUpdateShipmentStatusMutation(shipment.uuid);

  if (!can("shipments.update")) return null;

  const canAssignTruck = !isTerminalShipmentStatus(shipment.status);
  const statusOptions = getAllowedShipmentStatusTransitions(shipment.status);

  return (
    <div className="flex flex-wrap gap-2">
      {canAssignTruck ? (
        <AssignTruckSelect
          shipmentUuid={shipment.uuid}
          className="w-44"
          placeholder="Assign truck"
        />
      ) : null}
      {statusOptions.length > 0 ? (
        <ShipmentStatusSelect
          currentStatus={shipment.status}
          isDisabled={updateStatus.isPending}
          onSelect={(status) => {
            updateStatus.mutate(
              { status },
              {
                onSuccess: () => {
                  toast.success(
                    `Status updated to ${formatShipmentStatus(status)}`,
                  );
                },
                onError: (error) => {
                  toast.error(
                    error instanceof Error
                      ? error.message
                      : "Could not update shipment status",
                  );
                },
              },
            );
          }}
        />
      ) : null}
    </div>
  );
}
