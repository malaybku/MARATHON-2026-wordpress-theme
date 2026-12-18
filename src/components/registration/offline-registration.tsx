"use client";

import { useState } from "react";
import { Download, Loader2, FileUp, PartyPopper } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select } from "@/components/ui/select";
import { FileUpload } from "./file-upload";
import type { RaceCategory, EventSettings } from "@/types";

export function OfflineRegistration({
  categories,
  settings,
}: {
  categories: RaceCategory[];
  settings: EventSettings | null;
}) {
  const [name, setName] = useState("");
  const [mobile, setMobile] = useState("");
  const [categoryId, setCategoryId] = useState("");
  const [file, setFile] = useState<File | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [registrationId, setRegistrationId] = useState<string | null>(null);

  const wpBase =
    process.env.NEXT_PUBLIC_WORDPRESS_API_URL ?? "/wp-json/bmw-marathon/v1";

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    if (!name.trim() || !/^[6-9]\d{9}$/.test(mobile) || !categoryId) {
      setError("Please fill your name, a valid mobile number and race category.");
      return;
    }
    if (!file) {
      setError("Please attach the scanned registration form.");
      return;
    }
    setSubmitting(true);
    try {
      const form = new FormData();
      form.append(
        "data",
        JSON.stringify({
          method: "offline",
          full_name: name,
          mobile_number: mobile,
          race_category_id: Number(categoryId),
        }),
      );
      form.append("scanned_form", file);
      const res = await fetch(`${wpBase}/registration`, { method: "POST", body: form });
      const body = (await res.json()) as {
        registration_id?: string;
        receipt_url?: string;
        message?: string;
      };
      if (!res.ok) throw new Error(body.message ?? "Submission failed");
      setRegistrationId(body.registration_id ?? null);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Submission failed");
    } finally {
      setSubmitting(false);
    }
  };

  if (registrationId) {
    return (
      <div className="glass mx-auto max-w-xl rounded-3xl p-10 text-center">
        <PartyPopper className="mx-auto h-12 w-12 text-nature" />
        <h3 className="mt-4 text-xl font-extrabold">Form Received</h3>
        <p className="mt-2 text-sm text-white/65">
          Our team will verify your scanned form and confirm your registration.
        </p>
        <p className="mt-5 rounded-2xl bg-white/10 py-4 font-mono text-xl font-bold tracking-wider">
          {registrationId}
        </p>
      </div>
    );
  }

  return (
    <div className="grid gap-8 lg:grid-cols-2">
      <div className="glass rounded-3xl p-8">
        <h3 className="text-lg font-bold">Step 1 — Download the Form</h3>
        <p className="bengali mt-2 text-sm text-white/60">
          অফিসিয়াল বাংলা রেজিস্ট্রেশন ফর্ম ডাউনলোড করুন, প্রিন্ট করে পূরণ করুন, সই
          করুন এবং স্ক্যান করুন।
        </p>
        <div className="mt-5 flex flex-wrap gap-3">
          <a href={`${wpBase}/registration/download-form?format=docx`}>
            <Button variant="secondary" className="gap-2">
              <Download className="h-4 w-4" /> DOWNLOAD DOCX
            </Button>
          </a>
          <a
            href={`${wpBase}/registration/download-form?format=pdf`}
            target="_blank"
            rel="noreferrer"
          >
            <Button variant="outline" className="gap-2">
              <Download className="h-4 w-4" /> DOWNLOAD PDF
            </Button>
          </a>
        </div>
        <p className="mt-6 text-xs text-white/40">
          Supported upload formats: PDF, JPG, JPEG, PNG · max{" "}
          {settings?.registration.offline_form_enabled ? "10" : "10"} MB
        </p>
      </div>

      <form onSubmit={submit} className="glass rounded-3xl p-8">
        <h3 className="text-lg font-bold">
          Step 2 — <span className="inline-flex items-center gap-2"><FileUp className="h-5 w-5 text-marathon" /> Upload Scanned Form</span>
        </h3>
        <div className="mt-5 grid gap-4">
          <div>
            <Label htmlFor="off_name">Full Name *</Label>
            <Input
              id="off_name"
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="mt-1.5"
            />
          </div>
          <div>
            <Label htmlFor="off_mobile">Mobile Number *</Label>
            <Input
              id="off_mobile"
              inputMode="numeric"
              value={mobile}
              onChange={(e) => setMobile(e.target.value)}
              className="mt-1.5"
            />
          </div>
          <div>
            <Label>Race Category *</Label>
            <Select
              value={categoryId}
              onChange={(e) => setCategoryId(e.target.value)}
              className="mt-1.5"
            >
              <option value="">Select…</option>
              {categories
                .filter((c) => c.is_active)
                .map((c) => (
                  <option key={c.id} value={String(c.id)}>
                    {c.name} ({c.distance_km} km) — ₹{c.fee}
                  </option>
                ))}
            </Select>
          </div>
          <FileUpload
            label="Scanned Registration Form *"
            accept="application/pdf,image/jpeg,image/png"
            maxSizeMb={10}
            file={file}
            onChange={setFile}
            hint="PDF, JPG, JPEG or PNG"
          />
          {error ? (
            <p className="rounded-xl bg-marathon/15 px-4 py-3 text-sm text-marathon-light">
              {error}
            </p>
          ) : null}
          <Button type="submit" disabled={submitting} className="gap-2">
            {submitting ? (
              <>
                <Loader2 className="h-4 w-4 animate-spin" /> Uploading…
              </>
            ) : (
              "SUBMIT SCANNED FORM"
            )}
          </Button>
        </div>
      </form>
    </div>
  );
}
