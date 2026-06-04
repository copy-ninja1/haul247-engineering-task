"use client";

import { Button as HeroButton, type ButtonProps } from "@heroui/react";
import { cn } from "@/lib/cn";
import type {
  DesignButtonProps,
  DesignButtonVariant,
} from "./Button.types";

const variantMap: Record<DesignButtonVariant, ButtonProps["variant"]> = {
  primary: "primary",
  secondary: "secondary",
  ghost: "ghost",
  danger: "danger",
};

export function Button({
  variant = "primary",
  className,
  ...props
}: DesignButtonProps) {
  return (
    <HeroButton
      variant={variantMap[variant]}
      className={cn(
        "pressable font-medium transition-[filter,opacity] duration-200 ease-out",
        className,
      )}
      {...props}
    />
  );
}
