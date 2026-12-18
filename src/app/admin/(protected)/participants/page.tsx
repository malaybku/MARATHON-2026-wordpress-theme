import type { Metadata } from "next";
import { ParticipantsTable } from "@/components/admin/participants-table";

export const metadata: Metadata = { title: "Participants", robots: { index: false } };

export default function ParticipantsPage() {
  return (
    <div>
      <h1 className="text-2xl font-black">Participants</h1>
      <p className="mb-6 text-sm text-white/55">
        Search, review, approve or reject registrations. Assign BIB numbers and open receipts.
      </p>
      <ParticipantsTable />
    </div>
  );
}
