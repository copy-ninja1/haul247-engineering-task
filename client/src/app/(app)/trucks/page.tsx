"use client";

import { useState } from "react";
import Link from "next/link";
import { PageHeader } from "@/components/design-system/PageHeader";
import { EmptyState } from "@/components/design-system/EmptyState";
import { Button } from "@/components/design-system/Button";
import { ConfirmModal } from "@/components/design-system/ConfirmModal";
import { StatusChip } from "@/components/design-system/StatusChip";
import { ServerDataGrid } from "@/components/data-grid/ServerDataGrid";
import { usePermissions } from "@/hooks/use-permissions";
import {
  useTrucksQuery,
  useActivateTruckMutation,
  useDeactivateTruckMutation,
} from "@/services/trucks/trucks.queries";
import type { Truck } from "@/types/api";
import { TruckFormDrawer } from "@/features/trucks/TruckFormDrawer";

export default function TrucksPage() {
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [deactivateConfirmOpen, setDeactivateConfirmOpen] = useState(false);
  const [trucksToDeactivate, setTrucksToDeactivate] = useState<Truck[]>([]);
  const { can } = usePermissions();
  const { data, isLoading } = useTrucksQuery({
    page,
    per_page: 20,
    search: search || undefined,
  });
  const activate = useActivateTruckMutation();
  const deactivate = useDeactivateTruckMutation();

  const isInTransit = (truck: Truck) => truck.has_in_transit_shipment === true;

  const columns = [
    {
      key: "registration",
      label: "Registration",
      render: (row: Truck) => (
        <Link
          href={`/trucks/${row.uuid}`}
          className="text-accent font-medium hover:underline"
        >
          {row.registration_number}
        </Link>
      ),
    },
    {
      key: "status",
      label: "Status",
      render: (row: Truck) => <StatusChip status={row.status} type="truck" />,
    },
    {
      key: "capacity",
      label: "Capacity (t)",
      render: (row: Truck) => row.capacity_tons,
    },
  ];

  return (
    <div>
      <PageHeader
        title="Trucks"
        description="Fleet availability and assignments"
        actions={
          can("trucks.create") ? (
            <Button onPress={() => setDrawerOpen(true)}>Add truck</Button>
          ) : null
        }
      />
      <ServerDataGrid
        gridId="trucks"
        columns={columns}
        rows={data?.data ?? []}
        total={data?.meta.total ?? 0}
        page={page}
        perPage={20}
        onPageChange={setPage}
        isLoading={isLoading}
        search={search}
        onSearchChange={setSearch}
        bulkActions={
          can("trucks.update")
            ? (selected) => {
                const deactivateable = selected.filter((t) => !isInTransit(t));
                const inTransitCount = selected.length - deactivateable.length;

                return (
                  <>
                    <Button
                      size="sm"
                      variant="secondary"
                      onPress={() =>
                        selected.forEach(
                          (t) => t.uuid && activate.mutate(t.uuid),
                        )
                      }
                    >
                      Activate
                    </Button>
                    <Button
                      size="sm"
                      variant="danger"
                      isDisabled={deactivateable.length === 0}
                      onPress={() => {
                        setTrucksToDeactivate(deactivateable);
                        setDeactivateConfirmOpen(true);
                      }}
                    >
                      Deactivate
                      {inTransitCount > 0
                        ? ` (${deactivateable.length})`
                        : null}
                    </Button>
                  </>
                );
              }
            : undefined
        }
        emptyState={
          <EmptyState
            title="No trucks in fleet"
            description={
              search
                ? "No trucks match your search. Try a different registration number."
                : "Add trucks to assign them to shipments and enable live tracking."
            }
            action={
              can("trucks.create") && !search ? (
                <Button onPress={() => setDrawerOpen(true)}>Add truck</Button>
              ) : undefined
            }
          />
        }
      />
      <TruckFormDrawer
        isOpen={drawerOpen}
        onClose={() => setDrawerOpen(false)}
      />

      <ConfirmModal
        isOpen={deactivateConfirmOpen}
        onOpenChange={(open) => {
          setDeactivateConfirmOpen(open);
          if (!open) setTrucksToDeactivate([]);
        }}
        title={
          trucksToDeactivate.length === 1
            ? "Deactivate truck?"
            : "Deactivate trucks?"
        }
        cancelLabel="Keep active"
        confirmLabel={
          trucksToDeactivate.length === 1
            ? "Deactivate truck"
            : "Deactivate trucks"
        }
        isConfirmDisabled={deactivate.isPending}
        onConfirm={() => {
          trucksToDeactivate.forEach((t) => {
            if (t.uuid) deactivate.mutate(t.uuid);
          });
          setDeactivateConfirmOpen(false);
          setTrucksToDeactivate([]);
        }}
      >
        <p className="text-muted text-sm">
          {trucksToDeactivate.length === 1 ? (
            <>
              <strong className="text-foreground">
                {trucksToDeactivate[0]?.registration_number}
              </strong>{" "}
              will be marked inactive and unavailable for new assignments.
            </>
          ) : (
            <>
              <strong className="text-foreground">
                {trucksToDeactivate.length} trucks
              </strong>{" "}
              will be marked inactive and unavailable for new assignments.
            </>
          )}
        </p>
      </ConfirmModal>
    </div>
  );
}
