import type { Metadata } from "next";
import { DocumentsClient } from "./documents-client";

export const metadata: Metadata = { title: "Documents", robots: { index: false } };

export default function DocumentsPage() {
  return (
    <div>
      <h1 className="text-2xl font-black">Documents</h1>
      <p className="mb-6 text-sm text-white/55">
        Securely stored participant documents. Access is authenticated and audit-logged.
      </p>
      <DocumentsClient />
    </div>
  );
}
