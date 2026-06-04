export type ApiEnvelope<T> = {
  data: T;
  message?: string;
};

export type PaginatedMeta = {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
};

export type PaginatedResponse<T> = {
  data: T[];
  meta: PaginatedMeta;
  links?: {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
  };
};

export type User = {
  uuid: string;
  name: string;
  email: string;
  is_active: boolean;
  organization_uuid: string | null;
  organization_id?: number | null;
  roles: string[];
  email_verified_at: string | null;
  created_at: string | null;
};

export type AuthTokens = {
  token_type: string;
  access_token: string;
  expires_in: number;
  refresh_token?: string;
  user: User;
};

export type ShipmentStatus =
  | "DRAFT"
  | "PENDING"
  | "ACCEPTED"
  | "IN_TRANSIT"
  | "DELIVERED"
  | "CANCELLED";

export type Shipment = {
  uuid: string;
  reference: string;
  status: ShipmentStatus;
  origin_address: string;
  destination_address: string;
  origin_latitude: number | null;
  origin_longitude: number | null;
  destination_latitude: number | null;
  destination_longitude: number | null;
  estimated_delivery_at: string | null;
  delivered_at: string | null;
  cargo_weight_tons: number | null;
  notes: string | null;
  client?: { uuid: string; name: string; email: string } | null;
  truck?: Truck | null;
  created_at: string | null;
  updated_at: string | null;
};

export type TruckStatus = "AVAILABLE" | "BUSY" | "OFFLINE" | "MAINTENANCE";

export type Truck = {
  uuid: string;
  registration_number: string;
  capacity_tons: number;
  status: TruckStatus;
  has_in_transit_shipment?: boolean;
  current_latitude: number | null;
  current_longitude: number | null;
  driver?: {
    uuid: string;
    license_number: string;
    user?: { uuid: string; name: string } | null;
  } | null;
  created_at: string | null;
  updated_at: string | null;
};

export type TrackingRecord = {
  uuid: string;
  latitude: number;
  longitude: number;
  speed: number | null;
  heading: number | null;
  source_device: string | null;
  status_note: string | null;
  recorded_at: string;
  created_at: string | null;
};

export type LiveTracking = {
  shipment_uuid: string;
  tracking_uuid: string;
  latitude: number;
  longitude: number;
  speed: number | null;
  heading: number | null;
  status_note: string | null;
  recorded_at: string;
};

export type PaymentStatus = "PENDING" | "SUCCESS" | "FAILED" | "REVERSED";

export type Payment = {
  uuid: string;
  reference: string;
  paystack_reference: string | null;
  amount_kobo: number;
  currency: string;
  status: PaymentStatus;
  metadata: Record<string, unknown> | null;
  paid_at: string | null;
  shipment?: { uuid: string; reference: string } | null;
  created_at: string | null;
  updated_at: string | null;
};

export type AiAnalysis = {
  uuid: string;
  risk_score: number;
  delay_probability: number;
  alerts: string[];
  analysis_payload: Record<string, unknown> | null;
  created_at: string | null;
};

export type AuditLog = {
  uuid: string;
  action: string;
  resource_type: string;
  resource_uuid: string | null;
  user?: { uuid: string; name: string; email: string } | null;
  ip_address: string | null;
  request_id: string | null;
  created_at: string;
};

export type Device = {
  uuid: string;
  name: string | null;
  user_agent: string | null;
  last_ip: string | null;
  last_seen_at: string | null;
  revoked_at: string | null;
  created_at: string | null;
};

export type Session = {
  uuid: string;
  device_uuid: string | null;
  last_activity_at: string | null;
  revoked_at: string | null;
  created_at: string | null;
  is_current: boolean;
  device?: Device | null;
};
