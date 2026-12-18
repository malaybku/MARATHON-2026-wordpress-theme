import { cookies } from "next/headers";
import { wpApiUrl, wpFetch, WpApiError } from "./api";
import type { SessionUser } from "@/types";

const SESSION_COOKIE = "bmw_admin_session";

interface LoginResponse {
  token: string;
  user: SessionUser;
  expires_in: number;
}

export async function login(
  username: string,
  password: string,
): Promise<LoginResponse> {
  const res = await wpFetch<LoginResponse>("/auth/login", {
    method: "POST",
    body: JSON.stringify({ username, password }),
    cache: "no-store",
  });
  const store = await cookies();
  store.set(SESSION_COOKIE, res.token, {
    httpOnly: true,
    secure: process.env.NODE_ENV === "production",
    sameSite: "lax",
    path: "/",
    maxAge: res.expires_in ?? 3600,
  });
  return res;
}

export async function logout(): Promise<void> {
  const store = await cookies();
  store.delete(SESSION_COOKIE);
}

export async function getSessionToken(): Promise<string | null> {
  const store = await cookies();
  return store.get(SESSION_COOKIE)?.value ?? null;
}

export async function getSessionUser(): Promise<SessionUser | null> {
  const token = await getSessionToken();
  if (!token) return null;
  try {
    return await wpFetch<SessionUser>("/auth/me", {
      headers: { Authorization: `Bearer ${token}` },
      cache: "no-store",
    });
  } catch {
    return null;
  }
}

export async function adminFetch<T>(
  path: string,
  init?: RequestInit,
): Promise<T> {
  const token = await getSessionToken();
  if (!token) {
    throw new WpApiError("Not authenticated", 401, "rest_not_logged_in");
  }
  return wpFetch<T>(path, {
    ...init,
    headers: { Authorization: `Bearer ${token}`, ...init?.headers },
    cache: "no-store",
  });
}

export async function adminFormFetch<T>(
  path: string,
  form: FormData,
): Promise<T> {
  const token = await getSessionToken();
  if (!token) {
    throw new WpApiError("Not authenticated", 401, "rest_not_logged_in");
  }
  const res = await fetch(`${wpApiUrl()}${path}`, {
    method: "POST",
    body: form,
    headers: { Authorization: `Bearer ${token}` },
    cache: "no-store",
  });
  if (!res.ok) {
    const body = (await res.json().catch(() => null)) as
      | { message?: string }
      | null;
    throw new WpApiError(body?.message ?? "Upload failed", res.status);
  }
  return (await res.json()) as T;
}
