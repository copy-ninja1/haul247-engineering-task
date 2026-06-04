"use client";

import { useState } from "react";
import { Select, ListBox } from "@heroui/react";
import { Button } from "@/components/design-system/Button";
import { ConfirmModal } from "@/components/design-system/ConfirmModal";
import { toast } from "@/lib/toast";
import { useAssignTruckMutation } from "@/services/shipments/shipments.queries";
import { useAvailableTrucksQuery } from "@/services/trucks/trucks.queries";

type AssignTruckSelectProps = {
  shipmentUuid: string;
  className?: string;
  placeholder?: string;
  /** When true, user must click Assign after choosing a truck. */
  requireConfirm?: boolean;
  onAssigned?: () => void;
};

export function AssignTruckSelect({
  shipmentUuid,
  className = "w-full",
  placeholder = "Select truck",
  requireConfirm = false,
  onAssigned,
}: AssignTruckSelectProps) {
  const assign = useAssignTruckMutation(shipmentUuid);
  const trucks = useAvailableTrucksQuery();
  const [selectedTruckUuid, setSelectedTruckUuid] = useState<string | null>(
    null,
  );
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [pendingTruckUuid, setPendingTruckUuid] = useState<string | null>(null);

  const pendingTruck = (trucks.data ?? []).find(
    (t) => t.uuid === pendingTruckUuid,
  );

  function requestAssign(truckUuid: string) {
    setPendingTruckUuid(truckUuid);
    setConfirmOpen(true);
  }

  function assignTruck(truckUuid: string) {
    assign.mutate(truckUuid, {
      onSuccess: (shipment) => {
        const registration =
          shipment.truck?.registration_number ?? "Truck";
        toast.success(`${registration} assigned to shipment`);
        setSelectedTruckUuid(null);
        onAssigned?.();
      },
      onError: (error) => {
        toast.error(
          error instanceof Error ? error.message : "Could not assign truck",
        );
      },
    });
  }

  return (
    <div className={requireConfirm ? "flex flex-wrap items-end gap-2" : undefined}>
      <Select
        className={className}
        placeholder={placeholder}
        selectedKey={requireConfirm ? selectedTruckUuid : undefined}
        onSelectionChange={(key) => {
          const truckUuid = key ? String(key) : null;
          if (requireConfirm) {
            setSelectedTruckUuid(truckUuid);
            return;
          }
          if (truckUuid) requestAssign(truckUuid);
        }}
      >
        <Select.Trigger>
          <Select.Value />
          <Select.Indicator />
        </Select.Trigger>
        <Select.Popover>
          <ListBox>
            {(trucks.data ?? []).map((t) => (
              <ListBox.Item
                key={t.uuid}
                id={t.uuid}
                textValue={t.registration_number}
              >
                {t.registration_number}
              </ListBox.Item>
            ))}
          </ListBox>
        </Select.Popover>
      </Select>
      {requireConfirm ? (
        <Button
          size="sm"
          isDisabled={!selectedTruckUuid || assign.isPending}
          onPress={() => {
            if (selectedTruckUuid) requestAssign(selectedTruckUuid);
          }}
        >
          Assign
        </Button>
      ) : null}

      <ConfirmModal
        isOpen={confirmOpen}
        onOpenChange={(open) => {
          setConfirmOpen(open);
          if (!open) setPendingTruckUuid(null);
        }}
        title="Assign truck?"
        cancelLabel="Cancel"
        confirmLabel="Assign truck"
        confirmVariant="primary"
        isConfirmDisabled={!pendingTruckUuid || assign.isPending}
        onConfirm={() => {
          if (pendingTruckUuid) assignTruck(pendingTruckUuid);
          setConfirmOpen(false);
          setPendingTruckUuid(null);
        }}
      >
        <p className="text-muted text-sm">
          Assign{" "}
          <strong className="text-foreground">
            {pendingTruck?.registration_number ?? "this truck"}
          </strong>{" "}
          to this shipment. The previous assignment will be replaced.
        </p>
      </ConfirmModal>
    </div>
  );
}
