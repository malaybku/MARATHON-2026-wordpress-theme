import type { Metadata } from "next";
import { Suspense } from "react";
import { VerifyClient } from "./verify-client";

export const metadata: Metadata = {
  title: "Verify Registration",
  description:
    "Verify a MARATHON-2026 registration using its Registration ID. Public verification — no private participant details are shown.",
  robots: { index: false },
};

export default function VerifyPage() {
  return (
    <Suspense>
      <VerifyClient />
    </Suspense>
  );
}
