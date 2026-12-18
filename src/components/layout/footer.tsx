import Link from "next/link";
import { Mail, MapPin, Phone } from "lucide-react";
import type { EventSettings } from "@/types";

export function Footer({ settings }: { settings: EventSettings | null }) {
  return (
    <footer className="border-t border-white/10 bg-navy-soft/60">
      <div className="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-3 lg:px-8">
        <div>
          <p className="text-lg font-extrabold">
            MARATHON<span className="text-marathon">-2026</span>
          </p>
          <p className="mt-1 text-xs uppercase tracking-[0.2em] text-white/50">
            {settings?.branding.organizer_name ?? "BANKURA MORNING WALKERS GROUP"}
          </p>
          <p className="bengali mt-4 text-sm text-white/70">
            {settings?.branding.tagline ??
              "Run for Fitness. Run for Unity. Run for Bankura."}
          </p>
        </div>
        <div>
          <p className="text-sm font-bold uppercase tracking-wider text-white/70">
            Quick Links
          </p>
          <ul className="mt-4 space-y-2 text-sm text-white/60">
            {[
              ["/about", "About Marathon"],
              ["/route", "Marathon Route"],
              ["/registration", "Registration"],
              ["/gallery", "Gallery"],
              ["/verify", "Verify Registration"],
              ["/contact", "Contact"],
            ].map(([href, label]) => (
              <li key={href}>
                <Link href={href} className="hover:text-white">
                  {label}
                </Link>
              </li>
            ))}
          </ul>
        </div>
        <div>
          <p className="text-sm font-bold uppercase tracking-wider text-white/70">
            Contact
          </p>
          <ul className="mt-4 space-y-3 text-sm text-white/60">
            {settings?.contact.email ? (
              <li className="flex items-center gap-2">
                <Mail className="h-4 w-4 text-marathon" /> {settings.contact.email}
              </li>
            ) : null}
            {settings?.contact.phone ? (
              <li className="flex items-center gap-2">
                <Phone className="h-4 w-4 text-marathon" /> {settings.contact.phone}
              </li>
            ) : null}
            {settings?.contact.address ? (
              <li className="flex items-start gap-2">
                <MapPin className="mt-0.5 h-4 w-4 text-marathon" />
                <span>{settings.contact.address}</span>
              </li>
            ) : null}
          </ul>
        </div>
      </div>
      <div className="border-t border-white/5 py-5 text-center text-xs text-white/40">
        © {new Date().getFullYear()} BANKURA MORNING WALKERS GROUP · MARATHON-2026.
        All rights reserved.
      </div>
    </footer>
  );
}
