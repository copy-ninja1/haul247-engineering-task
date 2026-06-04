"use client";

import { Modal } from "@heroui/react";
import { Button } from "@/components/design-system/Button";
import { AssignTruckSelect } from "@/features/shipments/AssignTruckSelect";
import type { Shipment } from "@/types/api";

type AssignTruckModalProps = {
  shipment: Shipment | null;
  isOpen: boolean;
  onClose: () => void;
};

export function AssignTruckModal({
  shipment,
  isOpen,
  onClose,
}: AssignTruckModalProps) {
  if (!shipment) return null;

  const currentTruck = shipment.truck?.registration_number;

  return (
    <Modal isOpen={isOpen} onOpenChange={(open) => !open && onClose()}>
      <Modal.Backdrop>
        <Modal.Container size="sm">
          <Modal.Dialog>
            <Modal.Header>
              <Modal.Heading>Assign truck</Modal.Heading>
            </Modal.Header>
            <Modal.Body className="gap-3">
              <p className="text-muted text-sm">
                Shipment <strong className="text-foreground">{shipment.reference}</strong>
                {currentTruck ? (
                  <>
                    {" "}
                    - currently <strong className="text-foreground">{currentTruck}</strong>
                  </>
                ) : (
                  " - no truck assigned"
                )}
              </p>
              <AssignTruckSelect
                shipmentUuid={shipment.uuid}
                requireConfirm
                onAssigned={onClose}
              />
            </Modal.Body>
            <Modal.Footer>
              <Button variant="secondary" onPress={onClose}>
                Cancel
              </Button>
            </Modal.Footer>
          </Modal.Dialog>
        </Modal.Container>
      </Modal.Backdrop>
    </Modal>
  );
}
