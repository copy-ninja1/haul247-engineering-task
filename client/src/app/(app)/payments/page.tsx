"use client";

import { useState } from "react";
import Link from "next/link";
import { PageHeader } from "@/components/design-system/PageHeader";
import { EmptyState } from "@/components/design-system/EmptyState";
import { StatusChip } from "@/components/design-system/StatusChip";
import { ServerDataGrid } from "@/components/data-grid/ServerDataGrid";
import { usePaymentsQuery } from "@/services/payments/payments.queries";
import type { Payment } from "@/types/api";

export default function PaymentsPage() {
  const [page, setPage] = useState(1);
  const { data, isLoading } = usePaymentsQuery({ page, per_page: 20 });

  const columns = [
    {
      key: "reference",
      label: "Reference",
      render: (row: Payment) => row.reference,
    },
    {
      key: "shipment",
      label: "Shipment",
      render: (row: Payment) => row.shipment?.reference ?? "-",
    },
    {
      key: "status",
      label: "Status",
      render: (row: Payment) => (
        <StatusChip status={row.status} type="payment" />
      ),
    },
    {
      key: "amount",
      label: "Amount",
      render: (row: Payment) => `₦${(row.amount_kobo / 100).toLocaleString()}`,
    },
  ];

  return (
    <div>
      <PageHeader
        title="Payments"
        description="Paystack transactions and reconciliation"
      />
      <ServerDataGrid
        gridId="payments"
        columns={columns}
        rows={data?.data ?? []}
        total={data?.meta.total ?? 0}
        page={page}
        perPage={20}
        onPageChange={setPage}
        isLoading={isLoading}
        emptyState={
          <EmptyState
            title="No payments yet"
            description="Go to Shipments, open a booking by its reference, then select the Payments tab in the row below the title (Overview · Tracking · Payments · AI Insights). Paystack checkout starts there; completed webhooks show up here."
            action={
              <Link
                href="/shipments"
                className="text-accent text-sm font-medium hover:underline"
              >
                Browse shipments →
              </Link>
            }
          />
        }
      />
    </div>
  );
}
