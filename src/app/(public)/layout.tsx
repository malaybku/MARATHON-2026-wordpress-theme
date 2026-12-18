import { Navbar } from "@/components/layout/navbar";
import { Footer } from "@/components/layout/footer";
import { getSettings } from "@/lib/wordpress/endpoints";

export default async function PublicLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const settings = await getSettings();
  return (
    <>
      <Navbar logoUrl={settings?.branding.logo_url} />
      <main className="flex-1">{children}</main>
      <Footer settings={settings} />
    </>
  );
}
