"use client";

import { Chip } from "@heroui/react";
import { Button } from "@/components/design-system/Button";
import { formatAbsoluteDateTime, formatRelativeTime } from "@/lib/format-datetime";
import { getDeviceLabel, parseUserAgent } from "@/lib/user-agent";
import type { Session } from "@/types/api";

function DeviceIcon({ deviceType }: { deviceType: ReturnType<typeof parseUserAgent>["deviceType"] }) {
  const paths =
    deviceType === "mobile" || deviceType === "tablet"
      ? "M7 2h10a2 2 0 012 2v16a2 2 0 01-2 2H7a2 2 0 01-2-2V4a2 2 0 012-2zm5 17a1.25 1.25 0 100-2.5 1.25 1.25 0 000 2.5z"
      : "M4 5a2 2 0 012-2h12a2 2 0 012 2v10a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm0 14h16";

  return (
    <div className="bg-accent/10 text-accent flex size-10 shrink-0 items-center justify-center rounded-lg">
      <svg
        aria-hidden="true"
        className="size-5"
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

export function SessionListItem({
  session,
  onEnd,
  isEnding,
}: {
  session: Session;
  onEnd: () => void;
  isEnding: boolean;
}) {
  const userAgent = session.device?.user_agent;
  const parsed = parseUserAgent(userAgent);
  const label = getDeviceLabel(session.device?.name, userAgent);
  const ip = session.device?.last_ip;

  return (
    <li className="flex items-start gap-4 py-4 first:pt-0 last:pb-0">
      <DeviceIcon deviceType={parsed.deviceType} />

      <div className="min-w-0 flex-1">
        <div className="flex flex-wrap items-center gap-2">
          <p className="text-foreground text-sm font-medium">{label}</p>
          {session.is_current ? (
            <Chip size="sm" color="success" variant="soft">
              Current session
            </Chip>
          ) : null}
        </div>

        <p className="text-muted mt-0.5 text-xs">
          {parsed.browser} · {parsed.os}
        </p>

        <div className="text-muted mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs">
          {ip ? (
            <span title="IP address">
              <span className="text-foreground/70">IP</span> {ip}
            </span>
          ) : null}
          <span title={formatAbsoluteDateTime(session.last_activity_at)}>
            <span className="text-foreground/70">Active</span>{" "}
            {formatRelativeTime(session.last_activity_at)}
          </span>
          <span title={formatAbsoluteDateTime(session.created_at)}>
            <span className="text-foreground/70">Started</span>{" "}
            {formatAbsoluteDateTime(session.created_at)}
          </span>
        </div>
      </div>

      <Button
        size="sm"
        variant={session.is_current ? "secondary" : "danger"}
        onPress={onEnd}
        isDisabled={isEnding || session.is_current}
      >
        {session.is_current ? "Active" : "End session"}
      </Button>
    </li>
  );
}
