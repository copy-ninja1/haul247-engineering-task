"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useRouter } from "next/navigation";
import { useSetAtom } from "jotai";
import { queryKeys } from "@/lib/query-keys";
import { clearTokens, storeTokens } from "@/lib/auth-storage";
import { userAtom } from "@/atoms/auth/user";
import { sessionAtom } from "@/atoms/auth/session";
import * as authApi from "./auth.api";
import type { LoginPayload, RegisterPayload } from "./auth.api";

type UseMeQueryOptions = {
  refetchOnMount?: boolean | "always";
};

export function useMeQuery(enabled = true, options?: UseMeQueryOptions) {
  return useQuery({
    queryKey: queryKeys.auth.me,
    queryFn: ({ signal }) => authApi.fetchMe(signal),
    enabled,
    staleTime: 60_000,
    refetchOnMount: options?.refetchOnMount ?? true,
  });
}

export function useLoginMutation() {
  const router = useRouter();
  const queryClient = useQueryClient();
  const setUser = useSetAtom(userAtom);
  const setSession = useSetAtom(sessionAtom);

  return useMutation({
    mutationFn: (payload: LoginPayload) => authApi.login(payload),
    onSuccess: (tokens) => {
      storeTokens(tokens);
      setSession({
        accessToken: tokens.access_token,
        refreshToken: tokens.refresh_token ?? null,
        expiresAt: Date.now() + tokens.expires_in * 1000,
      });
      setUser(tokens.user);
      queryClient.setQueryData(queryKeys.auth.me, tokens.user);
      void queryClient.invalidateQueries({ queryKey: queryKeys.auth.me });
      router.push("/dashboard");
    },
  });
}

export function useRegisterMutation() {
  const router = useRouter();
  const queryClient = useQueryClient();
  const setUser = useSetAtom(userAtom);
  const setSession = useSetAtom(sessionAtom);

  return useMutation({
    mutationFn: (payload: RegisterPayload) => authApi.register(payload),
    onSuccess: (tokens) => {
      storeTokens(tokens);
      setSession({
        accessToken: tokens.access_token,
        refreshToken: tokens.refresh_token ?? null,
        expiresAt: Date.now() + tokens.expires_in * 1000,
      });
      setUser(tokens.user);
      queryClient.setQueryData(queryKeys.auth.me, tokens.user);
      void queryClient.invalidateQueries({ queryKey: queryKeys.auth.me });
      router.push("/dashboard");
    },
  });
}

export function useLogoutMutation() {
  const router = useRouter();
  const queryClient = useQueryClient();
  const setUser = useSetAtom(userAtom);
  const setSession = useSetAtom(sessionAtom);

  return useMutation({
    mutationFn: () => authApi.logout(),
    onSettled: () => {
      clearTokens();
      setUser(null);
      setSession(null);
      queryClient.clear();
      router.push("/login");
    },
  });
}
