export type MapPoint = {
  lat: number;
  lng: number;
  label?: string;
  color?: string;
};

export type ShipmentMapProps = {
  origin?: MapPoint | null;
  destination?: MapPoint | null;
  live?: MapPoint | null;
  className?: string;
};
