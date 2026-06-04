import type { AxiosResponse } from "axios";

const OPT_OUT_KEY = "freight_api_debug";

function describePayload(data: unknown): string {
  if (data == null) return "empty";
  if (Array.isArray(data)) return `array[${data.length}]`;
  if (typeof data === "object") {
    if ("data" in data) return "ApiEnvelope";
    return "object";
  }
  return typeof data;
}

/** Dev-only API logging. Opt out: `sessionStorage.setItem('freight_api_debug', '0')` */
export function isApiDebugEnabled(): boolean {
  if (process.env.NODE_ENV !== "development") return false;
  if (typeof window === "undefined") return false;
  return sessionStorage.getItem(OPT_OUT_KEY) !== "0";
}

export function logApiResponse(response: AxiosResponse): void {
  if (!isApiDebugEnabled()) return;

  const method = response.config.method?.toUpperCase() ?? "GET";
  const url = response.config.url ?? "";
  const label = describePayload(response.data);

  console.groupCollapsed(
    `[API] ${response.status} ${method} ${url} → ${label}`,
  );
  console.log("Body:", response.data);
  if (
    response.data &&
    typeof response.data === "object" &&
    "data" in response.data
  ) {
    console.log("Envelope `.data`:", (response.data as { data: unknown }).data);
  }
  console.groupEnd();
}

export function logApiError(
  status: number | undefined,
  url: string | undefined,
  data: unknown,
): void {
  if (!isApiDebugEnabled()) return;

  const label = describePayload(data);
  console.groupCollapsed(
    `[API] ${status ?? "?"} ERROR ${url ?? ""} → ${label}`,
  );
  console.log("Error body:", data);
  console.groupEnd();
}
