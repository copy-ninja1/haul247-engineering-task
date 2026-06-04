"use client";

import { useLayoutEffect } from "react";
import { useSetAtom } from "jotai";
import { userAtom } from "@/atoms/auth/user";
import { useMeQuery } from "@/services/auth/auth.queries";

export function AuthBootstrap({ children }: { children: React.ReactNode }) {
  const { data } = useMeQuery(true, { refetchOnMount: "always" });
  const setUser = useSetAtom(userAtom);

  useLayoutEffect(() => {
    if (data) setUser(data);
  }, [data, setUser]);

  return <>{children}</>;
}
