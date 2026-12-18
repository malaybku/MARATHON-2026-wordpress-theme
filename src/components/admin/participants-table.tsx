"use client";

import { useCallback, useEffect, useState } from "react";
import { Loader2, Search, Download, BadgeCheck, XCircle, ReceiptText, Eye } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import { Badge } from "@/components/ui/badge";
import { ParticipantDrawer } from "./participant-drawer";
import type { Participant } from "@/types";

const statusTone = (s: string) =>
  s === "approved" ? "success" : s === "rejected" ? "danger" : "warning";

export function ParticipantsTable({
  defaultStatus,
}: {
  defaultStatus?: string;
}) {
  const [rows, setRows] = useState<Participant[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState(defaultStatus ?? "");
  const [payment, setPayment] = useState("");
  const [category] = useState("");
  const [page, setPage] = useState(1);
  const [selected, setSelected] = useState<Participant | null>(null);
  const perPage = 20;

  const load = useCallback(async () => {
    setLoading(true);
    const params = new URLSearchParams({
      page: String(page),
      per_page: String(perPage),
    });
    if (search) params.set("search", search);
    if (status) params.set("status", status);
    if (payment) params.set("payment_status", payment);
    if (category) params.set("race_category", category);
    try {
      const res = await fetch(`/api/admin/participants?${params}`);
      const body = await res.json();
      if (res.ok) {
        setRows(body.items ?? []);
        setTotal(body.total ?? 0);
      }
    } finally {
      setLoading(false);
    }
  }, [page, search, status, payment, category]);

  useEffect(() => {
    const t = setTimeout(load, 300);
    return () => clearTimeout(t);
  }, [load]);

  const setStatusFor = async (id: number, newStatus: string) => {
    await fetch(`/api/admin/participants/${id}/status`, {
      method: "PATCH",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ status: newStatus }),
    });
    load();
  };

  const pages = Math.max(1, Math.ceil(total / perPage));

  return (
    <div>
      <div className="mb-4 flex flex-wrap items-center gap-3">
        <div className="relative flex-1 min-w-56">
          <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-white/40" />
          <Input
            value={search}
            onChange={(e) => {
              setPage(1);
              setSearch(e.target.value);
            }}
            placeholder="Search name, registration ID, BIB, mobile…"
            className="pl-9"
          />
        </div>
        <Select
          value={status}
          onChange={(e) => {
            setPage(1);
            setStatus(e.target.value);
          }}
          className="w-40"
        >
          <option value="">All statuses</option>
          <option value="pending">Pending</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
        </Select>
        <Select
          value={payment}
          onChange={(e) => {
            setPage(1);
            setPayment(e.target.value);
          }}
          className="w-44"
        >
          <option value="">All payments</option>
          <option value="pending">Payment pending</option>
          <option value="completed">Payment completed</option>
          <option value="refunded">Refunded</option>
        </Select>
        <a href={`/api/admin/export?format=csv&${new URLSearchParams({ status, payment_status: payment, race_category: category, search })}`}>
          <Button variant="outline" className="gap-2">
            <Download className="h-4 w-4" /> CSV
          </Button>
        </a>
      </div>

      <div className="glass overflow-hidden rounded-2xl">
        <div className="overflow-x-auto">
          <table className="w-full min-w-[860px] text-sm">
            <thead>
              <tr className="border-b border-white/10 text-left text-xs uppercase tracking-wider text-white/45">
                <th className="px-4 py-3">Reg. ID</th>
                <th className="px-4 py-3">Name</th>
                <th className="px-4 py-3">BIB</th>
                <th className="px-4 py-3">Category</th>
                <th className="px-4 py-3">Mobile</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Payment</th>
                <th className="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              {loading ? (
                <tr>
                  <td colSpan={8} className="px-4 py-12 text-center">
                    <Loader2 className="mx-auto h-6 w-6 animate-spin text-white/40" />
                  </td>
                </tr>
              ) : rows.length === 0 ? (
                <tr>
                  <td colSpan={8} className="px-4 py-12 text-center text-white/50">
                    No participants found.
                  </td>
                </tr>
              ) : (
                rows.map((p) => (
                  <tr
                    key={p.id}
                    className="border-b border-white/5 transition-colors hover:bg-white/5"
                  >
                    <td className="px-4 py-3 font-mono text-xs">{p.registration_id}</td>
                    <td className="px-4 py-3">
                      <span className="block font-semibold">{p.full_name}</span>
                      <span className="text-xs text-white/40">
                        {p.age} yrs · {p.gender}
                      </span>
                    </td>
                    <td className="px-4 py-3 font-mono text-xs">{p.bib_number ?? "—"}</td>
                    <td className="px-4 py-3 text-xs">{p.race_category}</td>
                    <td className="px-4 py-3 text-xs">{p.mobile_number}</td>
                    <td className="px-4 py-3">
                      <Badge tone={statusTone(p.registration_status)}>
                        {p.registration_status}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      <Badge
                        tone={p.payment_status === "completed" ? "success" : "warning"}
                      >
                        {p.payment_status}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex justify-end gap-1">
                        <button
                          title="View details"
                          onClick={() => setSelected(p)}
                          className="rounded-lg p-2 text-white/60 hover:bg-white/10 hover:text-white"
                        >
                          <Eye className="h-4 w-4" />
                        </button>
                        <button
                          title="Approve"
                          onClick={() => setStatusFor(p.id, "approved")}
                          className="rounded-lg p-2 text-nature hover:bg-nature/15"
                        >
                          <BadgeCheck className="h-4 w-4" />
                        </button>
                        <button
                          title="Reject"
                          onClick={() => setStatusFor(p.id, "rejected")}
                          className="rounded-lg p-2 text-marathon-light hover:bg-marathon/15"
                        >
                          <XCircle className="h-4 w-4" />
                        </button>
                        <a
                          title="Receipt"
                          href={`/api/admin/receipts/${p.id}`}
                          target="_blank"
                          rel="noreferrer"
                          className="rounded-lg p-2 text-white/60 hover:bg-white/10 hover:text-white"
                        >
                          <ReceiptText className="h-4 w-4" />
                        </a>
                      </div>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
        <div className="flex items-center justify-between border-t border-white/10 px-4 py-3 text-xs text-white/50">
          <span>
            {total} participant{total === 1 ? "" : "s"}
          </span>
          <div className="flex items-center gap-2">
            <Button
              size="sm"
              variant="outline"
              disabled={page <= 1}
              onClick={() => setPage((p) => p - 1)}
            >
              Prev
            </Button>
            <span>
              Page {page} / {pages}
            </span>
            <Button
              size="sm"
              variant="outline"
              disabled={page >= pages}
              onClick={() => setPage((p) => p + 1)}
            >
              Next
            </Button>
          </div>
        </div>
      </div>

      {selected ? (
        <ParticipantDrawer
          participant={selected}
          onClose={() => setSelected(null)}
          onChanged={load}
        />
      ) : null}
    </div>
  );
}
