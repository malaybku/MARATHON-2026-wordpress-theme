"use client";

import { useCallback, useEffect, useState } from "react";
import { useSearchParams } from "next/navigation";
import { ShieldCheck, ShieldX, Loader2, Search } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import type { VerifyResult } from "@/types";

export function VerifyClient() {
  const params = useSearchParams();
  const initialId = params.get("id") ?? "";
  const [value, setValue] = useState(initialId);
  const [loading, setLoading] = useState(false);
  const [result, setResult] = useState<VerifyResult | null>(null);
  const [error, setError] = useState<string | null>(null);

  const verify = useCallback(async (id: string) => {
    if (!id.trim()) return;
    setLoading(true);
    setError(null);
    setResult(null);
    try {
      const res = await fetch(
        `${process.env.NEXT_PUBLIC_WORDPRESS_API_URL ?? ""}/registration/verify/${encodeURIComponent(id.trim())}`,
        { cache: "no-store" },
      );
      const body = await res.json();
      if (!res.ok) {
        if (res.status === 404) {
          setResult({ ...body, valid: false } as VerifyResult);
        } else {
          throw new Error(body.message ?? "Verification failed");
        }
      } else {
        setResult(body as VerifyResult);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Verification failed");
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (!initialId) return;
    const t = setTimeout(() => verify(initialId), 0);
    return () => clearTimeout(t);
  }, [initialId, verify]);

  const tone = (status: string) =>
    status === "approved" ? "success" : status === "rejected" ? "danger" : "warning";

  return (
    <div className="mx-auto max-w-xl px-4 pb-24 pt-32 sm:px-6">
      <header className="mb-10 text-center">
        <p className="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          Verification
        </p>
        <h1 className="mt-3 text-4xl font-black">Verify Registration</h1>
        <p className="mt-3 text-sm text-white/60">
          Enter a Registration ID (e.g. BMWM26-00001) to confirm it is genuine.
        </p>
      </header>

      <form
        onSubmit={(e) => {
          e.preventDefault();
          verify(value);
        }}
        className="glass flex gap-3 rounded-2xl p-4"
      >
        <Input
          value={value}
          onChange={(e) => setValue(e.target.value.toUpperCase())}
          placeholder="BMWM26-00001"
          className="font-mono"
          aria-label="Registration ID"
        />
        <Button type="submit" disabled={loading} className="gap-2">
          {loading ? (
            <Loader2 className="h-4 w-4 animate-spin" />
          ) : (
            <Search className="h-4 w-4" />
          )}
          Verify
        </Button>
      </form>

      {error ? (
        <p className="mt-6 rounded-xl bg-marathon/15 px-4 py-3 text-sm text-marathon-light">
          {error}
        </p>
      ) : null}

      {result ? (
        <div
          className={`mt-8 rounded-3xl p-8 text-center ${
            result.valid ? "glass border-nature/40" : "glass border-marathon/40"
          }`}
        >
          {result.valid ? (
            <>
              <ShieldCheck className="mx-auto h-12 w-12 text-nature" />
              <p className="mt-3 text-lg font-bold">Valid Registration</p>
              <p className="font-mono text-xl font-bold">{result.registration_id}</p>
              <dl className="mt-6 space-y-2 text-sm">
                {result.bib_number ? (
                  <div className="flex justify-between border-b border-white/10 pb-2">
                    <dt className="text-white/50">BIB Number</dt>
                    <dd className="font-bold">{result.bib_number}</dd>
                  </div>
                ) : null}
                <div className="flex justify-between border-b border-white/10 pb-2">
                  <dt className="text-white/50">Race Category</dt>
                  <dd>{result.race_category || "—"}</dd>
                </div>
                <div className="flex justify-between border-b border-white/10 pb-2">
                  <dt className="text-white/50">Event</dt>
                  <dd>{result.event_name}</dd>
                </div>
                <div className="flex justify-between border-b border-white/10 pb-2">
                  <dt className="text-white/50">Event Date</dt>
                  <dd>{result.event_date}</dd>
                </div>
                <div className="flex justify-between pt-1">
                  <dt className="text-white/50">Status</dt>
                  <dd className="flex gap-2">
                    <Badge tone={tone(result.registration_status)}>
                      {result.registration_status}
                    </Badge>
                    {result.payment_status ? (
                      <Badge
                        tone={
                          result.payment_status === "completed" ? "success" : "warning"
                        }
                      >
                        payment: {result.payment_status}
                      </Badge>
                    ) : null}
                  </dd>
                </div>
              </dl>
            </>
          ) : (
            <>
              <ShieldX className="mx-auto h-12 w-12 text-marathon" />
              <p className="mt-3 text-lg font-bold">Registration not found</p>
              <p className="mt-1 text-sm text-white/60">
                &ldquo;{result.registration_id}&rdquo; does not match any registration.
                Check the ID on your receipt.
              </p>
            </>
          )}
        </div>
      ) : null}
    </div>
  );
}
