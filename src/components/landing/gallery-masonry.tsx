"use client";

import { useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { motion, AnimatePresence } from "framer-motion";
import { X, ZoomIn } from "lucide-react";
import { Button } from "@/components/ui/button";
import type { GalleryItem } from "@/types";

export function GalleryMasonry({
  items,
  compact = false,
}: {
  items: GalleryItem[];
  compact?: boolean;
}) {
  const [active, setActive] = useState<GalleryItem | null>(null);
  const shown = compact ? items.slice(0, 8) : items;
  const categories = Array.from(
    new Set(items.map((i) => i.category).filter(Boolean)),
  );

  return (
    <div>
      {categories.length > 0 && !compact ? (
        <p className="mb-6 text-center text-xs uppercase tracking-[0.25em] text-white/50">
          Categories: {categories.join(" · ")}
        </p>
      ) : null}
      <div className="columns-2 gap-4 sm:columns-3 lg:columns-4 [&>*]:mb-4">
        {shown.map((item, i) => (
          <motion.button
            key={item.id}
            type="button"
            initial={{ opacity: 0, scale: 0.94 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true, margin: "-30px" }}
            transition={{ duration: 0.45, delay: (i % 8) * 0.05 }}
            onClick={() => setActive(item)}
            className="group relative block w-full overflow-hidden rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-marathon"
          >
            <Image
              src={item.thumbnail || item.url}
              alt={item.title}
              width={item.width || 600}
              height={item.height || 400}
              className="w-full object-cover transition-transform duration-500 group-hover:scale-105"
              unoptimized={item.url.startsWith("http")}
            />
            <span className="absolute inset-0 flex items-end justify-between bg-gradient-to-t from-navy/90 via-transparent p-3 opacity-0 transition-opacity group-hover:opacity-100">
              <span className="text-left text-sm font-semibold">{item.title}</span>
              <ZoomIn className="h-5 w-5 text-white/80" />
            </span>
          </motion.button>
        ))}
      </div>

      {compact && items.length > shown.length ? (
        <div className="mt-10 text-center">
          <Link href="/gallery">
            <Button variant="outline">View Full Gallery</Button>
          </Link>
        </div>
      ) : null}

      <AnimatePresence>
        {active && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            className="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 p-4 backdrop-blur-sm"
            onClick={() => setActive(null)}
          >
            <button
              aria-label="Close"
              className="absolute right-5 top-5 rounded-full bg-white/10 p-2 hover:bg-white/20"
              onClick={() => setActive(null)}
            >
              <X className="h-6 w-6" />
            </button>
            <motion.figure
              initial={{ scale: 0.9, opacity: 0 }}
              animate={{ scale: 1, opacity: 1 }}
              exit={{ scale: 0.92, opacity: 0 }}
              className="max-h-[85vh] max-w-5xl"
              onClick={(e) => e.stopPropagation()}
            >
              <Image
                src={active.url}
                alt={active.title}
                width={active.width || 1200}
                height={active.height || 800}
                className="max-h-[78vh] w-auto rounded-2xl object-contain"
                unoptimized={active.url.startsWith("http")}
              />
              <figcaption className="mt-3 text-center text-sm text-white/70">
                {active.title}
                {active.category ? ` · ${active.category}` : ""}
              </figcaption>
            </motion.figure>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
