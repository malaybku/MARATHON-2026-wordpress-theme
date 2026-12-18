"use client";

import { useEffect, useState } from "react";
import { motion } from "framer-motion";

function pad(n: number) {
  return String(Math.max(0, n)).padStart(2, "0");
}

export function Countdown({ eventDate }: { eventDate: string | null }) {
  const target = eventDate
    ? new Date(eventDate.replace(" ", "T")).getTime()
    : null;

  const [now, setNow] = useState(() => Date.now());

  useEffect(() => {
    if (!target) return;
    const id = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(id);
  }, [target]);

  if (!target) return null;

  const diff = target - now;
  const reached = diff <= 0;
  const units = [
    { label: "Days", value: Math.floor(diff / 86400000) },
    { label: "Hours", value: Math.floor(diff / 3600000) % 24 },
    { label: "Minutes", value: Math.floor(diff / 60000) % 60 },
    { label: "Seconds", value: Math.floor(diff / 1000) % 60 },
  ];

  return (
    <section id="countdown" className="relative py-20">
      <div className="mx-auto max-w-5xl px-4 text-center sm:px-6">
        <p className="text-xs font-bold uppercase tracking-[0.3em] text-nature">
          {reached ? "The race is on!" : "Race begins in"}
        </p>
        <div className="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4 sm:gap-6">
          {units.map((u, i) => (
            <motion.div
              key={u.label}
              initial={{ opacity: 0, y: 28 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true, margin: "-60px" }}
              transition={{ duration: 0.5, delay: i * 0.08 }}
              className="glass rounded-3xl px-4 py-8"
            >
              <div className="text-5xl font-black tabular-nums tracking-tight sm:text-6xl">
                {pad(u.value)}
              </div>
              <div className="mt-2 text-xs font-semibold uppercase tracking-[0.25em] text-white/55">
                {u.label}
              </div>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  );
}
