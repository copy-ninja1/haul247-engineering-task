"use client";

import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { Modal } from "@heroui/react";
import { Input } from "@/components/design-system/Input";
import { Button } from "@/components/design-system/Button";
import { useCreateTruckMutation } from "@/services/trucks/trucks.queries";
import {
  truckFormSchema,
  type TruckFormData,
  type TruckFormDrawerProps,
} from "./TruckFormDrawer.types";

export function TruckFormDrawer({ isOpen, onClose }: TruckFormDrawerProps) {
  const create = useCreateTruckMutation();
  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<TruckFormData>({ resolver: zodResolver(truckFormSchema) });

  return (
    <Modal isOpen={isOpen} onOpenChange={(open) => !open && onClose()}>
      <Modal.Backdrop>
        <Modal.Container>
          <Modal.Dialog>
            <Modal.Header>
              <Modal.Heading>Add truck</Modal.Heading>
            </Modal.Header>
            <Modal.Body>
              <form
                id="truck-form"
                className="space-y-4"
                onSubmit={handleSubmit(async (data) => {
                  await create.mutateAsync(data);
                  reset();
                  onClose();
                })}
              >
                <Input
                  label="Registration"
                  error={errors.registration_number?.message}
                  {...register("registration_number")}
                />
                <Input
                  label="Capacity (tons)"
                  type="number"
                  error={errors.capacity_tons?.message}
                  {...register("capacity_tons")}
                />
              </form>
            </Modal.Body>
            <Modal.Footer>
              <Button variant="ghost" onPress={onClose}>
                Cancel
              </Button>
              <Button type="submit" form="truck-form">
                Save
              </Button>
            </Modal.Footer>
          </Modal.Dialog>
        </Modal.Container>
      </Modal.Backdrop>
    </Modal>
  );
}
