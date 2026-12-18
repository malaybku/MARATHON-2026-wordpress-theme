import type { Metadata } from "next";
import { ReportsClient } from "./reports-client";

export const metadata: Metadata = { title: "Reports", robots: { index: false } };

export default function ReportsPage() {
  return (
    <div>
      <h1 className="text-2xl font-black">Reports &amp; Export</h1>
      <p className="mb-6 text-sm text-white/55">
        Event statistics and data export.
      </p>
      <ReportsClient />
    </div>
  );
}
