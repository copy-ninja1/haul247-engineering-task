"use client";

import { useState } from "react";
import Link from "next/link";
import { useForm, type UseFormSetError } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { Card } from "@/components/design-system/Card";
import { Input } from "@/components/design-system/Input";
import { Button } from "@/components/design-system/Button";
import { StaggerChildren, StaggerItem } from "@/components/motion/StaggerChildren";
import { ApiError } from "@/services/api-client/errors";
import { useLoginMutation } from "@/services/auth/auth.queries";
import { DEMO_ACCOUNTS } from "@/lib/demo-accounts";
import { cn } from "@/lib/cn";
import { loginSchema, type LoginFormData } from "./login.schema";

function applyLoginErrors(
  error: unknown,
  setError: UseFormSetError<LoginFormData>,
) {
  if (!(error instanceof ApiError)) {
    setError("root", { message: "Something went wrong. Please try again." });
    return;
  }

  const fieldErrors = error.validationErrors;
  if (fieldErrors) {
    for (const field of ["email", "password"] as const) {
      const message = fieldErrors[field]?.[0];
      if (message) {
        setError(field, { message });
      }
    }
  }

  if (!fieldErrors?.email && !fieldErrors?.password) {
    setError("root", { message: error.message });
  }
}

export default function LoginPage() {
  const login = useLoginMutation();
  const [showDemo, setShowDemo] = useState(true);
  const [filledEmail, setFilledEmail] = useState<string | null>(null);
  const {
    register,
    handleSubmit,
    setValue,
    setError,
    clearErrors,
    formState: { errors },
  } = useForm<LoginFormData>({ resolver: zodResolver(loginSchema) });

  const fillDemo = (email: string, password: string) => {
    setValue("email", email, { shouldDirty: true });
    setValue("password", password, { shouldDirty: true });
    setFilledEmail(email);
    clearErrors();
  };

  return (
    <Card
      title="Sign in"
      description="Freight operations platform - use a demo account below"
      className="shadow-[var(--shadow-lg)]"
    >
      {showDemo ? (
        <div className="mb-4 rounded-xl border border-border bg-surface/80 p-3 backdrop-blur-sm">
          <div className="mb-2 flex items-center justify-between">
            <p className="text-foreground text-xs font-semibold uppercase tracking-wide">
              Demo accounts
            </p>
            <button
              type="button"
              className="interactive-link pressable text-muted text-xs"
              onClick={() => setShowDemo(false)}
            >
              Hide
            </button>
          </div>
          <StaggerChildren className="space-y-2">
            {DEMO_ACCOUNTS.map((account) => (
              <StaggerItem key={account.email}>
                <button
                  type="button"
                  className={cn(
                    "pressable w-full rounded-xl border px-3 py-2.5 text-left transition-[border-color,background-color,box-shadow] duration-200 ease-out",
                    filledEmail === account.email
                      ? "border-accent bg-accent/8 shadow-[0_0_0_1px_var(--accent-glow)]"
                      : "border-border hover:border-accent/40 hover:bg-surface-elevated",
                  )}
                  onClick={() => fillDemo(account.email, account.password)}
                >
                  <span className="text-foreground text-sm font-medium">
                    {account.label}
                  </span>
                  <span className="text-muted ml-2 text-xs">
                    {account.role}
                  </span>
                  <p className="text-muted mt-0.5 text-xs leading-relaxed">
                    {account.description}
                  </p>
                </button>
              </StaggerItem>
            ))}
          </StaggerChildren>
          <p className="text-muted mt-2 text-xs">Password for all: password</p>
        </div>
      ) : (
        <button
          type="button"
          className="interactive-link pressable text-accent mb-4 text-sm"
          onClick={() => setShowDemo(true)}
        >
          Show demo accounts
        </button>
      )}

      <form
        className="space-y-4"
        onSubmit={handleSubmit((data) => {
          clearErrors("root");
          void login
            .mutateAsync(data)
            .catch((error) => applyLoginErrors(error, setError));
        })}
      >
        <Input
          label="Email"
          type="email"
          autoComplete="email"
          error={errors.email?.message}
          {...register("email")}
        />
        <Input
          label="Password"
          type="password"
          autoComplete="current-password"
          error={errors.password?.message}
          {...register("password")}
        />
        {errors.root?.message ? (
          <p className="text-danger enter-fade text-sm" role="alert">
            {errors.root.message}
          </p>
        ) : null}
        <Button type="submit" fullWidth isDisabled={login.isPending}>
          {login.isPending ? "Signing in..." : "Sign in"}
        </Button>
      </form>
      <p className="text-muted mt-4 text-center text-sm">
        <Link href="/register" className="interactive-link text-accent">
          Create account
        </Link>
        {" · "}
        <Link href="/forgot-password" className="interactive-link text-accent">
          Forgot password
        </Link>
      </p>
    </Card>
  );
}
