"use client";

import { useEffect } from "react";
import { useRouter } from "next/navigation";
import { useAtom } from "jotai";
import { Modal, SearchField } from "@heroui/react";
import { commandPaletteOpenAtom } from "@/atoms/ui/sidebar";
import { useState } from "react";

const routes = [
  { label: "Dashboard", href: "/dashboard" },
  { label: "Shipments", href: "/shipments" },
  { label: "Trucks", href: "/trucks" },
  { label: "Tracking", href: "/tracking" },
  { label: "Payments", href: "/payments" },
  { label: "Audit", href: "/audit" },
  { label: "Settings", href: "/settings" },
];

export function CommandPalette() {
  const [open, setOpen] = useAtom(commandPaletteOpenAtom);
  const [query, setQuery] = useState("");
  const router = useRouter();

  useEffect(() => {
    const handler = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key === "k") {
        e.preventDefault();
        setOpen(true);
      }
    };
    window.addEventListener("keydown", handler);
    return () => window.removeEventListener("keydown", handler);
  }, [setOpen]);

  const filtered = routes.filter((r) =>
    r.label.toLowerCase().includes(query.toLowerCase()),
  );

  return (
    <Modal isOpen={open} onOpenChange={setOpen}>
      <Modal.Backdrop>
        <Modal.Container size="md">
          <Modal.Dialog>
            <Modal.Header>
              <Modal.Heading>Command palette</Modal.Heading>
            </Modal.Header>
            <Modal.Body className="gap-3">
              <SearchField
                aria-label="Search navigation"
                value={query}
                onChange={setQuery}
                autoFocus
              />
              <ul className="max-h-64 overflow-y-auto">
                {filtered.map((item) => (
                  <li key={item.href}>
                    <button
                      type="button"
                      className="hover:bg-accent/10 w-full rounded-lg px-3 py-2 text-left text-sm"
                      onClick={() => {
                        router.push(item.href);
                        setOpen(false);
                        setQuery("");
                      }}
                    >
                      {item.label}
                    </button>
                  </li>
                ))}
              </ul>
            </Modal.Body>
          </Modal.Dialog>
        </Modal.Container>
      </Modal.Backdrop>
    </Modal>
  );
}
