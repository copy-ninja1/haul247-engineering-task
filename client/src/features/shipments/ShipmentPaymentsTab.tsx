"use client";

import { useState } from "react";
import { useAtomValue } from "jotai";
import { Card } from "@/components/design-system/Card";
import { Input } from "@/components/design-system/Input";
import { Button } from "@/components/design-system/Button";
import { EmptyState } from "@/components/design-system/EmptyState";
import { ListSkeleton } from "@/components/design-system/ListSkeleton";
import { StatusChip } from "@/components/design-system/StatusChip";
import { userAtom } from "@/atoms/auth/user";
import { usePermissions } from "@/hooks/use-permissions";
import {
  useInitiatePaymentMutation,
  useShipmentPaymentsQuery,
} from "@/services/payments/payments.queries";

export function ShipmentPaymentsTab({
  shipmentUuid,
}: {
  shipmentUuid: string;
}) {
  const [amount, setAmount] = useState("100000");
  const user = useAtomValue(userAtom);
  const { can } = usePermissions();
  const payments = useShipmentPaymentsQuery(shipmentUuid);
  const initiate = useInitiatePaymentMutation(shipmentUuid);

  const paymentRows = payments.data ?? [];

  const handlePay = async () => {
    const payment = await initiate.mutateAsync({
      amount_kobo: Number(amount),
      email: user?.email,
      callback_url: `${window.location.origin}/payments/verify`,
    });
    const url = (payment.metadata as { authorization_url?: string })
      ?.authorization_url;
    if (url) window.location.href = url;
  };

  return (
    <div className="mt-4 space-y-4">
      {can("payments.create") ? (
        <Card title="Initiate payment">
          <div className="flex flex-wrap items-end gap-3">
            <Input
              label="Amount (kobo)"
              value={amount}
              onChange={(e) => setAmount(e.target.value)}
            />
            <Button onPress={handlePay} isDisabled={initiate.isPending}>
              Pay with Paystack
            </Button>
          </div>
        </Card>
      ) : null}
      <Card title="Payment history">
        {payments.isLoading ? (
          <ListSkeleton rows={3} />
        ) : paymentRows.length === 0 ? (
          <EmptyState
            title="No payments for this shipment"
            description="Initiate Paystack checkout above. Completed transactions appear here after webhook confirmation."
          />
        ) : (
          <ul className="divide-y divide-border">
            {paymentRows.map((p) => (
              <li
                key={p.uuid}
                className="flex items-center justify-between py-3 text-sm"
              >
                <span>{p.reference}</span>
                <StatusChip status={p.status} type="payment" />
                <span className="tabular-nums">
                  ₦{(p.amount_kobo / 100).toLocaleString()}
                </span>
              </li>
            ))}
          </ul>
        )}
      </Card>
    </div>
  );
}
