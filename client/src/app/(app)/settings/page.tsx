"use client";

import { useTheme } from "next-themes";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { PageHeader } from "@/components/design-system/PageHeader";
import { ListSkeleton } from "@/components/design-system/ListSkeleton";
import { Card } from "@/components/design-system/Card";
import { Button } from "@/components/design-system/Button";
import { ConfirmModal } from "@/components/design-system/ConfirmModal";
import { EmptyState } from "@/components/design-system/EmptyState";
import { DeviceListItem } from "@/components/features/settings/DeviceListItem";
import { SessionListItem } from "@/components/features/settings/SessionListItem";
import { useConfirmAction } from "@/hooks/use-confirm-action";
import { getDeviceLabel } from "@/lib/user-agent";
import { queryKeys } from "@/lib/query-keys";
import * as devicesApi from "@/services/auth/devices.api";
import type { Device, Session } from "@/types/api";

type SettingsConfirmAction =
  | { type: "device"; device: Device }
  | { type: "session"; session: Session }
  | { type: "all-sessions"; count: number };

export default function SettingsPage() {
  const { theme, setTheme } = useTheme();
  const qc = useQueryClient();
  const devices = useQuery({
    queryKey: queryKeys.devices.all,
    queryFn: ({ signal }) => devicesApi.listDevices(signal),
  });
  const sessions = useQuery({
    queryKey: queryKeys.sessions.all,
    queryFn: ({ signal }) => devicesApi.listSessions(signal),
  });

  const revokeDevice = useMutation({
    mutationFn: (uuid: string) => devicesApi.revokeDevice(uuid),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: queryKeys.devices.all });
      void qc.invalidateQueries({ queryKey: queryKeys.sessions.all });
    },
  });

  const revokeSession = useMutation({
    mutationFn: (uuid: string) => devicesApi.revokeSession(uuid),
    onSuccess: () => qc.invalidateQueries({ queryKey: queryKeys.sessions.all }),
  });

  const revokeAll = useMutation({
    mutationFn: () => devicesApi.revokeAllSessions(),
    onSuccess: () => qc.invalidateQueries({ queryKey: queryKeys.sessions.all }),
  });

  const confirmAction = useConfirmAction<SettingsConfirmAction>();

  const sessionList = sessions.data ?? [];
  const otherSessions = sessionList.filter((session) => !session.is_current);

  function handleConfirmAction() {
    confirmAction.confirm((action) => {
      if (action.type === "device") {
        revokeDevice.mutate(action.device.uuid);
        return;
      }
      if (action.type === "session") {
        revokeSession.mutate(action.session.uuid);
        return;
      }
      revokeAll.mutate();
    });
  }

  function confirmTitle(action: SettingsConfirmAction | null) {
    if (action == null) return "";
    if (action.type === "device") return "Revoke device?";
    if (action.type === "session") return "End session?";
    return "Sign out all other sessions?";
  }

  function confirmBody(action: SettingsConfirmAction | null) {
    if (action == null) return null;
    if (action.type === "device") {
      const label = getDeviceLabel(action.device.name, action.device.user_agent);
      return (
        <p className="text-muted text-sm">
          <strong className="text-foreground">{label}</strong> will no longer be
          able to refresh your session. You can sign in again from that device
          later.
        </p>
      );
    }
    if (action.type === "session") {
      const label = getDeviceLabel(
        action.session.device?.name,
        action.session.device?.user_agent,
      );
      return (
        <p className="text-muted text-sm">
          This will sign out <strong className="text-foreground">{label}</strong>
          . That device will need to sign in again.
        </p>
      );
    }
    return (
      <p className="text-muted text-sm">
        This will end{" "}
        <strong className="text-foreground">
          {action.count} other {action.count === 1 ? "session" : "sessions"}
        </strong>
        . Your current session stays active.
      </p>
    );
  }

  function confirmLabel(action: SettingsConfirmAction | null) {
    if (action == null) return "Confirm";
    if (action.type === "device") return "Revoke device";
    if (action.type === "session") return "End session";
    return "Sign out all";
  }

  const isConfirmPending =
    revokeDevice.isPending || revokeSession.isPending || revokeAll.isPending;

  return (
    <div>
      <PageHeader title="Settings" description="Devices, sessions, and preferences" />

      <div className="grid gap-6 lg:grid-cols-2">
        <Card
          title="Appearance"
          description="Choose how the app looks on this device."
        >
          <div className="flex flex-wrap gap-2">
            {(["light", "dark", "system"] as const).map((t) => (
              <Button
                key={t}
                variant={theme === t ? "primary" : "secondary"}
                size="sm"
                onPress={() => setTheme(t)}
              >
                {t.charAt(0).toUpperCase() + t.slice(1)}
              </Button>
            ))}
          </div>
        </Card>

        <Card
          title="Devices"
          description="Trusted devices that can refresh your session."
        >
          {devices.isLoading ? (
            <ListSkeleton rows={2} />
          ) : (devices.data ?? []).length === 0 ? (
            <EmptyState
              title="No devices registered"
              description="Devices appear here after you sign in from a new browser or machine."
            />
          ) : (
            <ul className="divide-y divide-border">
              {(devices.data ?? []).map((device) => (
                <DeviceListItem
                  key={device.uuid}
                  device={device}
                  onRevoke={() =>
                    confirmAction.requestConfirm({ type: "device", device })
                  }
                  isRevoking={revokeDevice.isPending}
                />
              ))}
            </ul>
          )}
        </Card>

        <Card
          title="Sessions"
          description="Active sign-ins across your devices. End any session you don't recognize."
          className="lg:col-span-2"
        >
          <div className="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-muted text-xs">
              {sessionList.length === 0
                ? "No active sessions"
                : `${sessionList.length} active ${sessionList.length === 1 ? "session" : "sessions"}`}
            </p>
            <Button
              variant="danger"
              size="sm"
              onPress={() =>
                confirmAction.requestConfirm({
                  type: "all-sessions",
                  count: otherSessions.length,
                })
              }
              isDisabled={otherSessions.length === 0 || revokeAll.isPending}
            >
              Sign out all other sessions
            </Button>
          </div>

          {sessions.isLoading ? (
            <ListSkeleton rows={3} />
          ) : sessionList.length === 0 ? (
            <EmptyState
              title="No active sessions"
              description="You are not signed in anywhere right now."
            />
          ) : (
            <ul className="divide-y divide-border">
              {sessionList.map((session) => (
                <SessionListItem
                  key={session.uuid}
                  session={session}
                  onEnd={() =>
                    confirmAction.requestConfirm({ type: "session", session })
                  }
                  isEnding={revokeSession.isPending}
                />
              ))}
            </ul>
          )}
        </Card>
      </div>

      <ConfirmModal
        isOpen={confirmAction.isOpen}
        onOpenChange={(open) => {
          confirmAction.setIsOpen(open);
          if (!open) confirmAction.clearConfirm();
        }}
        title={confirmTitle(confirmAction.pending)}
        cancelLabel="Cancel"
        confirmLabel={confirmLabel(confirmAction.pending)}
        isConfirmDisabled={isConfirmPending}
        onConfirm={handleConfirmAction}
      >
        {confirmBody(confirmAction.pending)}
      </ConfirmModal>
    </div>
  );
}
