import Link from "next/link";
import { Hero } from "@/components/landing/hero";
import { Countdown } from "@/components/landing/countdown";
import { AboutHighlights } from "@/components/landing/about-highlights";
import { CategoryStrip } from "@/components/landing/category-strip";
import { GalleryMasonry } from "@/components/landing/gallery-masonry";
import { getEvent, getSettings, getCategories, getGallery } from "@/lib/wordpress/endpoints";

export const revalidate = 60;

export default async function HomePage() {
  const [event, settings, categories, gallery] = await Promise.all([
    getEvent(),
    getSettings(),
    getCategories(),
    getGallery(),
  ]);

  return (
    <>
      <Hero event={event} categories={categories} />
      <Countdown eventDate={event?.event_date ?? null} />
      <AboutHighlights settings={settings} />
      <CategoryStrip categories={categories} />
      <section className="py-16 pb-24">
        <div className="mx-auto max-w-6xl px-4 sm:px-6">
          <h2 className="mb-2 text-center text-2xl font-extrabold sm:text-3xl">
            Event Gallery
          </h2>
          <p className="mb-10 text-center text-sm text-white/55">
            Moments from our community events
          </p>
          <GalleryMasonry items={gallery} compact />
        </div>
      </section>
      <section className="relative overflow-hidden py-20">
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(24,46,171,0.35),transparent_65%)]" />
        <div className="relative mx-auto max-w-3xl px-4 text-center sm:px-6">
          <h2 className="text-3xl font-black sm:text-4xl">
            Ready to run <span className="text-gradient-red">Bankura?</span>
          </h2>
          <p className="bengali mt-4 text-white/70">
            সুস্থ থাকুন, দৌড়ান — ব্যাংকুরার গর্ব হোন।
          </p>
          <Link
            href="/registration"
            className="mt-8 inline-flex h-14 items-center rounded-full bg-marathon px-10 text-base font-bold shadow-glow-red transition hover:bg-marathon-dark"
          >
            REGISTER NOW
          </Link>
        </div>
      </section>
    </>
  );
}
