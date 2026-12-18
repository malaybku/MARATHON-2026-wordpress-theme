"use client";

import { useEffect, useState } from "react";
import { X, Loader2, Save, BadgeCheck, FileText } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select } from "@/components/ui/select";
import { Textarea } from "@/components/ui/textarea";
import { Badge } from "@/components/ui/badge";
import type { Participant } from "@/types";

export function ParticipantDrawer({
  participant,
  onClose,
  onChanged,
}: {
  participant: Participant;
  onClose: () => void;
  onChanged: () => void;
}) {
  const [full, setFull] = useState<Participant | null>(participant);
  const [tab, setTab] = useState<"info" | "documents" | "payment" | "remarks">("info");
  const [saving, setSaving] = useState(false);
  const [bib, setBib] = useState(participant.bib_number ?? "");
  const [remarks, setRemarks] = useState(participant.admin_remarks ?? "");
  const [paymentStatus, setPaymentStatus] = useState(participant.payment_status);
  const [saved, setSaved] = useState(false);

  useEffect(() => {
    fetch(`/api/admin/participants/${participant.id}`)
      .then((r) => (r.ok ? r.json() : null))
      .then((p) => p && setFull(p))
      .catch(() => undefined);
  }, [participant.id]);

  const save = async () => {
    setSaving(true);
    setSaved(false);
    try {
      await fetch(`/api/admin/participants/${participant.id}`, {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          bib_number: bib || null,
          admin_remarks: remarks,
          payment_status: paymentStatus,
        }),
      });
      setSaved(true);
      onChanged();
    } finally {
      setSaving(false);
    }
  };

  const viewDoc = (docId: number) => {
    window.open(`/api/admin/documents/${docId}`, "_blank");
  };

  const tabs = [
    ["info", "Participant Information"],
    ["documents", "Uploaded Documents"],
    ["payment", "Payment Details"],
    ["remarks", "Admin Remarks"],
  ] as const;

  return (
    <div className="fixed inset-0 z-50 flex justify-end bg-black/60" onClick={onClose}>
      <div
        className="h-full w-full max-w-2xl overflow-y-auto border-l border-white/10 bg-navy-soft p-6"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-start justify-between">
          <div>
            <p className="font-mono text-xs text-white/50">
              {full?.registration_id}
            </p>
            <h2 className="text-xl font-extrabold">{full?.full_name}</h2>
            <div className="mt-2 flex gap-2">
              <Badge
                tone={
                  full?.registration_status === "approved"
                    ? "success"
                    : full?.registration_status === "rejected"
                      ? "danger"
                      : "warning"
                }
              >
                {full?.registration_status}
              </Badge>
              {full?.bib_number ? <Badge tone="info">BIB {full.bib_number}</Badge> : null}
            </div>
          </div>
          <button
            onClick={onClose}
            aria-label="Close"
            className="rounded-full p-2 text-white/60 hover:bg-white/10"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        <div className="mt-6 flex gap-1 border-b border-white/10">
          {tabs.map(([id, label]) => (
            <button
              key={id}
              onClick={() => setTab(id)}
              className={`px-4 py-2.5 text-sm font-medium ${
                tab === id
                  ? "border-b-2 border-marathon text-white"
                  : "text-white/50 hover:text-white/80"
              }`}
            >
              {label}
            </button>
          ))}
        </div>

        {tab === "info" && full ? (
          <dl className="mt-6 grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
            {[
              ["Full Name", full.full_name],
              ["BIB Name", full.bib_name],
              ["Age / Gender", `${full.age} · ${full.gender}`],
              ["Blood Group", full.blood_group],
              ["Race Category", full.race_category],
              ["T-shirt", full.t_shirt_size],
              ["Mobile", full.mobile_number],
              ["Email", full.email],
              ["Emergency", `${full.emergency_contact_name} (${full.emergency_phone})`],
              ["Address", full.residential_address],
              ["Medical", full.medical_conditions || "—"],
              ["Club", full.running_club || "—"],
              ["Registered", new Date(full.created_at).toLocaleString("en-IN")],
              ["Declaration", full.declaration_accepted ? "Accepted" : "Not accepted"],
            ].map(([k, v]) => (
              <div key={k}>
                <dt className="text-xs uppercase tracking-wider text-white/40">{k}</dt>
                <dd className="mt-0.5 break-words">{v}</dd>
              </div>
            ))}
            {full.guardian_name ? (
              <>
                <div>
                  <dt className="text-xs uppercase tracking-wider text-white/40">
                    Guardian
                  </dt>
                  <dd className="mt-0.5">
                    {full.guardian_name} ({full.guardian_relationship}) · {full.guardian_mobile}
                  </dd>
                </div>
              </>
            ) : null}
          </dl>
        ) : null}

        {tab === "documents" ? (
          <div className="mt-6 space-y-2">
            {(full?.documents ?? []).length === 0 ? (
              <p className="text-sm text-white/50">No documents uploaded.</p>
            ) : (
              full?.documents?.map((d) => (
                <button
                  key={d.id}
                  onClick={() => viewDoc(d.id)}
                  className="flex w-full items-center gap-3 rounded-xl bg-white/5 p-3 text-left hover:bg-white/10"
                >
                  <FileText className="h-5 w-5 text-nature" />
                  <span className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-medium">
                      {d.original_filename}
                    </span>
                    <span className="text-xs text-white/45">
                      {d.document_type} · {(d.file_size / 1024).toFixed(0)} KB ·{" "}
                      {new Date(d.uploaded_at).toLocaleDateString("en-IN")}
                    </span>
                  </span>
                  <BadgeCheck className="h-4 w-4 text-white/40" />
                </button>
              ))
            )}
          </div>
        ) : null}

        {tab === "payment" ? (
          <div className="mt-6">
            <div className="space-y-2">
              {(full?.payments ?? []).length === 0 ? (
                <p className="text-sm text-white/50">No payment records.</p>
              ) : (
                full?.payments?.map((pm) => (
                  <div
                    key={pm.id}
                    className="flex items-center justify-between rounded-xl bg-white/5 p-3 text-sm"
                  >
                    <span>
                      ₹{pm.amount} · {pm.payment_method || "manual"}
                      {pm.transaction_id ? ` · ${pm.transaction_id}` : ""}
                    </span>
                    <Badge
                      tone={pm.payment_status === "completed" ? "success" : "warning"}
                    >
                      {pm.payment_status}
                    </Badge>
                  </div>
                ))
              )}
            </div>
            <div className="mt-6">
              <Label>Payment Status</Label>
              <Select
                value={paymentStatus}
                onChange={(e) => setPaymentStatus(e.target.value)}
                className="mt-1.5"
              >
                <option value="pending">Pending</option>
                <option value="completed">Completed</option>
                <option value="refunded">Refunded</option>
              </Select>
            </div>
          </div>
        ) : null}

        {tab === "remarks" ? (
          <div className="mt-6">
            <Label>Admin Remarks</Label>
            <Textarea
              value={remarks}
              onChange={(e) => setRemarks(e.target.value)}
              className="mt-1.5"
              placeholder="Internal notes about this registration"
            />
          </div>
        ) : null}

        <div className="mt-8 grid gap-4 rounded-2xl bg-white/5 p-4 sm:grid-cols-2">
          <div>
            <Label>Assign BIB Number</Label>
            <Input
              value={bib}
              onChange={(e) => setBib(e.target.value)}
              placeholder="BMW-1001"
              className="mt-1.5 font-mono"
            />
          </div>
          <div className="flex items-end gap-2">
            <Button onClick={save} disabled={saving} className="gap-2">
              {saving ? (
                <Loader2 className="h-4 w-4 animate-spin" />
              ) : (
                <Save className="h-4 w-4" />
              )}
              Save changes
            </Button>
            {saved ? <span className="pb-3 text-xs text-nature">Saved ✓</span> : null}
          </div>
          <div className="sm:col-span-2">
            <a
              href={`/api/admin/receipts/${participant.id}`}
              target="_blank"
              rel="noreferrer"
            >
              <Button variant="outline" className="w-full gap-2">
                <FileText className="h-4 w-4" /> Open Receipt (PDF)
              </Button>
            </a>
          </div>
        </div>
      </div>
    </div>
  );
}
