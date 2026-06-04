import type { ButtonProps } from "@heroui/react";

export type DesignButtonVariant = "primary" | "secondary" | "ghost" | "danger";

export type DesignButtonProps = Omit<ButtonProps, "variant"> & {
  variant?: DesignButtonVariant;
};
