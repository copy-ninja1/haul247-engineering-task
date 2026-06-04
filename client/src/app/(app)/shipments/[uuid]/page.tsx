"use client";

import { use, useCallback, type Key } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { Tabs } from "@heroui/react";
import { PageHeader } from "@/components/design-system/PageHeader";
import { StatusChip } from "@/components/design-system/StatusChip";
import { Card } from "@/components/design-system/Card";
import { EmptyState } from "@/components/design-system/EmptyState";
import { PageSkeleton } from "@/components/design-system/PageSkeleton";
import { useShipmentQuery } from "@/services/shipments/shipments.queries";
import { ShipmentDetailActions } from "@/features/shipments/ShipmentDetailActions";
import { ShipmentTrackingTab } from "@/features/shipments/ShipmentTrackingTab";
import { ShipmentPaymentsTab } from "@/features/shipments/ShipmentPaymentsTab";
import { ShipmentAiTab } from "@/features/shipments/ShipmentAiTab";
import { ShipmentMap } from "@/components/features/maps/ShipmentMap";

const SHIPMENT_TAB_IDS = [
  "overview",
  "tracking",
  "payments",
  "ai",
] as const;

type ShipmentTabId = (typeof SHIPMENT_TAB_IDS)[number];

function isShipmentTabId(value: string | null): value is ShipmentTabId {
  return (
    value !== null &&
    (SHIPMENT_TAB_IDS as readonly string[]).includes(value)
  );
}

export default function ShipmentDetailPage({
  params,
}: {
  params: Promise<{ uuid: string }>;
}) {
  const { uuid } = use(params);
  const router = useRouter();
  const searchParams = useSearchParams();
  const tabParam = searchParams.get("tab");
  const selectedTab: ShipmentTabId = isShipmentTabId(tabParam)
    ? tabParam
    : "overview";
  const { data: shipment, isLoading } = useShipmentQuery(uuid);

  const handleTabChange = useCallback(
    (key: Key) => {
      const next = String(key);
      if (!isShipmentTabId(next)) return;
      const params = new URLSearchParams(searchParams.toString());
      if (next === "overview") {
        params.delete("tab");
      } else {
        params.set("tab", next);
      }
      const query = params.toString();
      router.replace(
        query ? `/shipments/${uuid}?${query}` : `/shipments/${uuid}`,
        { scroll: false },
      );
    },
    [router, searchParams, uuid],
  );

  if (isLoading) return <PageSkeleton />;
  if (!shipment) {
    return (
      <EmptyState
        title="Shipment not found"
        description="This shipment may have been removed or the link is incorrect."
        action={
          <Link
            href="/shipments"
            className="text-accent text-sm font-medium hover:underline"
          >
            Back to shipments →
          </Link>
        }
      />
    );
  }

  return (
    <div>
      <PageHeader
        title={shipment.reference}
        description={`${shipment.origin_address} → ${shipment.destination_address}`}
        actions={
          <>
            <StatusChip status={shipment.status} type="shipment" />
            <ShipmentDetailActions shipment={shipment} />
          </>
        }
      />
      <Tabs
        selectedKey={selectedTab}
        onSelectionChange={handleTabChange}
        className="mb-6"
      >
        <Tabs.ListContainer>
          <Tabs.List aria-label="Shipment sections">
            <Tabs.Tab id="overview">
              Overview
              <Tabs.Indicator />
            </Tabs.Tab>
            <Tabs.Tab id="tracking">
              Tracking
              <Tabs.Indicator />
            </Tabs.Tab>
            <Tabs.Tab id="payments">
              Payments
              <Tabs.Indicator />
            </Tabs.Tab>
            <Tabs.Tab id="ai">
              AI Insights
              <Tabs.Indicator />
            </Tabs.Tab>
          </Tabs.List>
        </Tabs.ListContainer>
        <Tabs.Panel id="overview">
          <div className="mt-4 grid gap-6 lg:grid-cols-2">
            <Card title="Route">
              <ShipmentMap
                origin={
                  shipment.origin_latitude != null
                    ? {
                        lat: shipment.origin_latitude,
                        lng: shipment.origin_longitude!,
                      }
                    : null
                }
                destination={
                  shipment.destination_latitude != null
                    ? {
                        lat: shipment.destination_latitude,
                        lng: shipment.destination_longitude!,
                      }
                    : null
                }
              />
            </Card>
            <Card title="Details">
              <dl className="space-y-2 text-sm">
                <div className="flex justify-between">
                  <dt className="text-muted">Cargo (tons)</dt>
                  <dd>{shipment.cargo_weight_tons ?? "-"}</dd>
                </div>
                <div className="flex justify-between">
                  <dt className="text-muted">Truck</dt>
                  <dd>{shipment.truck?.registration_number ?? "Unassigned"}</dd>
                </div>
                <div className="flex justify-between">
                  <dt className="text-muted">Client</dt>
                  <dd>{shipment.client?.name ?? "-"}</dd>
                </div>
              </dl>
            </Card>
          </div>
        </Tabs.Panel>
        <Tabs.Panel id="tracking">
          <ShipmentTrackingTab shipmentUuid={uuid} />
        </Tabs.Panel>
        <Tabs.Panel id="payments">
          <ShipmentPaymentsTab shipmentUuid={uuid} />
        </Tabs.Panel>
        <Tabs.Panel id="ai">
          <ShipmentAiTab shipmentUuid={uuid} />
        </Tabs.Panel>
      </Tabs>
    </div>
  );
}
