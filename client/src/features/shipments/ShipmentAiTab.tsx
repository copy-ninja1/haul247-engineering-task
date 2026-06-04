"use client";

import { Skeleton } from "@heroui/react";
import { Card } from "@/components/design-system/Card";
import { Button } from "@/components/design-system/Button";
import { EmptyState } from "@/components/design-system/EmptyState";
import {
  useAiAnalysisQuery,
  useAnalyzeShipmentMutation,
} from "@/services/ai-insights/ai.queries";

function AnalysisSkeleton() {
  return (
    <div className="grid gap-4 md:grid-cols-2">
      <Card title="Risk score">
        <Skeleton className="h-10 w-20 rounded-lg" />
      </Card>
      <Card title="Delay probability">
        <Skeleton className="h-10 w-20 rounded-lg" />
      </Card>
      <Card title="Alerts" className="md:col-span-2">
        <div className="space-y-2">
          <Skeleton className="h-4 w-full rounded-md" />
          <Skeleton className="h-4 w-4/5 rounded-md" />
          <Skeleton className="h-4 w-3/5 rounded-md" />
        </div>
      </Card>
    </div>
  );
}

export function ShipmentAiTab({ shipmentUuid }: { shipmentUuid: string }) {
  const analysis = useAiAnalysisQuery(shipmentUuid);
  const analyze = useAnalyzeShipmentMutation(shipmentUuid);

  const data = analysis.data;

  return (
    <div className="mt-4 space-y-4">
      <div className="flex gap-2">
        <Button
          onPress={() => analyze.mutate(false)}
          isDisabled={analyze.isPending}
        >
          Analyze now
        </Button>
        <Button
          variant="secondary"
          onPress={() => analyze.mutate(true)}
          isDisabled={analyze.isPending}
        >
          Analyze async
        </Button>
      </div>
      {analysis.isLoading ? (
        <AnalysisSkeleton />
      ) : data ? (
        <div className="grid gap-4 md:grid-cols-2">
          <Card title="Risk score">
            <p className="text-3xl font-semibold tabular-nums">
              {(data.risk_score * 100).toFixed(0)}%
            </p>
          </Card>
          <Card title="Delay probability">
            <p className="text-3xl font-semibold tabular-nums">
              {(data.delay_probability * 100).toFixed(0)}%
            </p>
          </Card>
          <Card title="Alerts" className="md:col-span-2">
            <ul className="list-disc pl-5 text-sm">
              {data.alerts?.length
                ? data.alerts.map((a, i) => <li key={i}>{a}</li>)
                : "No alerts"}
            </ul>
          </Card>
        </div>
      ) : (
        <EmptyState
          title="No analysis yet"
          description="Run analysis to get AI risk scores, delay probability, and operational alerts for this shipment."
        />
      )}
    </div>
  );
}
