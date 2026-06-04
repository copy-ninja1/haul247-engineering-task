import { Input as HeroInput } from "@heroui/react";

export type DesignInputProps = {
  label?: string;
  error?: string;
  className?: string;
} & React.ComponentProps<typeof HeroInput>;
