import type { Metadata } from "next";
import { Geist, Noto_Sans_Bengali } from "next/font/google";
import { getSettings } from "@/lib/wordpress/endpoints";
import "./globals.css";

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin"],
});

const notoBengali = Noto_Sans_Bengali({
  variable: "--font-noto-bengali",
  subsets: ["bengali"],
  weight: ["400", "600", "700"],
});

export async function generateMetadata(): Promise<Metadata> {
  const settings = await getSettings();
  const name = settings?.event.event_name ?? "MARATHON-2026";
  return {
    title: {
      default: `${name} | BANKURA MORNING WALKERS GROUP`,
      template: `%s | ${name}`,
    },
    description:
      "Run for Fitness. Run for Unity. Run for Bankura. Official website of MARATHON-2026 organised by BANKURA MORNING WALKERS GROUP.",
    openGraph: {
      title: `${name} | BANKURA MORNING WALKERS GROUP`,
      description:
        "Run for Fitness. Run for Unity. Run for Bankura. Register now for MARATHON-2026.",
      type: "website",
      images: settings?.branding.logo_url ? [settings.branding.logo_url] : [],
    },
    robots: { index: true, follow: true },
  };
}

export default function RootLayout({
  children,
}: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="en" className={`${geistSans.variable} ${notoBengali.variable}`}>
      <body className="flex min-h-screen flex-col antialiased">{children}</body>
    </html>
  );
}
