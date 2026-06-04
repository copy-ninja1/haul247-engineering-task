"use client";

import { useState } from "react";
import { format } from "date-fns";
import { PageHeader } from "@/components/design-system/PageHeader";
import { EmptyState } from "@/components/design-system/EmptyState";
import { ServerDataGrid } from "@/components/data-grid/ServerDataGrid";
import { useAuditLogsQuery } from "@/services/audit/audit.queries";
import type { AuditLog } from "@/types/api";

export default function AuditPage() {
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const { data, isLoading } = useAuditLogsQuery({
    page,
    per_page: 25,
    search: search || undefined,
  });

  const columns = [
    {
      key: "action",
      label: "Action",
      render: (row: AuditLog) => row.action,
    },
    {
      key: "resource",
      label: "Resource",
      render: (row: AuditLog) =>
        `${row.resource_type}${row.resource_uuid ? ` · ${row.resource_uuid.slice(0, 8)}` : ""}`,
    },
    {
      key: "user",
      label: "User",
      render: (row: AuditLog) => row.user?.email ?? "-",
    },
    {
      key: "created",
      label: "When",
      render: (row: AuditLog) =>
        format(new Date(row.created_at), "MMM d, yyyy HH:mm"),
    },
  ];

  return (
    <div>
      <PageHeader
        title="Audit log"
        description="Immutable activity trail for compliance"
      />
      <ServerDataGrid
        gridId="audit"
        columns={columns}
        rows={data?.data ?? []}
        total={data?.meta.total ?? 0}
        page={page}
        perPage={25}
        onPageChange={setPage}
        isLoading={isLoading}
        search={search}
        onSearchChange={setSearch}
        emptyState={
          <EmptyState
            title="No audit entries"
            description={
              search
                ? "No activity matches your search. Try a different action or resource."
                : "System activity will appear here as users manage shipments, trucks, and payments."
            }
          />
        }
      />
    </div>
  );
}
