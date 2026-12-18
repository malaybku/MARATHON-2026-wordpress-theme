"use client";

import { motion } from "framer-motion";
import {
  HeartPulse,
  Users,
  Landmark,
  ClipboardCheck,
  Medal,
  type LucideIcon,
} from "lucide-react";
import type { EventSettings } from "@/types";

const highlights: { icon: LucideIcon; title: string; text: string; color: string }[] = [
  {
    icon: HeartPulse,
    title: "Run for Health",
    text: "Every stride builds a fitter, more aware community — morning walkers leading from the front.",
    color: "text-marathon",
  },
  {
    icon: Users,
    title: "Unity & Community",
    text: "One route, thousands of neighbours — running together for social harmony and friendship.",
    color: "text-nature",
  },
  {
    icon: Landmark,
    title: "Bankura's Sporting Spirit",
    text: "Showcasing the soil, nature and energy of Bankura on a professionally-managed course.",
    color: "text-royal-light",
  },
  {
    icon: ClipboardCheck,
    title: "Professional Event Management",
    text: "Timed categories, route marshals, hydration and medical support throughout the course.",
    color: "text-amber-300",
  },
  {
    icon: Medal,
    title: "Participant Recognition",
    text: "Finisher certificates, BIB numbers and receipts for every registered participant.",
    color: "text-white",
  },
];

export function AboutHighlights({ settings }: { settings: EventSettings | null }) {
  const about =
    settings?.branding.about_bengali ||
    "ব্যাংকুরার মাটি, প্রকৃতি ও মানুষের প্রাণশক্তিকে একসূত্রে বাঁধতে BANKURA MORNING WALKERS GROUP-এর উদ্যোগে আয়োজিত হচ্ছে MARATHON-2026। এই দৌড় শুধুমাত্র একটি প্রতিযোগিতা নয়, এটি সুস্থ জীবনযাপন, শৃঙ্খলা, ঐক্য এবং সামাজিক সম্প্রীতির এক অনন্য উদ্যোগ। আসুন, দৌড়ের মাধ্যমে গড়ে তুলি সুস্থ ও সচেতন সমাজ।";

  return (
    <>
      <section className="relative py-24">
        <div className="mx-auto max-w-4xl px-4 text-center sm:px-6">
          <motion.p
            initial={{ opacity: 0 }}
            whileInView={{ opacity: 1 }}
            viewport={{ once: true }}
            className="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light"
          >
            About Marathon
          </motion.p>
          <motion.h2
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            transition={{ duration: 0.6 }}
            className="mt-4 text-3xl font-extrabold sm:text-4xl"
          >
            One Run. One Bankura.
          </motion.h2>
          <motion.p
            initial={{ opacity: 0, y: 24 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            transition={{ duration: 0.7, delay: 0.15 }}
            className="bengali mt-8 rounded-3xl glass p-8 text-left text-lg leading-loose text-white/85 sm:text-xl"
          >
            {about}
          </motion.p>
        </div>
      </section>

      <section className="py-8 pb-24">
        <div className="mx-auto max-w-6xl px-4 sm:px-6">
          <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {highlights.map((h, i) => (
              <motion.article
                key={h.title}
                initial={{ opacity: 0, y: 32 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, margin: "-40px" }}
                transition={{ duration: 0.55, delay: (i % 3) * 0.1 }}
                whileHover={{ y: -6 }}
                className="glass group rounded-3xl p-7"
              >
                <h.icon
                  className={`h-9 w-9 ${h.color} transition-transform duration-300 group-hover:scale-110`}
                />
                <h3 className="mt-5 text-lg font-bold">{h.title}</h3>
                <p className="mt-2 text-sm leading-relaxed text-white/65">{h.text}</p>
              </motion.article>
            ))}
          </div>
        </div>
      </section>
    </>
  );
}
