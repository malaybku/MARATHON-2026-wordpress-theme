"use client";

import { useMemo, useState } from "react";
import { useForm, useWatch } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { motion, AnimatePresence } from "framer-motion";
import {
  Check,
  ChevronLeft,
  ChevronRight,
  Loader2,
  PartyPopper,
  Printer,
  ShieldCheck,
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { FileUpload } from "./file-upload";
import { SignaturePad } from "./signature-pad";
import type { RaceCategory, EventSettings } from "@/types";

const bpOptions = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-", "Unknown"];
const genderOptions = ["Male", "Female", "Other"];

const DEFAULT_DECLARATION_BN =
  "আমি এতদ্বারা ঘোষণা করছি যে আমি শারীরিকভাবে সুস্থ এবং এই দৌড়ে অংশগ্রহণের জন্য পর্যাপ্ত প্রশিক্ষণ নিয়েছি। দূরপাল্লার দৌড়ের সাথে যুক্ত ঝুঁকি সম্পর্কে আমি অবগত এবং ইভেন্ট চলাকালীন যেকোনো আঘাত, অসুস্থতা বা ক্ষতির সম্পূর্ণ দায়ভার স্বেচ্ছায় গ্রহণ করছি। আমি আয়োজক, স্পনসর ও স্বেচ্ছাসেবকদের সকল দায় থেকে অব্যাহতি দিচ্ছি, নিজ খরচে জরুরি চিকিৎসার অনুমতি দিচ্ছি এবং প্রচারমূলক কাজে আমার ছবি বা ভিডিও ব্যবহারের সম্মতি প্রদান করছি।";

const DEFAULT_GUARDIAN_CONSENT_BN =
  "উপরোক্ত অপ্রাপ্তবয়স্কের পিতা/মাতা বা আইনগত অভিভাবক হিসেবে আমি তাকে MARATHON-2026-এ অংশগ্রহণের পূর্ণ অনুমতি দিচ্ছি। আমি নিশ্চিত করছি যে সে ন্যূনতম বয়সের শর্ত পূরণ করে ও শারীরিকভাবে সুস্থ এবং তার অংশগ্রহণজনিত যেকোনো দাবি বা দায় থেকে আয়োজকদের মুক্ত রাখছি। (বিব সংগ্রহের সময় অপ্রাপ্তবয়স্কের বয়সের প্রমাণপত্র ও অভিভাবকের পরিচয়পত্রের প্রতিলিপি জমা দিন।)";

const schema = z
  .object({
    full_name: z.string().min(3, "Full name is required"),
    bib_name: z.string().max(20, "Max 20 characters"),
    date_of_birth: z.string().min(1, "Date of birth is required"),
    gender: z.string().min(1, "Select gender"),
    blood_group: z.string().min(1, "Select blood group"),
    government_id_number: z.string().min(4, "Government ID is required"),
    mobile_number: z
      .string()
      .regex(/^[6-9]\d{9}$/, "Enter a valid 10-digit Indian mobile number"),
    email: z.string().email("Enter a valid email"),
    emergency_contact_name: z.string().min(3, "Emergency contact name is required"),
    emergency_relationship: z.string().min(2, "Relationship is required"),
    emergency_phone: z
      .string()
      .regex(/^[6-9]\d{9}$/, "Enter a valid 10-digit phone number"),
    residential_address: z.string().min(10, "Address is required"),
    medical_conditions: z.string().max(500),
    allergy: z.boolean(),
    asthma: z.boolean(),
    regular_medication: z.string().max(300),
    race_category_id: z.string().min(1, "Select a race category"),
    t_shirt_size: z.string().min(1, "Select T-shirt size"),
    estimated_finish_time: z.string(),
    previous_timing_link: z.string().url().optional().or(z.literal("")),
    running_club: z.string().max(120),
    declaration_accepted: z.literal(true, {
      message: "You must accept the declaration",
    }),
    health_declaration: z.literal(true, {
      message: "Health declaration is required",
    }),
    guardian_name: z.string(),
    guardian_relationship: z.string(),
    guardian_mobile: z.string(),
    guardian_id_number: z.string(),
    guardian_presence: z.boolean(),
  })
  .superRefine((data, ctx) => {
    const age = ageFromDob(data.date_of_birth);
    if (age !== null && age < 18) {
      if (data.guardian_name.trim().length < 3)
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ["guardian_name"],
          message: "Guardian name is required for participants under 18",
        });
      if (data.guardian_relationship.trim().length < 2)
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ["guardian_relationship"],
          message: "Guardian relationship is required",
        });
      if (!/^[6-9]\d{9}$/.test(data.guardian_mobile))
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ["guardian_mobile"],
          message: "Enter a valid 10-digit guardian mobile number",
        });
      if (data.guardian_id_number.trim().length < 4)
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ["guardian_id_number"],
          message: "Guardian government ID is required",
        });
    }
  });

