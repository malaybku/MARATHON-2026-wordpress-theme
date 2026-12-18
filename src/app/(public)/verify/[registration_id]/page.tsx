import type { Metadata } from "next";
import { Suspense } from "react";
import { VerifyClient } from "../verify-client";

export const metadata: Metadata = {
  title: "Verify Registration",
  robots: { index: false },
};

export default function VerifyIdPage() {
  return (
    <Suspense>
      <VerifyClient />
    </Suspense>
  );
}
