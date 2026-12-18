import type { Metadata } from "next";
import { GalleryMasonry } from "@/components/landing/gallery-masonry";
import { getGallery } from "@/lib/wordpress/endpoints";

export const revalidate = 120;

export const metadata: Metadata = {
  title: "Gallery",
  description:
    "Photo gallery of MARATHON-2026 and BANKURA MORNING WALKERS GROUP events.",
};

export default async function GalleryPage() {
  const gallery = await getGallery();
  return (
    <div className="mx-auto max-w-7xl px-4 pb-24 pt-32 sm:px-6 lg:px-8">
      <header className="mb-10 text-center">
        <p className="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          Gallery
        </p>
        <h1 className="mt-3 text-4xl font-black sm:text-5xl">Event Moments</h1>
      </header>
      {gallery.length === 0 ? (
        <p className="glass mx-auto max-w-md rounded-3xl p-10 text-center text-white/60">
          Photos will be published here soon.
        </p>
      ) : (
        <GalleryMasonry items={gallery} />
      )}
    </div>
  );
}
