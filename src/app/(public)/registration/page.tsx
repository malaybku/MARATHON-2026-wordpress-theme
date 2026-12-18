import type { Metadata } from "next";
import { RegistrationTabs } from "@/components/registration/registration-tabs";
import { getCategories, getSettings } from "@/lib/wordpress/endpoints";

export const revalidate = 60;

export const metadata: Metadata = {
  title: "Registration",
  description:
    "Register for MARATHON-2026 online or download the official Bengali registration form, fill, sign, scan and upload.",
};

export default async function RegistrationPage() {
  const [categories, settings] = await Promise.all([
    getCategories(),
    getSettings(),
  ]);
  const closed =
    settings?.event.registration_close &&
    new Date(settings.event.registration_close.replace(" ", "T")) < new Date();

  return (
    <div className="mx-auto max-w-6xl px-4 pb-24 pt-32 sm:px-6 lg:px-8">
      <header className="mb-10 text-center">
        <p className="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          Registration
        </p>
        <h1 className="mt-3 text-4xl font-black sm:text-5xl">
          Join <span className="text-gradient-red">MARATHON-2026</span>
        </h1>
        <p className="mt-3 text-sm text-white/60">
          Registration ID &amp; receipt are issued instantly. BIB numbers are
          assigned after approval.
        </p>
      </header>

      {closed ? (
        <div className="glass mx-auto max-w-xl rounded-3xl p-10 text-center">
          <p className="text-lg font-bold">Registration is closed</p>
          <p className="mt-2 text-sm text-white/60">
            The registration window closed on {settings?.event.registration_close}.
          </p>
        </div>
      ) : (
        <RegistrationTabs
          categories={categories}
          settings={settings}
          onlineEnabled={settings?.registration.online_enabled ?? true}
          offlineEnabled={settings?.registration.offline_form_enabled ?? true}
        />
      )}
    </div>
  );
}
