"use client";

import { TextField, Label, Input as HeroInput } from "@heroui/react";
import { cn } from "@/lib/cn";
import type { DesignInputProps } from "./Input.types";

export function Input({ label, error, className, ...props }: DesignInputProps) {
  return (
    <TextField
      className={cn(
        "w-full [&_input]:transition-[box-shadow,border-color] [&_input]:duration-200",
        className,
      )}
      isInvalid={Boolean(error)}
    >
      {label ? (
        <Label className="text-foreground text-sm font-medium">{label}</Label>
      ) : null}
      <HeroInput {...props} />
      {error ? (
        <span className="text-danger text-xs mt-1">{error}</span>
      ) : null}
    </TextField>
  );
}
