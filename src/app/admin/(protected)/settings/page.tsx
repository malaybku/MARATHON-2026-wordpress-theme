import type { Metadata } from "next";
import { SettingsClient } from "./settings-client";

export const metadata: Metadata = { title: "Event Settings", robots: { index: false } };

export default function SettingsPage() {
  return (
    <div>
      <h1 className="text-2xl font-black">Event Settings</h1>
      <p className="mb-6 text-sm text-white/55">
        All public website content is driven by these settings via the WordPress REST API.
      </p>
      <SettingsClient />
    </div>
  );
}
