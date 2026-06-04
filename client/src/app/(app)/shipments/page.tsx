"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Select, ListBox } from "@heroui/react";
import { PageHeader } from "@/components/design-system/PageHeader";
import { EmptyState } from "@/components/design-system/EmptyState";
import { Button } from "@/components/design-system/Button";
import { StatusChip } from "@/components/design-system/StatusChip";
import { ServerDataGrid } from "@/components/data-grid/ServerDataGrid";
import { usePermissions } from "@/hooks/use-permissions";
import { useShipmentsQuery } from "@/services/shipments/shipments.queries";
import type { Shipment, ShipmentStatus } from "@/types/api";
import { ShipmentFormDrawer } from "@/features/shipments/ShipmentFormDrawer";
import { ShipmentBulkActions } from "@/features/shipments/ShipmentBulkActions";
import { ShipmentAssignTruckAction } from "@/features/shipments/ShipmentAssignTruckAction";
import { formatShipmentStatus } from "@/lib/shipment-labels";

export default function ShipmentsPage() {
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState<ShipmentStatus | "">("");
  const [drawerOpen, setDrawerOpen] = useState(false);
  const router = useRouter();
  const { can } = usePermissions();
  const { data, isLoading } = useShipmentsQuery({
    page,
    per_page: 20,
    search: search || undefined,
    status: status || undefined,
  });
  const columns = [
    {
      key: "reference",
      label: "Reference",
      sortable: true,
      render: (row: Shipment) => (
        <span className="flex flex-col gap-0.5">
          <Link
            href={`/shipments/${row.uuid}`}
            className="text-accent font-medium hover:underline"
          >
            {row.reference}
          </Link>
          {can("payments.view") ? (
            <Link
              href={`/shipments/${row.uuid}?tab=payments`}
              className="text-muted text-xs hover:text-accent hover:underline"
            >
              Payments →
            </Link>
          ) : null}
        </span>
      ),
    },
    {
      key: "status",
      label: "Status",
      render: (row: Shipment) => (
        <StatusChip status={row.status} type="shipment" />
      ),
    },
    {
      key: "origin",
      label: "Origin",
      render: (row: Shipment) => (
        <span className="text-muted max-w-[200px] truncate text-sm">
          {row.origin_address}
        </span>
      ),
    },
    {
      key: "destination",
      label: "Destination",
      render: (row: Shipment) => (
        <span className="text-muted max-w-[200px] truncate text-sm">
          {row.destination_address}
        </span>
      ),
    },
    {
      key: "truck",
      label: "Truck",
      render: (row: Shipment) => (
        <span className="text-muted text-sm">
          {row.truck?.registration_number ?? "Unassigned"}
        </span>
      ),
    },
    ...(can("shipments.update")
      ? [
          {
            key: "actions",
            label: "Actions",
            render: (row: Shipment) => (
              <ShipmentAssignTruckAction shipment={row} />
            ),
          },
        ]
      : []),
  ];

  return (
    <div>
      <PageHeader
        title="Shipments"
        description="Manage freight bookings and lifecycle"
        actions={
          can("shipments.create") ? (
            <Button onPress={() => setDrawerOpen(true)}>New shipment</Button>
          ) : null
        }
      />
      <ServerDataGrid
        gridId="shipments"
        columns={columns}
        rows={data?.data ?? []}
        total={data?.meta.total ?? 0}
        page={page}
        perPage={20}
        onPageChange={setPage}
        isLoading={isLoading}
        search={search}
        onSearchChange={setSearch}
        filters={
          <Select
            className="w-40"
            placeholder="Status"
            selectedKey={status || null}
            onSelectionChange={(key) =>
              setStatus((key as ShipmentStatus) ?? "")
            }
          >
            <Select.Trigger>
              <Select.Value />
              <Select.Indicator />
            </Select.Trigger>
            <Select.Popover>
              <ListBox>
                <ListBox.Item id="" textValue="All">All</ListBox.Item>
                {(
                  [
                    "DRAFT",
                    "PENDING",
                    "ACCEPTED",
                    "IN_TRANSIT",
                    "DELIVERED",
                    "CANCELLED",
                  ] as const
                ).map((s) => (
                  <ListBox.Item
                    key={s}
                    id={s}
                    textValue={formatShipmentStatus(s)}
                  >
                    {formatShipmentStatus(s)}
                  </ListBox.Item>
                ))}
              </ListBox>
            </Select.Popover>
          </Select>
        }
        bulkActions={
          can("shipments.update")
            ? (selected) => <ShipmentBulkActions selected={selected} />
            : undefined
        }
        emptyState={
          <EmptyState
            title="No shipments yet"
            description={
              search || status
                ? "Try adjusting your search or status filter."
                : "Create your first freight booking to start managing loads."
            }
            action={
              can("shipments.create") && !search && !status ? (
                <Button onPress={() => setDrawerOpen(true)}>New shipment</Button>
              ) : undefined
            }
          />
        }
      />
      <ShipmentFormDrawer
        isOpen={drawerOpen}
        onClose={() => setDrawerOpen(false)}
        onCreated={(uuid) => {
          setDrawerOpen(false);
          router.push(`/shipments/${uuid}`);
        }}
      />
    </div>
  );
}