type FormData = z.infer<typeof schema>;

export function ageFromDob(dob: string): number | null {
  if (!dob) return null;
  const d = new Date(dob);
  if (isNaN(d.getTime())) return null;
  const now = new Date();
  let age = now.getFullYear() - d.getFullYear();
  const m = now.getMonth() - d.getMonth();
  if (m < 0 || (m === 0 && now.getDate() < d.getDate())) age--;
  return age;
}

const STEPS = [
  { title: "Participant", fields: ["full_name", "bib_name", "date_of_birth", "gender", "blood_group", "government_id_number"] },
  { title: "Contact", fields: ["mobile_number", "email", "emergency_contact_name", "emergency_relationship", "emergency_phone", "residential_address", "medical_conditions", "regular_medication"] },
  { title: "Race", fields: ["race_category_id", "t_shirt_size", "estimated_finish_time", "previous_timing_link", "running_club"] },
  { title: "Declaration", fields: ["declaration_accepted", "health_declaration"] },
] as const;

export function RegistrationForm({
  categories,
  settings,
}: {
  categories: RaceCategory[];
  settings: EventSettings | null;
}) {
  const [step, setStep] = useState(0);
  const [photo, setPhoto] = useState<File | null>(null);
  const [photoError, setPhotoError] = useState<string | undefined>();
  const [signature, setSignature] = useState<string | null>(null);
  const [guardianSignature, setGuardianSignature] = useState<string | null>(null);
  const [ageProof, setAgeProof] = useState<File | null>(null);
  const [guardianId, setGuardianId] = useState<File | null>(null);
  const [minorDocError, setMinorDocError] = useState<string | undefined>();
  const [submitting, setSubmitting] = useState(false);
  const [serverError, setServerError] = useState<string | null>(null);
  const [result, setResult] = useState<{
    registration_id: string;
    receipt_url: string;
  } | null>(null);

  const {
    register,
    handleSubmit,
    trigger,
    control,
    formState: { errors },
  } = useForm<FormData>({
    resolver: zodResolver(schema),
    mode: "onTouched",
    defaultValues: {
      bib_name: "",
      medical_conditions: "",
      allergy: false,
      asthma: false,
      regular_medication: "",
      estimated_finish_time: "",
      previous_timing_link: "",
      running_club: "",
      guardian_presence: true,
    },
  });

  const dob = useWatch({ control, name: "date_of_birth" });
  const age = useMemo(() => ageFromDob(dob ?? ""), [dob]);
  const isMinor = age !== null && age < 18;
  const categoryId = useWatch({ control, name: "race_category_id" });
  const selectedCategory = categories.find(
    (c) => String(c.id) === categoryId,
  );
  const minimumAge = settings?.event.minimum_age ?? 0;
  const tshirtSizes = settings?.registration.tshirt_sizes ?? [
    "XS", "S", "M", "L", "XL", "XXL",
  ];

  const next = async () => {
    const valid = await trigger(STEPS[step].fields as unknown as readonly (keyof FormData)[]);
    if (!valid) return;
    if (step === 0 && !photo) {
      setPhotoError("Passport-size photograph is required");
      return;
    }
    if (step === 0 && minimumAge && age !== null && age < minimumAge) {
      setServerError(
        `Minimum age for this event is ${minimumAge} years. Please contact the organisers.`,
      );
      return;
    }
    setServerError(null);
    setStep((s) => Math.min(s + 1, STEPS.length - 1));
  };

  const onSubmit = async (data: FormData) => {
    if (!signature) {
      setServerError("Please provide your signature on the declaration step.");
      return;
    }
    if (isMinor && (!ageProof || !guardianId)) {
      setMinorDocError("Age proof and guardian ID uploads are mandatory for participants under 18.");
      return;
    }
    setMinorDocError(undefined);
    setSubmitting(true);
    setServerError(null);
    try {
      const minor = isMinor
        ? {
            guardian_name: data.guardian_name,
            guardian_relationship: data.guardian_relationship,
            guardian_mobile: data.guardian_mobile,
            guardian_id_number: data.guardian_id_number,
            guardian_signature: guardianSignature,
            guardian_presence: data.guardian_presence,
          }
        : null;
      const form = new FormData();
      form.append(
        "data",
        JSON.stringify({
          ...data,
          race_category_id: Number(data.race_category_id),
          age,
          signature,
          minor,
          method: "online",
        }),
      );
      if (photo) form.append("photo", photo);
      if (isMinor && ageProof) form.append("age_proof", ageProof);
      if (isMinor && guardianId) form.append("guardian_id", guardianId);

      const res = await fetch(
        `${process.env.NEXT_PUBLIC_WORDPRESS_API_URL ?? ""}/registration`,
        {
          method: "POST",
          body: form,
        },
      );
      const body = (await res.json()) as {
        registration_id?: string;
        receipt_url?: string;
        message?: string;
      };
      if (!res.ok) {
        throw new Error(body.message ?? "Registration failed. Please try again.");
      }
      setResult({
        registration_id: body.registration_id ?? "",
        receipt_url: body.receipt_url ?? "",
      });
      window.scrollTo({ top: 0, behavior: "smooth" });
    } catch (err) {
      setServerError(err instanceof Error ? err.message : "Registration failed");
    } finally {
      setSubmitting(false);
    }
  };

  if (result) {
    return (
      <motion.div
        initial={{ opacity: 0, scale: 0.95 }}
        animate={{ opacity: 1, scale: 1 }}
        className="glass mx-auto max-w-2xl rounded-3xl p-10 text-center"
      >
        <PartyPopper className="mx-auto h-14 w-14 text-nature" />
        <h2 className="mt-4 text-2xl font-extrabold">Registration Submitted!</h2>
        <p className="mt-2 text-sm text-white/65">
          Save your Registration ID. Your BIB number will be assigned by the
          organisers after approval.
        </p>
        <p className="mt-6 rounded-2xl bg-white/10 py-4 font-mono text-2xl font-bold tracking-wider">
          {result.registration_id}
        </p>
        <div className="mt-8 flex flex-wrap justify-center gap-3">
          <a href={result.receipt_url} target="_blank" rel="noreferrer">
            <Button variant="secondary" className="gap-2">
              <Printer className="h-4 w-4" /> DOWNLOAD RECEIPT
            </Button>
          </a>
          <a href={`/verify/${result.registration_id}`}>
            <Button variant="outline" className="gap-2">
              <ShieldCheck className="h-4 w-4" /> VERIFY REGISTRATION
            </Button>
          </a>
        </div>
      </motion.div>
    );
  }

  const err = (field: keyof FormData) =>
    errors[field] ? (
      <p className="mt-1.5 text-xs text-marathon-light">
        {errors[field]?.message as string}
      </p>
    ) : null;

  return (
    <form onSubmit={handleSubmit(onSubmit)} className="mx-auto max-w-3xl">
      <div className="mb-8 flex items-center justify-between">
        {STEPS.map((s, i) => (
          <div key={s.title} className="flex flex-1 items-center">
            <div
              className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold transition-colors ${
                i < step
                  ? "bg-nature text-navy"
                  : i === step
                    ? "bg-marathon text-white"
                    : "bg-white/10 text-white/50"
              }`}
            >
              {i < step ? <Check className="h-4 w-4" /> : i + 1}
            </div>
            {i < STEPS.length - 1 && (
              <div
                className={`mx-2 h-0.5 flex-1 rounded ${i < step ? "bg-nature" : "bg-white/10"}`}
              />
            )}
          </div>
        ))}
      </div>
      <p className="mb-6 text-center text-sm text-white/60">
        Step {step + 1} of {STEPS.length} —{" "}
        <span className="font-semibold text-white">{STEPS[step].title}</span>
      </p>

      <AnimatePresence mode="wait">
        <motion.div
          key={step}
          initial={{ opacity: 0, x: 24 }}
          animate={{ opacity: 1, x: 0 }}
          exit={{ opacity: 0, x: -24 }}
          transition={{ duration: 0.3 }}
          className="glass rounded-3xl p-6 sm:p-8"
        >
          {step === 0 && (
            <div className="grid gap-5 sm:grid-cols-2">
              <div className="sm:col-span-2">
                <Label htmlFor="full_name">Full Name *</Label>
                <Input id="full_name" {...register("full_name")} className="mt-1.5" />
                {err("full_name")}
              </div>
              <div>
                <Label htmlFor="bib_name">Name for BIB (max 20 chars)</Label>
                <Input id="bib_name" {...register("bib_name")} className="mt-1.5" />
                {err("bib_name")}
              </div>
              <div>
                <Label htmlFor="date_of_birth">Date of Birth *</Label>
                <Input
                  id="date_of_birth"
                  type="date"
                  {...register("date_of_birth")}
                  className="mt-1.5"
                />
                {err("date_of_birth")}
                {age !== null ? (
                  <p className="mt-1 text-xs text-nature">Age: {age} years</p>
                ) : null}
              </div>
              <div>
                <Label>Gender *</Label>
                <Select {...register("gender")} className="mt-1.5">
                  <option value="">Select…</option>
                  {genderOptions.map((g) => (
                    <option key={g} value={g}>
                      {g}
                    </option>
                  ))}
                </Select>
                {err("gender")}
              </div>
              <div>
                <Label>Blood Group *</Label>
                <Select {...register("blood_group")} className="mt-1.5">
                  <option value="">Select…</option>
                  {bpOptions.map((b) => (
                    <option key={b} value={b}>
                      {b}
                    </option>
                  ))}
                </Select>
                {err("blood_group")}
              </div>
              <div className="sm:col-span-2">
                <Label htmlFor="government_id_number">
                  Government ID Number (Aadhaar / Voter / Passport) *
                </Label>
                <Input
                  id="government_id_number"
                  {...register("government_id_number")}
                  className="mt-1.5"
                />
                {err("government_id_number")}
              </div>
              <div className="sm:col-span-2">
                <FileUpload
                  label="Passport-size Photograph *"
                  accept="image/jpeg,image/png"
                  maxSizeMb={5}
                  file={photo}
                  onChange={(f) => {
                    setPhoto(f);
                    setPhotoError(undefined);
                  }}
                  error={photoError}
                  hint="JPG or PNG, face clearly visible"
                />
              </div>
            </div>
          )}

          {step === 1 && (
            <div className="grid gap-5 sm:grid-cols-2">
              <div>
                <Label htmlFor="mobile_number">WhatsApp Mobile Number *</Label>
                <Input
                  id="mobile_number"
                  inputMode="numeric"
                  {...register("mobile_number")}
                  className="mt-1.5"
                />
                {err("mobile_number")}
              </div>
              <div>
                <Label htmlFor="email">Email Address *</Label>
                <Input id="email" type="email" {...register("email")} className="mt-1.5" />
                {err("email")}
              </div>
              <div>
                <Label htmlFor="emergency_contact_name">Emergency Contact Name *</Label>
                <Input
                  id="emergency_contact_name"
                  {...register("emergency_contact_name")}
                  className="mt-1.5"
                />
                {err("emergency_contact_name")}
              </div>
              <div>
                <Label htmlFor="emergency_relationship">Relationship *</Label>
                <Input
                  id="emergency_relationship"
                  {...register("emergency_relationship")}
                  className="mt-1.5"
                />
                {err("emergency_relationship")}
              </div>
              <div>
                <Label htmlFor="emergency_phone">Emergency Phone *</Label>
                <Input
                  id="emergency_phone"
                  inputMode="numeric"
                  {...register("emergency_phone")}
                  className="mt-1.5"
                />
                {err("emergency_phone")}
              </div>
              <div className="sm:col-span-2">
                <Label htmlFor="residential_address">Residential Address *</Label>
                <Textarea
                  id="residential_address"
                  {...register("residential_address")}
                  className="mt-1.5"
                />
                {err("residential_address")}
              </div>
              <div className="sm:col-span-2">
                <Label htmlFor="medical_conditions">
                  Medical Conditions (if any)
                </Label>
                <Textarea
                  id="medical_conditions"
                  {...register("medical_conditions")}
                  className="mt-1.5"
                  placeholder="Describe any medical condition the organisers should know about"
                />
                {err("medical_conditions")}
              </div>
              <div className="flex flex-wrap gap-6 sm:col-span-2">
                <label className="flex items-center gap-2 text-sm text-white/80">
                  <input
                    type="checkbox"
                    {...register("allergy")}
                    className="h-4 w-4 accent-marathon"
                  />
                  Allergy
                </label>
                <label className="flex items-center gap-2 text-sm text-white/80">
                  <input
                    type="checkbox"
                    {...register("asthma")}
                    className="h-4 w-4 accent-marathon"
                  />
                  Asthma
                </label>
              </div>
              <div className="sm:col-span-2">
                <Label htmlFor="regular_medication">Regular Medication</Label>
                <Input
                  id="regular_medication"
                  {...register("regular_medication")}
                  className="mt-1.5"
                />
              </div>
            </div>
          )}

          {step === 2 && (
            <div className="grid gap-5 sm:grid-cols-2">
              <div>
                <Label>Race Category *</Label>
                <Select {...register("race_category_id")} className="mt-1.5">
                  <option value="">Select…</option>
                  {categories
                    .filter((c) => c.is_active)
                    .map((c) => (
                      <option key={c.id} value={String(c.id)}>
                        {c.name} ({c.distance_km} km) — ₹{c.fee}
                      </option>
                    ))}
                </Select>
                {err("race_category_id")}
                {selectedCategory ? (
                  <p className="mt-1 text-xs text-white/50">
                    {selectedCategory.min_age}
                    {selectedCategory.max_age
                      ? `–${selectedCategory.max_age}`
                      : "+"}{" "}
                    years · Fee ₹{selectedCategory.fee}
                  </p>
                ) : null}
              </div>
              <div>
                <Label>T-shirt Size *</Label>
                <Select {...register("t_shirt_size")} className="mt-1.5">
                  <option value="">Select…</option>
                  {tshirtSizes.map((s) => (
                    <option key={s} value={s}>
                      {s}
                    </option>
                  ))}
                </Select>
                {err("t_shirt_size")}
              </div>
              <div>
                <Label htmlFor="estimated_finish_time">Estimated Finish Time</Label>
                <Input
                  id="estimated_finish_time"
                  placeholder="e.g. 1:45:00"
                  {...register("estimated_finish_time")}
                  className="mt-1.5"
                />
              </div>
              <div>
                <Label htmlFor="previous_timing_link">Previous Timing Link</Label>
                <Input
                  id="previous_timing_link"
                  placeholder="https://…"
                  {...register("previous_timing_link")}
                  className="mt-1.5"
                />
                {err("previous_timing_link")}
              </div>
              <div className="sm:col-span-2">
                <Label htmlFor="running_club">School / Running Club / Organization</Label>
                <Input
                  id="running_club"
                  {...register("running_club")}
                  className="mt-1.5"
                />
              </div>
            </div>
          )}

          {step === 3 && (
            <div className="space-y-6">
              <div className="rounded-2xl bg-white/5 p-5 text-sm leading-relaxed text-white/75">
                <p className="bengali font-semibold text-white">
                  ঘোষণা:
                </p>
                <p className="bengali mt-2">
                  {settings?.form?.declaration_bengali ?? DEFAULT_DECLARATION_BN}
                </p>
                <p className="mt-3 text-xs text-white/50">
                  I declare that I am participating voluntarily, I am medically fit
                  to run, and I waive any liability claims against the organisers,
                  volunteers and BANKURA MORNING WALKERS GROUP for incidents arising
                  during the event.
                </p>
              </div>
              <div className="space-y-3">
                <label className="flex items-start gap-3 text-sm text-white/80">
                  <input
                    type="checkbox"
                    {...register("health_declaration")}
                    className="mt-0.5 h-4 w-4 accent-marathon"
                  />
                  I declare that I am physically fit and healthy to participate in
                  this marathon. *
                </label>
                {err("health_declaration")}
                <label className="flex items-start gap-3 text-sm text-white/80">
                  <input
                    type="checkbox"
                    {...register("declaration_accepted")}
                    className="mt-0.5 h-4 w-4 accent-marathon"
                  />
                  I accept the liability waiver and the event rules. *
                </label>
                {err("declaration_accepted")}
              </div>
              <SignaturePad
                label="Participant Signature *"
                value={signature}
                onChange={setSignature}
              />

              {isMinor && (
                <div className="rounded-2xl border border-amber-400/30 bg-amber-400/5 p-5">
                  <p className="text-sm font-bold text-amber-300">
                    Minor Consent (Mandatory — participant is under 18)
                  </p>
                  <p className="bengali mt-2 text-sm leading-relaxed text-amber-100/80">
                    {(settings?.form?.guardian_consent_bengali ?? DEFAULT_GUARDIAN_CONSENT_BN).replace(
                      "[ইভেন্টের নাম]",
                      settings?.event?.event_name ?? "MARATHON-2026"
                    )}
                  </p>
                  <div className="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                      <Label>Guardian Full Name *</Label>
                      <Input {...register("guardian_name")} className="mt-1.5" />
                      {err("guardian_name")}
                    </div>
                    <div>
                      <Label>Guardian Relationship *</Label>
                      <Input
                        placeholder="Father / Mother / Guardian"
                        {...register("guardian_relationship")}
                        className="mt-1.5"
                      />
                      {err("guardian_relationship")}
                    </div>
                    <div>
                      <Label>Guardian Mobile *</Label>
                      <Input
                        inputMode="numeric"
                        {...register("guardian_mobile")}
                        className="mt-1.5"
                      />
                      {err("guardian_mobile")}
                    </div>
                    <div>
                      <Label>Guardian Government ID *</Label>
                      <Input {...register("guardian_id_number")} className="mt-1.5" />
                      {err("guardian_id_number")}
                    </div>
                    <label className="flex items-center gap-2 text-sm text-white/80 sm:col-span-2">
                      <input
                        type="checkbox"
                        {...register("guardian_presence")}
                        className="h-4 w-4 accent-marathon"
                      />
                      Guardian will be present on event day
                    </label>
                    <div className="sm:col-span-2">
                      <FileUpload
                        label="Age Proof Upload *"
                        accept="image/jpeg,image/png,application/pdf"
                        file={ageProof}
                        onChange={setAgeProof}
                        hint="Birth certificate / school ID"
                      />
                    </div>
                    <div className="sm:col-span-2">
                      <FileUpload
                        label="Guardian ID Upload *"
                        accept="image/jpeg,image/png,application/pdf"
                        file={guardianId}
                        onChange={setGuardianId}
                      />
                    </div>
                    <div className="sm:col-span-2">
                      <SignaturePad
                        label="Guardian Signature *"
                        value={guardianSignature}
                        onChange={setGuardianSignature}
                      />
                    </div>
                  </div>
                  {minorDocError ? (
                    <p className="mt-3 text-xs text-marathon-light">{minorDocError}</p>
                  ) : null}
                </div>
              )}
            </div>
          )}
        </motion.div>
      </AnimatePresence>

      {serverError ? (
        <p className="mt-4 rounded-xl bg-marathon/15 px-4 py-3 text-sm text-marathon-light">
          {serverError}
        </p>
      ) : null}

      <div className="mt-8 flex items-center justify-between">
        <Button
          type="button"
          variant="ghost"
          onClick={() => setStep((s) => Math.max(0, s - 1))}
          disabled={step === 0}
          className="gap-1.5"
        >
          <ChevronLeft className="h-4 w-4" /> Back
        </Button>
        {step < STEPS.length - 1 ? (
          <Button type="button" onClick={next} className="gap-1.5">
            Continue <ChevronRight className="h-4 w-4" />
          </Button>
        ) : (
          <Button type="submit" disabled={submitting} className="gap-2 shadow-glow-red">
            {submitting ? (
              <>
                <Loader2 className="h-4 w-4 animate-spin" /> Submitting…
              </>
            ) : (
              "SUBMIT REGISTRATION"
            )}
          </Button>
        )}
      </div>
    </form>
  );
}
