import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { getSessionUser, adminFetch } from "@/lib/wordpress/auth";
import { DashboardClient } from "./dashboard-client";
import type { AdminStats } from "@/types";

export const dynamic = "force-dynamic";

export const metadata: Metadata = { title: "Admin Dashboard", robots: { index: false } };

export default async function DashboardPage() {
  const user = await getSessionUser();
  if (!user) redirect("/admin/login");
  if (!user.capabilities.includes("bmw_manage_reports")) {
    return (
      <div className="glass rounded-3xl p-10 text-center">
        <p className="text-lg font-bold">Access denied</p>
        <p className="mt-2 text-sm text-white/60">
          Your role does not have permission to view the dashboard.
        </p>
      </div>
    );
  }
  let stats = null;
  try {
    stats = await adminFetch<AdminStats>("/admin/dashboard");
  } catch {
    stats = null;
  }
  return <DashboardClient stats={stats} userName={user.name} />;
}
