import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { AboutHighlights } from "@/components/landing/about-highlights";
import { getSettings } from "@/lib/wordpress/endpoints";

export const revalidate = 120;

export const metadata: Metadata = {
  title: "About Marathon",
  description:
    "The story behind MARATHON-2026 — organised by BANKURA MORNING WALKERS GROUP to unite Bankura through fitness, discipline and community spirit.",
};

export default async function AboutPage() {
  const settings = await getSettings();
  return (
    <div className="pt-16">
      <section className="mx-auto max-w-4xl px-4 pb-8 pt-24 text-center sm:px-6">
        <p className="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          About Marathon
        </p>
        <h1 className="mt-3 text-4xl font-black sm:text-5xl">
          Run for Fitness. Run for Unity.
        </h1>
        <p className="bengali mt-6 text-lg leading-loose text-white/75">
          {settings?.branding.about_bengali ||
            "ব্যাংকুরার মাটি, প্রকৃতি ও মানুষের প্রাণশক্তিকে একসূত্রে বাঁধতে BANKURA MORNING WALKERS GROUP-এর উদ্যোগে আয়োজিত হচ্ছে MARATHON-2026।"}
        </p>
        {settings?.branding.logo_url ? (
          <Image
            src={settings.branding.logo_url}
            alt="BANKURA MORNING WALKERS GROUP"
            width={160}
            height={140}
            unoptimized={settings.branding.logo_url.startsWith("http")}
            className="mx-auto mt-10 rounded-2xl bg-white p-2"
          />
        ) : null}
      </section>
      <AboutHighlights settings={settings} />
      <section className="pb-24 text-center">
        <Link
          href="/registration"
          className="inline-flex h-14 items-center rounded-full bg-marathon px-10 text-base font-bold shadow-glow-red transition hover:bg-marathon-dark"
        >
          REGISTER NOW
        </Link>
      </section>
    </div>
  );
}
