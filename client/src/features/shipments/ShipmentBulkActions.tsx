"use client";

import { useState } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/design-system/Button";
import { ConfirmModal } from "@/components/design-system/ConfirmModal";
import { ShipmentStatusSelect } from "@/features/shipments/ShipmentStatusSelect";
import { AssignTruckModal } from "@/features/shipments/AssignTruckModal";
import { toast } from "@/lib/toast";
import { queryKeys } from "@/lib/query-keys";
import {
  getBulkAllowedShipmentStatusTransitions,
  isTerminalShipmentStatus,
} from "@/lib/shipment-status-transitions";
import * as shipmentsApi from "@/services/shipments/shipments.api";
import { useCancelShipmentMutation } from "@/services/shipments/shipments.queries";
import type { Shipment, ShipmentStatus } from "@/types/api";

type ShipmentBulkActionsProps = {
  selected: Shipment[];
};

export function ShipmentBulkActions({ selected }: ShipmentBulkActionsProps) {
  const qc = useQueryClient();
  const cancelMutation = useCancelShipmentMutation();
  const [cancelConfirmOpen, setCancelConfirmOpen] = useState(false);
  const [statusConfirmOpen, setStatusConfirmOpen] = useState(false);
  const [pendingStatus, setPendingStatus] = useState<ShipmentStatus | null>(
    null,
  );
  const [assignOpen, setAssignOpen] = useState(false);
  const singleShipment = selected.length === 1 ? selected[0] : null;
  const canAssignSingle =
    singleShipment != null &&
    !isTerminalShipmentStatus(singleShipment.status);
  const bulkStatusOptions = getBulkAllowedShipmentStatusTransitions(
    selected.map((s) => s.status),
  );
  const mixedStatuses =
    selected.length > 1 && new Set(selected.map((s) => s.status)).size > 1;
  const cancellable = selected.filter(
    (s) => s.status !== "CANCELLED" && s.status !== "DELIVERED",
  );
  const currentStatus = selected[0]?.status;

  async function applyBulkStatus(status: ShipmentStatus) {
    const results = await Promise.allSettled(
      selected.map((s) => shipmentsApi.updateShipmentStatus(s.uuid, status)),
    );

    const failed = results.filter((r) => r.status === "rejected").length;
    const succeeded = results.length - failed;

    if (succeeded > 0) {
      await qc.invalidateQueries({ queryKey: queryKeys.shipments.all });
      toast.success(
        succeeded === 1
          ? "Shipment status updated"
          : `${succeeded} shipments updated`,
      );
    }
    if (failed > 0) {
      const rejected = results.find(
        (r): r is PromiseRejectedResult => r.status === "rejected",
      );
      toast.error(
        rejected?.reason instanceof Error
          ? rejected.reason.message
          : `Could not update ${failed} shipment${failed === 1 ? "" : "s"}`,
      );
    }
  }

  function confirmCancelShipments() {
    cancellable.forEach((s) => {
      cancelMutation.mutate(
        { uuid: s.uuid },
        {
          onSuccess: () => {
            toast.success(
              cancellable.length === 1
                ? "Shipment cancelled"
                : "Shipments cancelled",
            );
          },
          onError: (error) => {
            toast.error(
              error instanceof Error
                ? error.message
                : "Could not cancel shipment",
            );
          },
        },
      );
    });
    setCancelConfirmOpen(false);
  }

  function requestBulkStatus(status: ShipmentStatus) {
    if (status === "CANCELLED") {
      setPendingStatus(status);
      setStatusConfirmOpen(true);
      return;
    }
    void applyBulkStatus(status);
  }

  function confirmBulkStatus() {
    if (pendingStatus == null) return;
    void applyBulkStatus(pendingStatus);
    setStatusConfirmOpen(false);
    setPendingStatus(null);
  }

  return (
    <>
      <div className="flex flex-wrap items-center gap-2">
        {mixedStatuses ? (
          <span className="text-muted text-sm">
            Select shipments with the same status to change status in bulk
          </span>
        ) : null}
        {!mixedStatuses &&
        bulkStatusOptions.length > 0 &&
        currentStatus != null ? (
          <ShipmentStatusSelect
            currentStatus={currentStatus}
            className="w-48"
            placeholder="Change status"
            onSelect={requestBulkStatus}
          />
        ) : null}
        {canAssignSingle ? (
          <Button
            variant="secondary"
            size="sm"
            onPress={() => setAssignOpen(true)}
          >
            Assign truck
          </Button>
        ) : null}
        {cancellable.length > 0 ? (
          <Button
            variant="danger"
            size="sm"
            isDisabled={cancelMutation.isPending}
            onPress={() => setCancelConfirmOpen(true)}
          >
            Cancel shipments
          </Button>
        ) : null}
      </div>

      <AssignTruckModal
        shipment={singleShipment}
        isOpen={assignOpen}
        onClose={() => setAssignOpen(false)}
      />

      <ConfirmModal
        isOpen={cancelConfirmOpen}
        onOpenChange={setCancelConfirmOpen}
        title="Cancel shipments?"
        cancelLabel="Keep shipments"
        confirmLabel="Yes, cancel shipments"
        isConfirmDisabled={cancelMutation.isPending}
        onConfirm={confirmCancelShipments}
      >
        <p className="text-muted text-sm">
          This will set{" "}
          {cancellable.length === 1
            ? "the selected shipment"
            : `${cancellable.length} selected shipments`}{" "}
          to <strong>Cancelled</strong>. This is not the same as clearing your
          row selection.
        </p>
      </ConfirmModal>

      <ConfirmModal
        isOpen={statusConfirmOpen}
        onOpenChange={(open) => {
          setStatusConfirmOpen(open);
          if (!open) setPendingStatus(null);
        }}
        title="Change status to Cancelled?"
        cancelLabel="Keep status"
        confirmLabel="Yes, update status"
        onConfirm={confirmBulkStatus}
      >
        <p className="text-muted text-sm">
          This will set{" "}
          {selected.length === 1
            ? "the selected shipment"
            : `${selected.length} selected shipments`}{" "}
          to <strong>Cancelled</strong>.
        </p>
      </ConfirmModal>
    </>
  );
}
