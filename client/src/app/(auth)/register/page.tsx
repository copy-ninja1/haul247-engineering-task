"use client";

import Link from "next/link";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { Card } from "@/components/design-system/Card";
import { Input } from "@/components/design-system/Input";
import { Button } from "@/components/design-system/Button";
import { useRegisterMutation } from "@/services/auth/auth.queries";
import { registerSchema, type RegisterFormData } from "./register.schema";

export default function RegisterPage() {
  const registerMutation = useRegisterMutation();
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<RegisterFormData>({ resolver: zodResolver(registerSchema) });

  return (
    <Card
      title="Create account"
      description="Join your organization on Freight Ops"
      className="shadow-[var(--shadow-lg)]"
    >
      <form
        className="space-y-4"
        onSubmit={handleSubmit((data) => registerMutation.mutate(data))}
      >
        <Input label="Name" error={errors.name?.message} {...register("name")} />
        <Input
          label="Email"
          type="email"
          error={errors.email?.message}
          {...register("email")}
        />
        <Input
          label="Password"
          type="password"
          error={errors.password?.message}
          {...register("password")}
        />
        <Input
          label="Confirm password"
          type="password"
          error={errors.password_confirmation?.message}
          {...register("password_confirmation")}
        />
        <Button type="submit" fullWidth isDisabled={registerMutation.isPending}>
          Register
        </Button>
      </form>
      <p className="text-muted mt-4 text-center text-sm">
        <Link href="/login" className="interactive-link text-accent">
          Back to sign in
        </Link>
      </p>
    </Card>
  );
}
