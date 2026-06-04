import { z } from "zod";

export const shipmentFormSchema = z.object({
  reference: z.string().min(3),
  origin_address: z.string().min(5),
  destination_address: z.string().min(5),
  cargo_weight_tons: z.coerce.number().min(0).optional(),
  notes: z.string().optional(),
});

export type ShipmentFormData = z.infer<typeof shipmentFormSchema>;

export type ShipmentFormDrawerProps = {
  isOpen: boolean;
  onClose: () => void;
  onCreated: (uuid: string) => void;
};
