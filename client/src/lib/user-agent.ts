type ParsedUserAgent = {
  browser: string;
  os: string;
  deviceType: "desktop" | "mobile" | "tablet" | "unknown";
  label: string;
};

function detectBrowser(ua: string): string {
  if (/Edg\//.test(ua)) return "Edge";
  if (/OPR\//.test(ua) || /Opera/.test(ua)) return "Opera";
  if (/Chrome\//.test(ua) && !/Edg\//.test(ua)) return "Chrome";
  if (/Firefox\//.test(ua)) return "Firefox";
  if (/Safari\//.test(ua) && !/Chrome\//.test(ua)) return "Safari";
  return "Browser";
}

function detectOs(ua: string): string {
  if (/Windows NT/.test(ua)) return "Windows";
  if (/Mac OS X/.test(ua) && !/iPhone|iPad/.test(ua)) return "macOS";
  if (/Android/.test(ua)) return "Android";
  if (/iPhone/.test(ua)) return "iOS";
  if (/iPad/.test(ua)) return "iPadOS";
  if (/Linux/.test(ua)) return "Linux";
  return "Unknown OS";
}

function detectDeviceType(ua: string): ParsedUserAgent["deviceType"] {
  if (/iPad|Tablet/.test(ua)) return "tablet";
  if (/Mobile|iPhone|Android/.test(ua)) return "mobile";
  if (/Windows|Mac OS X|Linux|CrOS/.test(ua)) return "desktop";
  return "unknown";
}

/** Parses a user-agent string into human-readable browser, OS, and device type labels. */
export function parseUserAgent(userAgent: string | null | undefined): ParsedUserAgent {
  if (!userAgent) {
    return {
      browser: "Unknown browser",
      os: "Unknown OS",
      deviceType: "unknown",
      label: "Unknown device",
    };
  }

  const browser = detectBrowser(userAgent);
  const os = detectOs(userAgent);
  const deviceType = detectDeviceType(userAgent);

  return {
    browser,
    os,
    deviceType,
    label: `${browser} on ${os}`,
  };
}

/** Returns a display name for a device, falling back to parsed user-agent info. */
export function getDeviceLabel(
  name: string | null | undefined,
  userAgent: string | null | undefined,
): string {
  if (name?.trim()) return name.trim();
  return parseUserAgent(userAgent).label;
}
