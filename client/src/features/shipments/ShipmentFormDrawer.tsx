"use client";

import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { Modal } from "@heroui/react";
import { Input } from "@/components/design-system/Input";
import { Button } from "@/components/design-system/Button";
import { useCreateShipmentMutation } from "@/services/shipments/shipments.queries";
import {
  shipmentFormSchema,
  type ShipmentFormData,
  type ShipmentFormDrawerProps,
} from "./ShipmentFormDrawer.types";

export function ShipmentFormDrawer({
  isOpen,
  onClose,
  onCreated,
}: ShipmentFormDrawerProps) {
  const create = useCreateShipmentMutation();
  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<ShipmentFormData>({ resolver: zodResolver(shipmentFormSchema) });

  return (
    <Modal isOpen={isOpen} onOpenChange={(open) => !open && onClose()}>
      <Modal.Backdrop>
        <Modal.Container size="lg">
          <Modal.Dialog>
            <Modal.Header>
              <Modal.Heading>New shipment</Modal.Heading>
            </Modal.Header>
            <Modal.Body>
              <p className="text-muted mb-4 text-sm">
                After creating, assign a truck and update status to start
                tracking and payments.
              </p>
              <form
                id="shipment-form"
                className="space-y-4"
                onSubmit={handleSubmit(async (data) => {
                  const { cargo_weight_tons, ...rest } = data;
                  const result = await create.mutateAsync({
                    ...rest,
                    ...(cargo_weight_tons != null && cargo_weight_tons > 0
                      ? { cargo_weight_tons }
                      : {}),
                  });
                  reset();
                  onCreated(result.uuid);
                })}
              >
                <Input
                  label="Reference"
                  placeholder="e.g. HAU-2026-0042"
                  error={errors.reference?.message}
                  {...register("reference")}
                />
                <Input
                  label="Origin address"
                  placeholder="Lagos Apapa Port"
                  error={errors.origin_address?.message}
                  {...register("origin_address")}
                />
                <Input
                  label="Destination address"
                  placeholder="Abuja Industrial Area"
                  error={errors.destination_address?.message}
                  {...register("destination_address")}
                />
                <Input
                  label="Cargo weight (tons)"
                  type="number"
                  step="0.1"
                  min={0}
                  error={errors.cargo_weight_tons?.message}
                  {...register("cargo_weight_tons")}
                />
                <Input label="Notes (optional)" {...register("notes")} />
              </form>
            </Modal.Body>
            <Modal.Footer>
              <Button variant="ghost" onPress={onClose}>
                Cancel
              </Button>
              <Button
                type="submit"
                form="shipment-form"
                isDisabled={create.isPending}
              >
                Create
              </Button>
            </Modal.Footer>
          </Modal.Dialog>
        </Modal.Container>
      </Modal.Backdrop>
    </Modal>
  );
}
