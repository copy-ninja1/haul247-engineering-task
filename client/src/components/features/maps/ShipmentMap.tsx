"use client";

import { useEffect, useRef } from "react";
import { useTheme } from "next-themes";
import mapboxgl from "mapbox-gl";
import "mapbox-gl/dist/mapbox-gl.css";
import { getMapboxToken, getMapStyle } from "@/lib/mapbox";
import type { MapPoint, ShipmentMapProps } from "./ShipmentMap.types";

export function ShipmentMap({
  origin,
  destination,
  live,
  className,
}: ShipmentMapProps) {
  const containerRef = useRef<HTMLDivElement>(null);
  const mapRef = useRef<mapboxgl.Map | null>(null);
  const { resolvedTheme } = useTheme();

  useEffect(() => {
    const token = getMapboxToken();
    if (!containerRef.current || !token) return;

    mapboxgl.accessToken = token;
    const map = new mapboxgl.Map({
      container: containerRef.current,
      style: getMapStyle(resolvedTheme === "dark"),
      center: [-98.5795, 39.8283],
      zoom: 3,
    });
    mapRef.current = map;

    const markers: mapboxgl.Marker[] = [];
    const addMarker = (point: MapPoint, color: string) => {
      const el = document.createElement("div");
      el.className = "h-3 w-3 rounded-full border-2 border-white shadow";
      el.style.backgroundColor = color;
      markers.push(
        new mapboxgl.Marker(el).setLngLat([point.lng, point.lat]).addTo(map),
      );
    };

    const points: MapPoint[] = [];
    if (origin) {
      addMarker(origin, "#3b82f6");
      points.push(origin);
    }
    if (destination) {
      addMarker(destination, "#22c55e");
      points.push(destination);
    }
    if (live) {
      addMarker(live, "#f59e0b");
      points.push(live);
    }

    if (points.length > 0) {
      const bounds = new mapboxgl.LngLatBounds();
      points.forEach((p) => bounds.extend([p.lng, p.lat]));
      map.fitBounds(bounds, { padding: 48, maxZoom: 12 });
    }

    return () => {
      markers.forEach((m) => m.remove());
      map.remove();
      mapRef.current = null;
    };
  }, [origin, destination, live, resolvedTheme]);

  if (!getMapboxToken()) {
    return (
      <div
        className={`flex h-64 items-center justify-center rounded-xl border border-dashed border-border bg-surface text-sm text-muted ${className ?? ""}`}
      >
        Set NEXT_PUBLIC_MAPBOX_TOKEN to enable maps
      </div>
    );
  }

  return (
    <div
      ref={containerRef}
      className={`h-64 w-full md:h-80 ${className ?? ""}`}
    />
  );
}
