"use client";

import { useEffect, useState } from "react";
import { Button } from "@/components/design-system/Button";

const STORAGE_KEY = "freight_demo_tour_dismissed";

export function DemoTourBanner() {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    setVisible(localStorage.getItem(STORAGE_KEY) !== "1");
  }, []);

  if (!visible) return null;

  return (
    <div
      className="mb-6 rounded-xl border border-accent/30 bg-accent/5 px-4 py-3"
      role="region"
      aria-label="Demo tour"
    >
      <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <p className="text-foreground text-sm font-medium">
            Quick demo (2 min)
          </p>
          <ol className="text-muted mt-1 list-decimal pl-5 text-sm leading-relaxed">
            <li>Create a booking (Dashboard or Shipments)</li>
            <li>Open the shipment → assign truck → set In transit</li>
            <li>Tracking tab → record location or view live map</li>
            <li>Payments tab → Pay with Paystack · AI tab → Analyze</li>
          </ol>
        </div>
        <Button
          variant="ghost"
          size="sm"
          className="shrink-0 self-start"
          onPress={() => {
            localStorage.setItem(STORAGE_KEY, "1");
            setVisible(false);
          }}
        >
          Dismiss
        </Button>
      </div>
    </div>
  );
}
