import { format, formatDistanceToNow, isValid } from "date-fns";

export function formatRelativeTime(iso: string | null | undefined): string {
  if (!iso) return "Unknown";
  const date = new Date(iso);
  if (!isValid(date)) return "Unknown";
  return formatDistanceToNow(date, { addSuffix: true });
}

export function formatAbsoluteDateTime(iso: string | null | undefined): string {
  if (!iso) return "Unknown";
  const date = new Date(iso);
  if (!isValid(date)) return "Unknown";
  return format(date, "MMM d, yyyy · h:mm a");
}
