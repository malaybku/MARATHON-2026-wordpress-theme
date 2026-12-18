"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { motion } from "framer-motion";
import { Loader2, Lock, ShieldCheck } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

export function LoginForm() {
  const router = useRouter();
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);
    try {
      const res = await fetch("/api/auth/session", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ username, password }),
      });
      const body = await res.json();
      if (!res.ok) throw new Error(body.message ?? "Login failed");
      router.push("/admin/dashboard");
      router.refresh();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Login failed");
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden px-4">
      <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_30%_20%,rgba(24,46,171,0.4),transparent_55%),radial-gradient(ellipse_at_75%_80%,rgba(227,30,36,0.3),transparent_55%)]" />
      <motion.form
        initial={{ opacity: 0, y: 24 }}
        animate={{ opacity: 1, y: 0 }}
        onSubmit={submit}
        className="glass relative w-full max-w-md rounded-3xl p-8"
      >
        <ShieldCheck className="mx-auto h-12 w-12 text-nature" />
        <h1 className="mt-4 text-center text-2xl font-extrabold">
          BMW Marathon Admin
        </h1>
        <p className="mt-1 text-center text-sm text-white/50">
          MARATHON-2026 · Bankura Morning Walkers Group
        </p>
        <div className="mt-8 space-y-4">
          <div>
            <Label htmlFor="username">Username</Label>
            <Input
              id="username"
              value={username}
              onChange={(e) => setUsername(e.target.value)}
              autoComplete="username"
              className="mt-1.5"
              required
            />
          </div>
          <div>
            <Label htmlFor="password">Password</Label>
            <Input
              id="password"
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              autoComplete="current-password"
              className="mt-1.5"
              required
            />
          </div>
          {error ? (
            <p className="rounded-xl bg-marathon/15 px-4 py-3 text-sm text-marathon-light">
              {error}
            </p>
          ) : null}
          <Button type="submit" disabled={loading} className="w-full gap-2">
            {loading ? (
              <>
                <Loader2 className="h-4 w-4 animate-spin" /> Signing in…
              </>
            ) : (
              <>
                <Lock className="h-4 w-4" /> SIGN IN
              </>
            )}
          </Button>
        </div>
        <p className="mt-6 text-center text-xs text-white/35">
          Authentication is handled securely by WordPress. Sessions use
          httpOnly cookies and expire automatically.
        </p>
      </motion.form>
    </div>
  );
}
