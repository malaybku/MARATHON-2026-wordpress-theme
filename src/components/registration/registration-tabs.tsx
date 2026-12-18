"use client";

import { useState } from "react";
import { motion } from "framer-motion";
import { Monitor, Printer } from "lucide-react";
import { RegistrationForm } from "@/components/registration/registration-form";
import { OfflineRegistration } from "@/components/registration/offline-registration";
import type { RaceCategory, EventSettings } from "@/types";

export function RegistrationTabs({
  categories,
  settings,
  onlineEnabled,
  offlineEnabled,
}: {
  categories: RaceCategory[];
  settings: EventSettings | null;
  onlineEnabled: boolean;
  offlineEnabled: boolean;
}) {
  const [tab, setTab] = useState<"online" | "offline">(
    onlineEnabled ? "online" : "offline",
  );

  const tabs = [
    { id: "online" as const, label: "Online Registration", icon: Monitor, enabled: onlineEnabled },
    { id: "offline" as const, label: "Form Download & Upload", icon: Printer, enabled: offlineEnabled },
  ];

  return (
    <div>
      <div className="mx-auto mb-10 flex w-fit rounded-full glass p-1.5">
        {tabs.map((t) => (
          <button
            key={t.id}
            type="button"
            disabled={!t.enabled}
            onClick={() => setTab(t.id)}
            className={`relative flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold transition-colors ${
              tab === t.id ? "text-white" : "text-white/55 hover:text-white/80"
            } ${!t.enabled ? "cursor-not-allowed opacity-40" : ""}`}
          >
            {tab === t.id && (
              <motion.span
                layoutId="reg-tab"
                className="absolute inset-0 rounded-full bg-marathon"
              />
            )}
            <t.icon className="relative z-10 h-4 w-4" />
            <span className="relative z-10">{t.label}</span>
          </button>
        ))}
      </div>

      <motion.div
        key={tab}
        initial={{ opacity: 0, y: 16 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.35 }}
      >
        {tab === "online" ? (
          <RegistrationForm categories={categories} settings={settings} />
        ) : (
          <OfflineRegistration categories={categories} settings={settings} />
        )}
      </motion.div>
    </div>
  );
}
