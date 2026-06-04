"use client";

import { useState } from "react";
import { Select, ListBox } from "@heroui/react";
import { ConfirmModal } from "@/components/design-system/ConfirmModal";
import { formatShipmentStatus } from "@/lib/shipment-labels";
import { getAllowedShipmentStatusTransitions } from "@/lib/shipment-status-transitions";
import type { ShipmentStatus } from "@/types/api";

type ShipmentStatusSelectProps = {
  currentStatus: ShipmentStatus;
  className?: string;
  placeholder?: string;
  onSelect: (status: ShipmentStatus) => void;
  isDisabled?: boolean;
};

export function ShipmentStatusSelect({
  currentStatus,
  className = "w-44",
  placeholder = "Change status",
  onSelect,
  isDisabled,
}: ShipmentStatusSelectProps) {
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [pendingStatus, setPendingStatus] = useState<ShipmentStatus | null>(
    null,
  );
  const options = getAllowedShipmentStatusTransitions(currentStatus);

  if (options.length === 0) {
    return null;
  }

  function handleSelect(status: ShipmentStatus) {
    if (status === "CANCELLED") {
      setPendingStatus(status);
      setConfirmOpen(true);
      return;
    }
    onSelect(status);
  }

  function confirmStatusChange() {
    if (pendingStatus == null) return;
    onSelect(pendingStatus);
    setConfirmOpen(false);
    setPendingStatus(null);
  }

  return (
    <>
      <Select
        key={currentStatus}
        className={className}
        placeholder={placeholder}
        isDisabled={isDisabled}
        onSelectionChange={(key) => {
          if (key) handleSelect(key as ShipmentStatus);
        }}
      >
        <Select.Trigger>
          <Select.Value />
          <Select.Indicator />
        </Select.Trigger>
        <Select.Popover>
          <ListBox>
            {options.map((status) => (
              <ListBox.Item
                key={status}
                id={status}
                textValue={formatShipmentStatus(status)}
              >
                {formatShipmentStatus(status)}
              </ListBox.Item>
            ))}
          </ListBox>
        </Select.Popover>
      </Select>

      <ConfirmModal
        isOpen={confirmOpen}
        onOpenChange={(open) => {
          setConfirmOpen(open);
          if (!open) setPendingStatus(null);
        }}
        title="Change status to Cancelled?"
        cancelLabel="Keep status"
        confirmLabel="Yes, update status"
        isConfirmDisabled={isDisabled}
        onConfirm={confirmStatusChange}
      >
        <p className="text-muted text-sm">
          This will mark the shipment as <strong>Cancelled</strong>. You can
          move it back to Draft later if your workflow allows it.
        </p>
      </ConfirmModal>
    </>
  );
}
