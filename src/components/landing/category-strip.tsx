"use client";

import { motion } from "framer-motion";
import { ChevronRight } from "lucide-react";
import type { RaceCategory } from "@/types";

export function CategoryStrip({ categories }: { categories: RaceCategory[] }) {
  if (!categories.length) return null;
  return (
    <section className="py-16">
      <div className="mx-auto max-w-6xl px-4 sm:px-6">
        <h2 className="text-center text-2xl font-extrabold sm:text-3xl">
          Race Categories
        </h2>
        <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {categories
            .filter((c) => c.is_active)
            .map((cat, i) => (
              <motion.div
                key={cat.id}
                initial={{ opacity: 0, y: 26 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true }}
                transition={{ duration: 0.5, delay: (i % 3) * 0.08 }}
                className="glass relative overflow-hidden rounded-3xl p-6"
              >
                <div className="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-marathon/15 blur-2xl" />
                <p className="text-4xl font-black text-gradient-red">
                  {cat.distance_km}
                  <span className="text-lg"> km</span>
                </p>
                <h3 className="mt-3 text-lg font-bold">{cat.name}</h3>
                {cat.description ? (
                  <p className="mt-1 text-sm text-white/60">{cat.description}</p>
                ) : null}
                <div className="mt-4 flex flex-wrap gap-2 text-xs text-white/70">
                  <span className="rounded-full bg-white/10 px-3 py-1">
                    Fee ₹{cat.fee}
                  </span>
                  <span className="rounded-full bg-white/10 px-3 py-1">
                    Age {cat.min_age}
                    {cat.max_age ? `–${cat.max_age}` : "+"}
                  </span>
                </div>
              </motion.div>
            ))}
        </div>
        <p className="mt-8 text-center text-sm text-white/50">
          <a href="/registration" className="inline-flex items-center gap-1 hover:text-white">
            Register for your category <ChevronRight className="h-4 w-4" />
          </a>
        </p>
      </div>
    </section>
  );
}
