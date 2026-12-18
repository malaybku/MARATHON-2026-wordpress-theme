import type { Metadata } from "next";
import { Mail, MapPin, Phone, MessageCircle } from "lucide-react";
import { getSettings } from "@/lib/wordpress/endpoints";

export const revalidate = 300;

export const metadata: Metadata = {
  title: "Contact",
  description: "Contact the MARATHON-2026 organising team, BANKURA MORNING WALKERS GROUP.",
};

export default async function ContactPage() {
  const settings = await getSettings();
  const contact = settings?.contact;
  return (
    <div className="mx-auto max-w-4xl px-4 pb-24 pt-32 sm:px-6">
      <header className="mb-10 text-center">
        <p className="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          Contact
        </p>
        <h1 className="mt-3 text-4xl font-black sm:text-5xl">Get in Touch</h1>
        <p className="bengali mt-3 text-white/60">
          যেকোনো প্রশ্ন থাকলে আয়োজক কমিটির সঙ্গে যোগাযোগ করুন।
        </p>
      </header>
      <div className="grid gap-5 sm:grid-cols-2">
        {contact?.email ? (
          <a
            href={`mailto:${contact.email}`}
            className="glass flex items-center gap-4 rounded-2xl p-6 transition hover:bg-white/10"
          >
            <Mail className="h-8 w-8 text-marathon" />
            <span>
              <span className="block text-xs uppercase tracking-wider text-white/50">
                Email
              </span>
              <span className="font-semibold">{contact.email}</span>
            </span>
          </a>
        ) : null}
        {contact?.phone ? (
          <a
            href={`tel:${contact.phone}`}
            className="glass flex items-center gap-4 rounded-2xl p-6 transition hover:bg-white/10"
          >
            <Phone className="h-8 w-8 text-marathon" />
            <span>
              <span className="block text-xs uppercase tracking-wider text-white/50">
                Phone
              </span>
              <span className="font-semibold">{contact.phone}</span>
            </span>
          </a>
        ) : null}
        {contact?.whatsapp ? (
          <a
            href={`https://wa.me/${contact.whatsapp.replace(/\D/g, "")}`}
            target="_blank"
            rel="noreferrer"
            className="glass flex items-center gap-4 rounded-2xl p-6 transition hover:bg-white/10"
          >
            <MessageCircle className="h-8 w-8 text-nature" />
            <span>
              <span className="block text-xs uppercase tracking-wider text-white/50">
                WhatsApp
              </span>
              <span className="font-semibold">{contact.whatsapp}</span>
            </span>
          </a>
        ) : null}
        {contact?.address ? (
          <div className="glass flex items-start gap-4 rounded-2xl p-6">
            <MapPin className="mt-1 h-8 w-8 text-marathon" />
            <span>
              <span className="block text-xs uppercase tracking-wider text-white/50">
                Address
              </span>
              <span className="font-semibold">{contact.address}</span>
            </span>
          </div>
        ) : null}
      </div>
      <div className="glass mt-8 rounded-3xl p-8 text-center">
        <p className="text-sm text-white/70">
          Event Venue: {settings?.event.start_location ?? "Bankura Zilla Parishad Auditorium, Bankura, West Bengal"}
        </p>
        <p className="mt-2 text-xs text-white/40">
          Reporting time: {settings?.event.reporting_time ?? "To be announced"} · Start time: {settings?.event.start_time ?? "To be announced"}
        </p>
      </div>
    </div>
  );
}
