import type { Metadata } from "next";
import { RouteView } from "@/components/route-map/route-view";
import { getRoute, getSettings } from "@/lib/wordpress/endpoints";

export const revalidate = 300;

export const metadata: Metadata = {
  title: "Marathon Route",
  description:
    "Official MARATHON-2026 route: Bankura Zilla Parishad Auditorium and surrounding landmarks, with an interactive animated map.",
};

export default async function RoutePage() {
  const [locations, settings] = await Promise.all([getRoute(), getSettings()]);

  return (
    <div className="mx-auto max-w-7xl px-4 pb-24 pt-32 sm:px-6 lg:px-8">
      <header className="mb-10 text-center">
        <p className="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          Marathon Route
        </p>
        <h1 className="mt-3 text-4xl font-black sm:text-5xl">
          The Course of <span className="text-gradient-red">MARATHON-2026</span>
        </h1>
        <p className="bengali mx-auto mt-4 max-w-2xl text-white/65">
          শুরু ও শেষ — ব্যাংকুরা জিলা পরিষদ অডিটোরিয়াম। পথ ধরে ব্যাংকুরার মাটি, প্রকৃতি ও
          মানুষ।
        </p>
      </header>

      {locations.length === 0 ? (
        <div className="glass mx-auto max-w-xl rounded-3xl p-10 text-center">
          <p className="text-lg font-semibold">Route not published yet</p>
          <p className="mt-2 text-sm text-white/60">
            The organisers are finalising the official route. Please check back
            soon.
          </p>
        </div>
      ) : (
        <RouteView
          locations={locations}
          provisional={settings?.registration.is_provisional_route ?? true}
          adminDistanceKm={settings?.registration.route_distance_km ?? 0}
        />
      )}
    </div>
  );
}
