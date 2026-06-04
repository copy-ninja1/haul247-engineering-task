import type { ReactNode } from "react";

export type DataGridColumn<T> = {
  key: string;
  label: string;
  render: (row: T) => ReactNode;
  sortable?: boolean;
};

export type ServerDataGridProps<T extends { uuid?: string }> = {
  gridId: string;
  columns: DataGridColumn<T>[];
  rows: T[];
  total: number;
  page: number;
  perPage: number;
  onPageChange: (page: number) => void;
  onPerPageChange?: (perPage: number) => void;
  isLoading?: boolean;
  search?: string;
  onSearchChange?: (value: string) => void;
  filters?: ReactNode;
  bulkActions?: (selected: T[]) => ReactNode;
  onSortChange?: (column: string, direction: "asc" | "desc") => void;
  emptyState?: ReactNode;
};
