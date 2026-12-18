import type { Metadata } from "next";
import { ReceiptsClient } from "./receipts-client";

export const metadata: Metadata = { title: "Receipts", robots: { index: false } };

export default function ReceiptsPage() {
  return (
    <div>
      <h1 className="text-2xl font-black">Receipts</h1>
      <p className="mb-6 text-sm text-white/55">
        Generated registration receipts with QR verification.
      </p>
      <ReceiptsClient />
    </div>
  );
}
