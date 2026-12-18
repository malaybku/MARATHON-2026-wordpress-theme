import type { Metadata } from "next";
import { ParticipantsTable } from "@/components/admin/participants-table";

export const metadata: Metadata = { title: "Registrations", robots: { index: false } };

export default function RegistrationsPage() {
  return (
    <div>
      <h1 className="text-2xl font-black">Registrations</h1>
      <p className="mb-6 text-sm text-white/55">
        Pending registrations awaiting review and scanned-form verification.
      </p>
      <ParticipantsTable defaultStatus="pending" />
    </div>
  );
}
