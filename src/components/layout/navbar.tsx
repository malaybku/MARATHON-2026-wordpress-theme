"use client";

import { useEffect, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { AnimatePresence, motion } from "framer-motion";
import { Menu, X, LogIn } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

const links = [
  { href: "/", label: "Home" },
  { href: "/about", label: "About Marathon" },
  { href: "/route", label: "Marathon Route" },
  { href: "/registration", label: "Registration" },
  { href: "/gallery", label: "Gallery" },
  { href: "/contact", label: "Contact" },
];

export function Navbar({ logoUrl }: { logoUrl?: string }) {
  const [scrolled, setScrolled] = useState(false);
  const [open, setOpen] = useState(false);
  const pathname = usePathname();

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 24);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  return (
    <header
      className={cn(
        "fixed inset-x-0 top-0 z-50 transition-all duration-300",
        scrolled
          ? "bg-navy/85 backdrop-blur-xl border-b border-white/10 shadow-lg shadow-black/30"
          : "bg-transparent",
      )}
    >
      <nav className="mx-auto flex h-18 max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
        <Link href="/" className="flex items-center gap-3">
          {logoUrl ? (
            <Image
              src={logoUrl}
              alt="BANKURA MORNING WALKERS GROUP"
              width={48}
              height={48}
              className="h-12 w-auto rounded-lg bg-white/95 p-0.5 object-contain"
              priority
            />
          ) : null}
          <span className="hidden sm:block leading-tight">
            <span className="block text-sm font-extrabold tracking-wide">
              MARATHON-2026
            </span>
            <span className="block text-[10px] font-medium uppercase tracking-[0.18em] text-white/60">
              Bankura Morning Walkers Group
            </span>
          </span>
        </Link>

        <div className="hidden items-center gap-1 lg:flex">
          {links.map((link) => (
            <Link
              key={link.href}
              href={link.href}
              className={cn(
                "rounded-full px-4 py-2 text-sm font-medium transition-colors",
                pathname === link.href
                  ? "bg-white/10 text-white"
                  : "text-white/70 hover:text-white hover:bg-white/5",
              )}
            >
              {link.label}
            </Link>
          ))}
          <Link href="/admin/login" className="ml-2">
            <Button variant="ghost" size="sm" className="gap-1.5">
              <LogIn className="h-4 w-4" /> Admin Login
            </Button>
          </Link>
          <motion.div whileHover={{ scale: 1.05 }} whileTap={{ scale: 0.96 }}>
            <Link href="/registration">
              <Button className="animate-pulse shadow-glow-red">
                REGISTER NOW
              </Button>
            </Link>
          </motion.div>
        </div>

        <button
          aria-label="Toggle menu"
          className="rounded-full p-2 text-white lg:hidden"
          onClick={() => setOpen((v) => !v)}
        >
          {open ? <X className="h-6 w-6" /> : <Menu className="h-6 w-6" />}
        </button>
      </nav>

      <AnimatePresence>
        {open && (
          <motion.div
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: "auto", opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            className="overflow-hidden border-t border-white/10 bg-navy/95 backdrop-blur-xl lg:hidden"
          >
            <div className="flex flex-col gap-1 px-4 py-4">
              {links.map((link) => (
                <Link
                  key={link.href}
                  href={link.href}
                  onClick={() => setOpen(false)}
                  className="rounded-xl px-4 py-3 text-sm font-medium text-white/80 hover:bg-white/5"
                >
                  {link.label}
                </Link>
              ))}
              <Link href="/admin/login" onClick={() => setOpen(false)}>
                <Button variant="outline" className="w-full gap-1.5">
                  <LogIn className="h-4 w-4" /> Admin Login
                </Button>
              </Link>
              <Link href="/registration" onClick={() => setOpen(false)}>
                <Button className="mt-1 w-full">REGISTER NOW</Button>
              </Link>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </header>
  );
}
