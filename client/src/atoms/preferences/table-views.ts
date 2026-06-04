import { atomWithStorage } from "jotai/utils";

export type TableView = {
  id: string;
  name: string;
  gridId: string;
  columns: string[];
  filters: Record<string, string>;
};

export const tableViewsAtom = atomWithStorage<TableView[]>(
  "freight_table_views",
  [],
);

export const savedFiltersAtom = atomWithStorage<
  Record<string, Record<string, string>>
>("freight_saved_filters", {});

export const dashboardLayoutAtom = atomWithStorage<string[]>(
  "freight_dashboard_layout",
  ["shipments", "status", "payments"],
);

export const localeAtom = atomWithStorage("freight_locale", "en");
