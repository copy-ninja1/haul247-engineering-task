"use client";

import { Button } from "@/components/design-system/Button";
import { formatAbsoluteDateTime, formatRelativeTime } from "@/lib/format-datetime";
import { getDeviceLabel, parseUserAgent } from "@/lib/user-agent";
import type { Device } from "@/types/api";

function DeviceIcon({ deviceType }: { deviceType: ReturnType<typeof parseUserAgent>["deviceType"] }) {
  const paths =
    deviceType === "mobile" || deviceType === "tablet"
      ? "M7 2h10a2 2 0 012 2v16a2 2 0 01-2 2H7a2 2 0 01-2-2V4a2 2 0 012-2zm5 17a1.25 1.25 0 100-2.5 1.25 1.25 0 000 2.5z"
      : "M4 5a2 2 0 012-2h12a2 2 0 012 2v10a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm0 14h16";

  return (
    <div className="bg-surface text-muted flex size-9 shrink-0 items-center justify-center rounded-lg border border-border">
      <svg
        aria-hidden="true"
        className="size-4.5"
        fill="none"
        stroke="currentColor"
        strokeLinecap="round"
        strokeLinejoin="round"
        strokeWidth={1.75}
        viewBox="0 0 24 24"
      >
        <path d={paths} />
      </svg>
    </div>
  );
}

export function DeviceListItem({
  device,
  onRevoke,
  isRevoking,
}: {
  device: Device;
  onRevoke: () => void;
  isRevoking: boolean;
}) {
  const parsed = parseUserAgent(device.user_agent);
  const label = getDeviceLabel(device.name, device.user_agent);

  return (
    <li className="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
      <DeviceIcon deviceType={parsed.deviceType} />

      <div className="min-w-0 flex-1">
        <p className="text-foreground text-sm font-medium">{label}</p>
        <p className="text-muted mt-0.5 text-xs">
          {parsed.browser} · {parsed.os}
        </p>
        <div className="text-muted mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-xs">
          {device.last_ip ? (
            <span>
              <span className="text-foreground/70">IP</span> {device.last_ip}
            </span>
          ) : null}
          <span title={formatAbsoluteDateTime(device.last_seen_at)}>
            <span className="text-foreground/70">Last seen</span>{" "}
            {formatRelativeTime(device.last_seen_at)}
          </span>
        </div>
      </div>

      <Button size="sm" variant="danger" onPress={onRevoke} isDisabled={isRevoking}>
        Revoke
      </Button>
    </li>
  );
}
