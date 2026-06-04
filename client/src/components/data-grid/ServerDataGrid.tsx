"use client";

import { useCallback, useMemo, useState } from "react";
import { useAtom } from "jotai";
import type { Selection } from "@heroui/react";
import {
  Table,
  SearchField,
  Button,
  Checkbox,
  Dropdown,
  Label,
} from "@heroui/react";
import { tableViewsAtom } from "@/atoms/preferences/table-views";
import { TableSkeleton } from "@/components/design-system/TableSkeleton";
import { exportToCsv } from "@/lib/csv";
import type { ServerDataGridProps } from "./ServerDataGrid.types";

export function ServerDataGrid<T extends { uuid?: string }>({
  gridId,
  columns,
  rows,
  total,
  page,
  perPage,
  onPageChange,
  isLoading,
  search = "",
  onSearchChange,
  filters,
  bulkActions,
  onSortChange,
  emptyState,
}: ServerDataGridProps<T>) {
  const [views, setViews] = useAtom(tableViewsAtom);
  const [selectedKeys, setSelectedKeys] = useState<Selection>(new Set());
  const [visibleColumns, setVisibleColumns] = useState<string[]>(
    columns.map((c) => c.key),
  );
  const [sortCol, setSortCol] = useState<string | null>(null);

  const visibleCols = useMemo(
    () => columns.filter((c) => visibleColumns.includes(c.key)),
    [columns, visibleColumns],
  );

  const selectedRows = useMemo(() => {
    if (selectedKeys === "all") return rows;
    return rows.filter((r) => r.uuid && selectedKeys.has(r.uuid));
  }, [rows, selectedKeys]);

  const saveView = useCallback(() => {
    const name = `View ${views.filter((v) => v.gridId === gridId).length + 1}`;
    setViews([
      ...views,
      {
        id: crypto.randomUUID(),
        name,
        gridId,
        columns: visibleColumns,
        filters: search ? { search } : {},
      },
    ]);
  }, [views, setViews, gridId, visibleColumns, search]);

  const exportCsv = () => {
    exportToCsv(
      rows as Record<string, unknown>[],
      visibleCols.map((c) => ({
        key: c.key as keyof T & string,
        label: c.label,
      })) as { key: keyof Record<string, unknown>; label: string }[],
      `${gridId}-export.csv`,
    );
  };

  const lastPage = Math.max(1, Math.ceil(total / perPage));

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-3">
        {onSearchChange ? (
          <SearchField
            aria-label="Search"
            className="max-w-xs"
            value={search}
            onChange={onSearchChange}
          />
        ) : null}
        {filters}
        <div className="ml-auto flex flex-wrap gap-2">
          <Dropdown>
            <Button variant="secondary" size="sm">
              Columns
            </Button>
            <Dropdown.Popover>
              <Dropdown.Menu>
                {columns.map((col) => (
                  <Dropdown.Item
                    key={col.key}
                    id={col.key}
                    textValue={col.label}
                    onAction={() => {
                      setVisibleColumns((prev) => {
                        if (prev.includes(col.key) && prev.length <= 1) {
                          return prev;
                        }
                        return prev.includes(col.key)
                          ? prev.filter((k) => k !== col.key)
                          : [...prev, col.key];
                      });
                    }}
                  >
                    <Label>
                      <Checkbox
                        isSelected={visibleColumns.includes(col.key)}
                        aria-label={col.label}
                      />
                      {col.label}
                    </Label>
                  </Dropdown.Item>
                ))}
              </Dropdown.Menu>
            </Dropdown.Popover>
          </Dropdown>
          <Button variant="secondary" size="sm" onPress={saveView}>
            Save view
          </Button>
          <Button variant="secondary" size="sm" onPress={exportCsv}>
            Export CSV
          </Button>
        </div>
      </div>

      {selectedRows.length > 0 && bulkActions ? (
        <div className="flex flex-wrap items-center gap-3 rounded-lg border border-border bg-surface-elevated px-4 py-2">
          <span className="text-muted text-sm">
            {selectedRows.length} selected
          </span>
          {bulkActions(selectedRows)}
          <Button
            variant="ghost"
            size="sm"
            className="ml-auto"
            onPress={() => setSelectedKeys(new Set())}
          >
            Clear selection
          </Button>
        </div>
      ) : null}

      {isLoading ? (
        <TableSkeleton
          rows={Math.min(perPage, 8)}
          columns={visibleCols.length + 1}
        />
      ) : rows.length === 0 && emptyState ? (
        emptyState
      ) : (
        <Table.Root variant="secondary">
          <Table.ScrollContainer>
            <Table.Content
              aria-label={gridId}
              selectionMode="multiple"
              selectedKeys={selectedKeys}
              onSelectionChange={setSelectedKeys}
            >
              <Table.Header>
                <Table.Column className="w-10">
                  <Checkbox slot="selection" aria-label="Select all" />
                </Table.Column>
                {visibleCols.map((col, colIndex) => (
                  <Table.Column
                    key={col.key}
                    isRowHeader={colIndex === 0}
                    allowsSorting={col.sortable}
                    onClick={() => {
                      if (!col.sortable || !onSortChange) return;
                      const next =
                        sortCol === col.key ? "desc" : "asc";
                      setSortCol(col.key);
                      onSortChange(col.key, next as "asc" | "desc");
                    }}
                  >
                    {col.label}
                  </Table.Column>
                ))}
              </Table.Header>
              <Table.Body>
                {rows.map((row, i) => (
                  <Table.Row key={row.uuid ?? i} id={row.uuid ?? String(i)}>
                    <Table.Cell>
                      <Checkbox slot="selection" aria-label="Select row" />
                    </Table.Cell>
                    {visibleCols.map((col) => (
                      <Table.Cell key={col.key}>{col.render(row)}</Table.Cell>
                    ))}
                  </Table.Row>
                ))}
              </Table.Body>
            </Table.Content>
          </Table.ScrollContainer>
        </Table.Root>
      )}

      <div className="flex items-center justify-between">
        <p className="text-muted text-sm">
          {isLoading ? (
            "Loading…"
          ) : (
            <>
              {total} records · page {page} of {lastPage}
            </>
          )}
        </p>
        <div className="flex items-center gap-2">
          <Button
            variant="secondary"
            size="sm"
            isDisabled={isLoading || page <= 1}
            onPress={() => onPageChange(page - 1)}
          >
            Previous
          </Button>
          <Button
            variant="secondary"
            size="sm"
            isDisabled={isLoading || page >= lastPage}
            onPress={() => onPageChange(page + 1)}
          >
            Next
          </Button>
        </div>
      </div>
    </div>
  );
}
