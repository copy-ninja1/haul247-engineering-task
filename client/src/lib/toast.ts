import { toast as notify, type Id } from "react-toastify";

function show(message: string, variant: "success" | "error"): Id | undefined {
  const trimmed = message.trim();
  if (!trimmed) {
    return undefined;
  }

  return variant === "success"
    ? notify.success(trimmed)
    : notify.error(trimmed);
}

/** Imperative toast API (react-toastify) - safe to call from Axios interceptors. */
export const toast = {
  success: (message: string) => show(message, "success"),
  error: (message: string) => show(message, "error"),
  dismiss: (id?: Id) => notify.dismiss(id),
};
