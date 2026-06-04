"use client";

import { useState } from "react";
import { useForm } from "react-hook-form";
import { Skeleton } from "@heroui/react";
import { Card } from "@/components/design-system/Card";
import { Input } from "@/components/design-system/Input";
import { Button } from "@/components/design-system/Button";
import { EmptyState } from "@/components/design-system/EmptyState";
import { ListSkeleton } from "@/components/design-system/ListSkeleton";
import { ShipmentMap } from "@/components/features/maps/ShipmentMap";
import { usePermissions } from "@/hooks/use-permissions";
import {
  useLiveTrackingQuery,
  useRecordLocationMutation,
  useTrackingHistoryQuery,
} from "@/services/tracking/tracking.queries";

export function ShipmentTrackingTab({
  shipmentUuid,
}: {
  shipmentUuid: string;
}) {
  const [page] = useState(1);
  const { can } = usePermissions();
  const live = useLiveTrackingQuery(shipmentUuid);
  const history = useTrackingHistoryQuery(shipmentUuid, page);
  const record = useRecordLocationMutation(shipmentUuid);
  const { register, handleSubmit } = useForm<{
    latitude: string;
    longitude: string;
    status_note?: string;
  }>();

  const records = (() => {
    const payload = history.data;
    if (!payload) return [];
    if ("meta" in payload) return payload.data;
    if (Array.isArray(payload.data)) return payload.data;
    return [];
  })();

  const showLiveMapSkeleton = live.isLoading && live.data == null;

  return (
    <div className="mt-4 space-y-6">
      <Card title="Live position">
        {showLiveMapSkeleton ? (
          <Skeleton className="h-64 w-full rounded-xl" aria-label="Loading map" />
        ) : (
          <ShipmentMap
            live={
              live.data
                ? {
                    lat: live.data.latitude,
                    lng: live.data.longitude,
                    label: "Live",
                  }
                : null
            }
          />
        )}
        {live.isFetching && live.data != null ? (
          <p className="text-muted mt-2 text-xs">Updating every 15s…</p>
        ) : null}
        {!showLiveMapSkeleton && live.data == null && !live.isLoading ? (
          <p className="text-muted mt-2 text-sm">
            No live position yet. Record a location below to start tracking.
          </p>
        ) : null}
      </Card>

      {can("tracking.create") ? (
        <Card title="Record location">
          <form
            className="grid gap-3 sm:grid-cols-3"
            onSubmit={handleSubmit((data) =>
              record.mutate({
                latitude: Number(data.latitude),
                longitude: Number(data.longitude),
                status_note: data.status_note,
              }),
            )}
          >
            <Input label="Latitude" {...register("latitude")} />
            <Input label="Longitude" {...register("longitude")} />
            <Input label="Note" {...register("status_note")} />
            <Button type="submit" isDisabled={record.isPending}>
              Submit
            </Button>
          </form>
        </Card>
      ) : null}

      <Card title="History">
        {history.isLoading ? (
          <ListSkeleton rows={4} />
        ) : records.length === 0 ? (
          <EmptyState
            title="No location history"
            description="GPS checkpoints appear here after you record locations for this shipment."
          />
        ) : (
          <ul className="divide-y divide-border">
            {records.map(
              (r: {
                uuid: string;
                recorded_at: string;
                latitude: number;
                longitude: number;
                status_note: string | null;
              }) => (
                <li key={r.uuid} className="py-2 text-sm">
                  <span className="text-muted">{r.recorded_at}</span>
                  <span className="ml-2">
                    {r.latitude.toFixed(4)}, {r.longitude.toFixed(4)}
                  </span>
                  {r.status_note ? (
                    <span className="text-muted ml-2">- {r.status_note}</span>
                  ) : null}
                </li>
              ),
            )}
          </ul>
        )}
      </Card>
    </div>
  );
}
