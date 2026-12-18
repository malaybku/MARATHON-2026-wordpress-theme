"use client";

import { useEffect, useState } from "react";
import { Loader2, Save } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select } from "@/components/ui/select";
import { Textarea } from "@/components/ui/textarea";
import type { EventSettings } from "@/types";

export function SettingsClient() {
  const [settings, setSettings] = useState<EventSettings | null>(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [saved, setSaved] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    fetch("/api/admin/settings")
      .then((r) => (r.ok ? r.json() : null))
      .then((s) => setSettings(s))
      .finally(() => setLoading(false));
  }, []);

  if (loading) {
    return (
      <div className="p-12 text-center">
        <Loader2 className="mx-auto h-6 w-6 animate-spin text-white/40" />
      </div>
    );
  }
  if (!settings) {
    return (
      <p className="glass rounded-2xl p-10 text-center text-sm text-white/60">
        Could not load settings from WordPress.
      </p>
    );
  }

  const set = <K extends keyof EventSettings>(key: K, value: EventSettings[K]) =>
    setSettings((s) => (s ? { ...s, [key]: value } : s));

  const save = async () => {
    if (!settings) return;
    setSaving(true);
    setSaved(false);
    setError(null);
    try {
      const res = await fetch("/api/admin/settings", {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(settings),
      });
      if (!res.ok) {
        const body = await res.json().catch(() => null);
        throw new Error(body?.message ?? "Save failed");
      }
      setSaved(true);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Save failed");
    } finally {
      setSaving(false);
    }
  };

  const field = (
    label: string,
    key: string,
    type = "text",
    value?: string | number,
  ) => (
    <div>
      <Label>{label}</Label>
      <Input
        type={type}
        value={value ?? ""}
        onChange={(e) => {
          const path = key.split(".");
          setSettings((s) => {
            if (!s) return s;
            const clone = structuredClone(s) as unknown as Record<string, unknown>;
            let obj = clone;
            for (let i = 0; i < path.length - 1; i++) {
              obj = obj[path[i]] as Record<string, unknown>;
            }
            obj[path[path.length - 1]] = e.target.value;
            return clone as unknown as EventSettings;
          });
        }}
        className="mt-1.5"
      />
    </div>
  );

  return (
    <div className="space-y-6">
      <section className="glass rounded-2xl p-6">
        <h2 className="text-sm font-bold uppercase tracking-wider text-white/60">
          Event
        </h2>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          {field("Event Name", "event.event_name", "text", settings.event.event_name)}
          {field("Event Year", "event.event_year", "number", settings.event.event_year)}
          {field("Event Date", "event.event_date", "text", settings.event.event_date)}
          {field("Reporting Time", "event.reporting_time", "text", settings.event.reporting_time)}
          {field("Start Time", "event.start_time", "text", settings.event.start_time)}
          {field("Starting Point", "event.start_location", "text", settings.event.start_location)}
          {field("Finishing Point", "event.finish_location", "text", settings.event.finish_location)}
          {field("Registration Opens", "event.registration_open", "text", settings.event.registration_open)}
          {field("Registration Closes", "event.registration_close", "text", settings.event.registration_close)}
          {field("Minimum Age", "event.minimum_age", "number", settings.event.minimum_age)}
          {field("Default Registration Fee (₹)", "event.registration_fee", "number", settings.event.registration_fee)}
        </div>
        <div className="mt-4">
          <Label>Event Description</Label>
          <Textarea
            value={settings.event.event_description}
            onChange={(e) =>
              set("event", { ...settings.event, event_description: e.target.value })
            }
            className="mt-1.5"
          />
        </div>
      </section>

      <section className="glass rounded-2xl p-6">
        <h2 className="text-sm font-bold uppercase tracking-wider text-white/60">
          Branding &amp; Content
        </h2>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          {field("Organizer Name", "branding.organizer_name", "text", settings.branding.organizer_name)}
          {field("Logo URL", "branding.logo_url", "text", settings.branding.logo_url)}
          {field("Hero Banner URL", "branding.hero_banner_url", "text", settings.branding.hero_banner_url)}
          {field("Tagline", "branding.tagline", "text", settings.branding.tagline)}
        </div>
        <div className="mt-4">
          <Label>About (Bengali)</Label>
          <Textarea
            value={settings.branding.about_bengali}
            onChange={(e) =>
              set("branding", { ...settings.branding, about_bengali: e.target.value })
            }
            className="bengali mt-1.5"
            rows={5}
          />
        </div>
      </section>

      <section className="glass rounded-2xl p-6">
        <h2 className="text-sm font-bold uppercase tracking-wider text-white/60">
          Registration
        </h2>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          {field("Registration ID Prefix", "registration.id_prefix", "text", settings.registration.id_prefix)}
          {field("BIB Prefix", "registration.bib_prefix", "text", settings.registration.bib_prefix)}
          {field("BIB Start Number", "registration.bib_start_number", "number", settings.registration.bib_start_number)}
          {field("Route Distance (km)", "registration.route_distance_km", "number", settings.registration.route_distance_km)}
          <div>
            <Label>T-shirt Sizes (comma separated)</Label>
            <Input
              value={settings.registration.tshirt_sizes.join(", ")}
              onChange={(e) =>
                set("registration", {
                  ...settings.registration,
                  tshirt_sizes: e.target.value.split(",").map((s) => s.trim()).filter(Boolean),
                })
              }
              className="mt-1.5"
            />
          </div>
          <div>
            <Label>Online Registration</Label>
            <Select
              value={settings.registration.online_enabled ? "1" : "0"}
              onChange={(e) =>
                set("registration", {
                  ...settings.registration,
                  online_enabled: e.target.value === "1",
                })
              }
              className="mt-1.5"
            >
              <option value="1">Enabled</option>
              <option value="0">Disabled</option>
            </Select>
          </div>
          <div>
            <Label>Offline Form Registration</Label>
            <Select
              value={settings.registration.offline_form_enabled ? "1" : "0"}
              onChange={(e) =>
                set("registration", {
                  ...settings.registration,
                  offline_form_enabled: e.target.value === "1",
                })
              }
              className="mt-1.5"
            >
              <option value="1">Enabled</option>
              <option value="0">Disabled</option>
            </Select>
          </div>
          <div>
            <Label>Route Status</Label>
            <Select
              value={settings.registration.is_provisional_route ? "1" : "0"}
              onChange={(e) =>
                set("registration", {
                  ...settings.registration,
                  is_provisional_route: e.target.value === "1",
                })
              }
              className="mt-1.5"
            >
              <option value="1">Provisional</option>
              <option value="0">Verified</option>
            </Select>
          </div>
        </div>
      </section>

      <section className="glass rounded-2xl p-6">
        <h2 className="text-sm font-bold uppercase tracking-wider text-white/60">
          Contact
        </h2>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          {field("Email", "contact.email", "text", settings.contact.email)}
          {field("Phone", "contact.phone", "text", settings.contact.phone)}
          {field("WhatsApp", "contact.whatsapp", "text", settings.contact.whatsapp)}
          {field("Address", "contact.address", "text", settings.contact.address)}
        </div>
      </section>

      <div className="sticky bottom-4 flex items-center gap-3">
        <Button onClick={save} disabled={saving} className="gap-2 shadow-glow-red">
          {saving ? (
            <Loader2 className="h-4 w-4 animate-spin" />
          ) : (
            <Save className="h-4 w-4" />
          )}
          Save Settings
        </Button>
        {saved ? <span className="text-sm text-nature">Saved ✓</span> : null}
        {error ? <span className="text-sm text-marathon-light">{error}</span> : null}
      </div>
    </div>
  );
}
