"use client";

import {
  ResponsiveContainer,
  AreaChart,
  Area,
  BarChart,
  Bar,
  PieChart,
  Pie,
  Cell,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
  Legend,
} from "recharts";
import { Users, ClipboardList, BadgeCheck, IndianRupee, Clock, XCircle, Wallet, Hourglass } from "lucide-react";
import type { AdminStats } from "@/types";

const COLORS = ["#E31E24", "#62C52B", "#182EAB", "#F59E0B", "#8B5CF6", "#EC4899"];

function StatCard({
  icon: Icon,
  label,
  value,
  tone,
}: {
  icon: React.ElementType;
  label: string;
  value: string | number;
  tone: string;
}) {
  return (
    <div className="glass flex items-center gap-4 rounded-2xl p-5">
      <div className={`rounded-xl p-3 ${tone}`}>
        <Icon className="h-6 w-6" />
      </div>
      <div>
        <p className="text-2xl font-black tabular-nums">{value}</p>
        <p className="text-xs uppercase tracking-wider text-white/50">{label}</p>
      </div>
    </div>
  );
}

export function DashboardClient({
  stats,
  userName,
}: {
  stats: AdminStats | null;
  userName: string;
}) {
  if (!stats) {
    return (
      <div className="glass rounded-3xl p-10 text-center">
        <p className="text-lg font-bold">Could not load statistics</p>
        <p className="mt-2 text-sm text-white/60">
          The WordPress backend did not respond. Check the connection in Settings.
        </p>
      </div>
    );
  }

  return (
    <div>
      <h1 className="text-2xl font-black">Welcome back, {userName}</h1>
      <p className="text-sm text-white/55">MARATHON-2026 event overview</p>

      <div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard icon={Users} label="Total Participants" value={stats.total_participants} tone="bg-marathon/20 text-marathon-light" />
        <StatCard icon={ClipboardList} label="Total Registrations" value={stats.total_registrations} tone="bg-royal/25 text-royal-light" />
        <StatCard icon={Clock} label="Today" value={stats.today_registrations} tone="bg-nature/20 text-nature" />
        <StatCard icon={BadgeCheck} label="Approved" value={stats.approved} tone="bg-nature/20 text-nature" />
        <StatCard icon={Hourglass} label="Pending" value={stats.pending} tone="bg-amber-400/20 text-amber-300" />
        <StatCard icon={XCircle} label="Rejected" value={stats.rejected} tone="bg-marathon/20 text-marathon-light" />
        <StatCard icon={Wallet} label="Payment Pending" value={stats.payment_pending} tone="bg-amber-400/20 text-amber-300" />
        <StatCard icon={IndianRupee} label="Total Revenue" value={`₹${Number(stats.total_revenue).toLocaleString("en-IN")}`} tone="bg-nature/20 text-nature" />
      </div>

      <div className="mt-6 grid gap-6 xl:grid-cols-2">
        <div className="glass rounded-2xl p-6">
          <h2 className="mb-4 text-sm font-bold uppercase tracking-wider text-white/60">
            Daily Registrations
          </h2>
          <ResponsiveContainer width="100%" height={260}>
            <AreaChart data={stats.daily}>
              <defs>
                <linearGradient id="dailyGrad" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stopColor="#E31E24" stopOpacity={0.7} />
                  <stop offset="100%" stopColor="#E31E24" stopOpacity={0.05} />
                </linearGradient>
              </defs>
              <CartesianGrid strokeDasharray="3 3" stroke="rgba(255,255,255,0.08)" />
              <XAxis dataKey="date" stroke="rgba(255,255,255,0.45)" fontSize={11} />
              <YAxis stroke="rgba(255,255,255,0.45)" fontSize={11} allowDecimals={false} />
              <Tooltip
                contentStyle={{ background: "#101828", border: "1px solid rgba(255,255,255,0.15)", borderRadius: 12 }}
              />
              <Area type="monotone" dataKey="count" stroke="#E31E24" fill="url(#dailyGrad)" strokeWidth={2} />
            </AreaChart>
          </ResponsiveContainer>
        </div>

        <div className="glass rounded-2xl p-6">
          <h2 className="mb-4 text-sm font-bold uppercase tracking-wider text-white/60">
            Race Category Distribution
          </h2>
          <ResponsiveContainer width="100%" height={260}>
            <PieChart>
              <Pie
                data={stats.categories}
                dataKey="count"
                nameKey="name"
                innerRadius={55}
                outerRadius={95}
                paddingAngle={3}
              >
                {stats.categories.map((_, i) => (
                  <Cell key={i} fill={COLORS[i % COLORS.length]} />
                ))}
              </Pie>
              <Legend wrapperStyle={{ fontSize: 12 }} />
              <Tooltip
                contentStyle={{ background: "#101828", border: "1px solid rgba(255,255,255,0.15)", borderRadius: 12 }}
              />
            </PieChart>
          </ResponsiveContainer>
        </div>

        <div className="glass rounded-2xl p-6 xl:col-span-2">
          <h2 className="mb-4 text-sm font-bold uppercase tracking-wider text-white/60">
            Payment Statistics
          </h2>
          <ResponsiveContainer width="100%" height={220}>
            <BarChart data={stats.payments}>
              <CartesianGrid strokeDasharray="3 3" stroke="rgba(255,255,255,0.08)" />
              <XAxis dataKey="status" stroke="rgba(255,255,255,0.45)" fontSize={12} />
              <YAxis stroke="rgba(255,255,255,0.45)" fontSize={11} allowDecimals={false} />
              <Tooltip
                contentStyle={{ background: "#101828", border: "1px solid rgba(255,255,255,0.15)", borderRadius: 12 }}
              />
              <Bar dataKey="count" fill="#62C52B" radius={[8, 8, 0, 0]} name="Count" />
              <Bar dataKey="amount" fill="#182EAB" radius={[8, 8, 0, 0]} name="Amount ₹" />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </div>
    </div>
  );
}
