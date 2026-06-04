"use client";

import { useEffect, useState } from "react";
import { useSearchParams } from "next/navigation";
import { Card } from "@/components/design-system/Card";
import { useVerifyPaymentMutation } from "@/services/payments/payments.queries";

export default function PaymentVerifyPage() {
  const params = useSearchParams();
  const reference = params.get("reference") ?? params.get("trxref");
  const paymentUuid = params.get("payment_uuid");
  const verify = useVerifyPaymentMutation();
  const [message, setMessage] = useState("Verifying payment…");

  useEffect(() => {
    if (reference && paymentUuid) {
      verify.mutate(
        { paymentUuid, reference },
        {
          onSuccess: () => setMessage("Payment verified successfully."),
          onError: (e) => setMessage((e as Error).message),
        },
      );
    } else {
      setMessage("Missing payment reference.");
    }
  }, [reference, paymentUuid, verify]);

  return (
    <Card title="Payment verification">
      <p className="text-sm">{message}</p>
    </Card>
  );
}
