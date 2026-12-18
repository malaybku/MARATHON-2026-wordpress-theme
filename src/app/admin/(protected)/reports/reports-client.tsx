"use client";

import { useEffect, useState } from "react";
import { Loader2, Download } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Select } from "@/components/ui/select";
import type { AdminStats } from "@/types";

export function ReportsClient() {
  const [stats, setStats] = useState<AdminStats | null>(null);
  const [loading, setLoading] = useState(true);
  const [format, setFormat] = useState("csv");

  useEffect(() => {
    fetch("/api/admin/reports")
      .then((r) => (r.ok ? r.json() : null))
      .then((s) => setStats(s))
      .finally(() => setLoading(false));
  }, []);

  if (loading) {
    return (
      <div className="p-12 text-center">
        <Loader2 className="mx-auto h-6 w-6 animate-spin text-white/40" />
      </div>
    );
  }
  if (!stats) {
    return (
      <p className="glass rounded-2xl p-10 text-center text-sm text-white/60">
        Could not load reports from WordPress.
      </p>
    );
  }

  return (
    <div className="space-y-6">
      <div className="glass rounded-2xl p-6">
        <h2 className="text-sm font-bold uppercase tracking-wider text-white/60">
          Export Participant Data
        </h2>
        <p className="mt-1 text-xs text-white/45">
          Exports include all registration fields. Handle with care — data is
          sensitive.
        </p>
        <div className="mt-4 flex flex-wrap items-center gap-3">
          <Select value={format} onChange={(e) => setFormat(e.target.value)} className="w-36">
            <option value="csv">CSV</option>
            <option value="excel">Excel (XLS)</option>
            <option value="json">JSON</option>
          </Select>
          <a href={`/api/admin/export?format=${format}`}>
            <Button className="gap-2">
              <Download className="h-4 w-4" /> Export All
            </Button>
          </a>
          <a href={`/api/admin/export?format=${format}&status=approved`}>
            <Button variant="outline" className="gap-2">
              <Download className="h-4 w-4" /> Export Approved
            </Button>
          </a>
        </div>
      </div>

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {[
          ["Total Participants", stats.total_participants],
          ["Approved", stats.approved],
          ["Pending", stats.pending],
          ["Rejected", stats.rejected],
          ["Payment Completed", stats.payment_completed],
          ["Payment Pending", stats.payment_pending],
          ["Total Revenue", `₹${Number(stats.total_revenue).toLocaleString("en-IN")}`],
          ["Today", stats.today_registrations],
        ].map(([label, value]) => (
          <div key={String(label)} className="glass rounded-2xl p-5">
            <p className="text-2xl font-black tabular-nums">{value}</p>
            <p className="mt-1 text-xs uppercase tracking-wider text-white/50">{label}</p>
          </div>
        ))}
      </div>

      <div className="glass rounded-2xl p-6">
        <h2 className="mb-4 text-sm font-bold uppercase tracking-wider text-white/60">
          Registrations by Category
        </h2>
        <table className="w-full text-sm">
          <tbody>
            {stats.categories.map((c) => (
              <tr key={c.name} className="border-b border-white/5">
                <td className="py-2.5 font-medium">{c.name}</td>
                <td className="py-2.5 text-right tabular-nums">{c.count}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
