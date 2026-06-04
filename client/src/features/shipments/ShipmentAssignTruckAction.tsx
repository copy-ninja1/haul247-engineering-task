"use client";

import { useState } from "react";
import { Button } from "@/components/design-system/Button";
import { AssignTruckModal } from "@/features/shipments/AssignTruckModal";
import { isTerminalShipmentStatus } from "@/lib/shipment-status-transitions";
import type { Shipment } from "@/types/api";

type ShipmentAssignTruckActionProps = {
  shipment: Shipment;
  size?: "sm" | "md";
};

export function ShipmentAssignTruckAction({
  shipment,
  size = "sm",
}: ShipmentAssignTruckActionProps) {
  const [open, setOpen] = useState(false);

  if (isTerminalShipmentStatus(shipment.status)) {
    return (
      <span className="text-muted text-sm">
        {shipment.truck?.registration_number ?? "—"}
      </span>
    );
  }

  return (
    <>
      <Button variant="secondary" size={size} onPress={() => setOpen(true)}>
        Assign truck
      </Button>
      <AssignTruckModal
        shipment={shipment}
        isOpen={open}
        onClose={() => setOpen(false)}
      />
    </>
  );
}
