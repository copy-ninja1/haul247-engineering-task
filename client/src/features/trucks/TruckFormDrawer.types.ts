import { z } from "zod";

export const truckFormSchema = z.object({
  registration_number: z.string().min(3),
  capacity_tons: z.coerce.number().positive(),
});

export type TruckFormData = z.infer<typeof truckFormSchema>;

export type TruckFormDrawerProps = {
  isOpen: boolean;
  onClose: () => void;
};
