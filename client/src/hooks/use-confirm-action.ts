"use client";

import { useCallback, useState } from "react";

export function useConfirmAction<T>() {
  const [isOpen, setIsOpen] = useState(false);
  const [pending, setPending] = useState<T | null>(null);

  const requestConfirm = useCallback((payload: T) => {
    setPending(payload);
    setIsOpen(true);
  }, []);

  const clearConfirm = useCallback(() => {
    setIsOpen(false);
    setPending(null);
  }, []);

  const confirm = useCallback(
    (onConfirm: (payload: T) => void) => {
      if (pending == null) return;
      onConfirm(pending);
      clearConfirm();
    },
    [pending, clearConfirm],
  );

  return {
    isOpen,
    setIsOpen,
    pending,
    requestConfirm,
    clearConfirm,
    confirm,
  };
}
