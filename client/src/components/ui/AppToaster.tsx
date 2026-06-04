"use client";

import "react-toastify/dist/ReactToastify.css";
import { useTheme } from "next-themes";
import { ToastContainer } from "react-toastify";

export function AppToaster() {
  const { resolvedTheme } = useTheme();

  return (
    <ToastContainer
      position="top-right"
      theme={resolvedTheme === "dark" ? "dark" : "light"}
      autoClose={5_000}
      hideProgressBar={false}
      newestOnTop
      closeOnClick
      pauseOnFocusLoss
      draggable
      pauseOnHover
    />
  );
}
