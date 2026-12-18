"use client";

import Image from "next/image";
import Link from "next/link";
import { motion, useScroll, useTransform } from "framer-motion";
import { useRef } from "react";
import { Button } from "@/components/ui/button";
import { MapPin, Timer, Flag, Trophy, ChevronDown } from "lucide-react";
import type { EventInfo, RaceCategory } from "@/types";

function Runner({ delay, bottom, scale }: { delay: number; bottom: string; scale: number }) {
  return (
    <motion.div
      className="pointer-events-none absolute"
      style={{ bottom }}
      initial={{ x: "-12vw" }}
      animate={{ x: "112vw" }}
      transition={{ duration: 14, delay, repeat: Infinity, ease: "linear" }}
    >
      <div className="animate-run" style={{ transform: `scale(${scale})` }}>
        <svg width="46" height="52" viewBox="0 0 46 52" fill="none" aria-hidden>
          <circle cx="30" cy="8" r="6" fill="#E31E24" />
          <path
            d="M28 16 L18 28 L26 34 L20 46 M28 16 L38 22 L44 18 M28 20 L16 22 L8 18 M24 30 L36 38 L40 48"
            stroke="#62C52B"
            strokeWidth="4"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      </div>
    </motion.div>
  );
}

function Particles() {
  const dots = Array.from({ length: 26 }, (_, i) => ({
    id: i,
    left: `${(i * 37) % 100}%`,
    top: `${(i * 53) % 100}%`,
    size: 2 + (i % 4),
    delay: (i % 9) * 0.6,
    duration: 5 + (i % 7),
  }));
  return (
    <div className="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden>
      {dots.map((d) => (
        <motion.span
          key={d.id}
          className="absolute rounded-full bg-white/40"
          style={{ left: d.left, top: d.top, width: d.size, height: d.size }}
          animate={{ y: [0, -60, 0], opacity: [0.15, 0.7, 0.15] }}
          transition={{ duration: d.duration, delay: d.delay, repeat: Infinity }}
        />
      ))}
    </div>
  );
}

export function Hero({
  event,
  categories,
}: {
  event: EventInfo | null;
  categories: RaceCategory[];
}) {
  const ref = useRef<HTMLDivElement>(null);
  const { scrollYProgress } = useScroll({
    target: ref,
    offset: ["start start", "end start"],
  });
  const bgY = useTransform(scrollYProgress, [0, 1], ["0%", "28%"]);
  const contentY = useTransform(scrollYProgress, [0, 1], ["0%", "55%"]);
  const fade = useTransform(scrollYProgress, [0, 0.7], [1, 0]);

  const dateStr = event?.event_date
    ? new Date(event.event_date.replace(" ", "T")).toLocaleDateString("en-IN", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
      })
    : "Coming soon";

  return (
    <section
      ref={ref}
      className="relative flex min-h-[100svh] items-center justify-center overflow-hidden"
    >
      <motion.div className="absolute inset-0" style={{ y: bgY }}>
        <div className="absolute inset-0 bg-gradient-to-b from-navy via-navy-soft to-navy" />
        <div className="absolute inset-0 opacity-40">
          <Image
            src="/images/hero-runners.jpg"
            alt=""
            fill
            priority
            className="object-cover object-center"
          />
        </div>
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_120%,rgba(227,30,36,0.35),transparent_55%)]" />
        <div className="absolute left-1/2 top-[62%] h-64 w-[80vw] -translate-x-1/2 rounded-full bg-[radial-gradient(ellipse,rgba(255,170,60,0.4),transparent_65%)] blur-2xl" />
      </motion.div>

      <Particles />
      <Runner delay={0} bottom="12%" scale={1} />
      <Runner delay={5} bottom="20%" scale={0.7} />
      <Runner delay={9} bottom="8%" scale={1.25} />

      <motion.div
        className="relative z-10 mx-auto max-w-5xl px-4 pt-28 pb-20 text-center sm:px-6"
        style={{ y: contentY, opacity: fade }}
      >
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.7 }}
          className="mx-auto mb-6 inline-flex items-center gap-2 rounded-full glass px-5 py-2 text-xs font-semibold uppercase tracking-[0.22em] text-white/80"
        >
          <Trophy className="h-3.5 w-3.5 text-nature" />
          BANKURA MORNING WALKERS GROUP presents
        </motion.div>

        <motion.h1
          initial={{ opacity: 0, scale: 0.94 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 0.9, delay: 0.15 }}
          className="text-6xl font-black tracking-tight sm:text-8xl lg:text-9xl"
        >
          MARATHON
          <span className="text-gradient-red">-2026</span>
        </motion.h1>

        <motion.p
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.7, delay: 0.4 }}
          className="bengali mt-6 text-xl text-white/85 sm:text-2xl"
        >
          &ldquo;Run for Fitness. Run for Unity. Run for Bankura.&rdquo;
        </motion.p>

        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.7, delay: 0.55 }}
          className="mt-10 flex flex-wrap items-center justify-center gap-3 text-sm text-white/75"
        >
          <span className="glass flex items-center gap-2 rounded-full px-4 py-2">
            <Timer className="h-4 w-4 text-nature" /> {dateStr}
          </span>
          {event?.reporting_time ? (
            <span className="glass flex items-center gap-2 rounded-full px-4 py-2">
              <Flag className="h-4 w-4 text-nature" /> Reporting {event.reporting_time}
            </span>
          ) : null}
          {event?.start_location ? (
            <span className="glass flex items-center gap-2 rounded-full px-4 py-2">
              <MapPin className="h-4 w-4 text-nature" /> {event.start_location}
            </span>
          ) : null}
          {categories.length > 0 ? (
            <span className="glass flex items-center gap-2 rounded-full px-4 py-2">
              <Trophy className="h-4 w-4 text-nature" />
              {categories.length} race categories
            </span>
          ) : null}
        </motion.div>

        <motion.div
          initial={{ opacity: 0, y: 24 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.7, delay: 0.7 }}
          className="mt-12 flex flex-col items-center justify-center gap-4 sm:flex-row"
        >
          <Link href="/registration">
            <Button size="lg" className="w-56 shadow-glow-red text-base">
              REGISTER NOW
            </Button>
          </Link>
          <Link href="/route">
            <Button size="lg" variant="outline" className="w-56 text-base">
              EXPLORE ROUTE
            </Button>
          </Link>
        </motion.div>
      </motion.div>

      <motion.a
        href="#countdown"
        aria-label="Scroll to countdown"
        className="absolute bottom-6 left-1/2 z-10 -translate-x-1/2 text-white/50"
        animate={{ y: [0, 10, 0] }}
        transition={{ duration: 1.8, repeat: Infinity }}
      >
        <ChevronDown className="h-7 w-7" />
      </motion.a>
    </section>
  );
}
