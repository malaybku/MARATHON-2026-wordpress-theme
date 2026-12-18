"use client";

import { useEffect, useState } from "react";
import { Loader2, ReceiptText } from "lucide-react";

interface Row {
  id: number;
  registration_id: string;
  full_name: string;
  receipt_number: string;
  generated_at: string;
}

export function ReceiptsClient() {
  const [rows, setRows] = useState<Row[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetch("/api/admin/receipts")
      .then((r) => (r.ok ? r.json() : { items: [] }))
      .then((b) => setRows(b.items ?? []))
      .finally(() => setLoading(false));
  }, []);

  return (
    <div className="glass overflow-hidden rounded-2xl">
      {loading ? (
        <div className="p-12 text-center">
          <Loader2 className="mx-auto h-6 w-6 animate-spin text-white/40" />
        </div>
      ) : rows.length === 0 ? (
        <p className="p-12 text-center text-sm text-white/50">
          No receipts generated yet. Receipts are created when a registration is
          submitted.
        </p>
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[680px] text-sm">
            <thead>
              <tr className="border-b border-white/10 text-left text-xs uppercase tracking-wider text-white/45">
                <th className="px-4 py-3">Receipt No.</th>
                <th className="px-4 py-3">Registration ID</th>
                <th className="px-4 py-3">Participant</th>
                <th className="px-4 py-3">Generated</th>
                <th className="px-4 py-3 text-right">PDF</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr key={r.id} className="border-b border-white/5 hover:bg-white/5">
                  <td className="px-4 py-3 font-mono text-xs">{r.receipt_number}</td>
                  <td className="px-4 py-3 font-mono text-xs">{r.registration_id}</td>
                  <td className="px-4 py-3 font-medium">{r.full_name}</td>
                  <td className="px-4 py-3 text-xs text-white/60">
                    {new Date(r.generated_at).toLocaleString("en-IN")}
                  </td>
                  <td className="px-4 py-3 text-right">
                    <a
                      href={`/api/admin/receipts/${r.id}`}
                      target="_blank"
                      rel="noreferrer"
                      className="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-nature hover:bg-nature/15"
                    >
                      <ReceiptText className="h-3.5 w-3.5" /> Open
                    </a>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
