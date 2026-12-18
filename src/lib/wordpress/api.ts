export function wpUrl(): string {
  return (process.env.NEXT_PUBLIC_WORDPRESS_URL ?? "").replace(/\/+$/, "");
}

export function wpApiUrl(): string {
  return (
    process.env.NEXT_PUBLIC_WORDPRESS_API_URL ??
    `${wpUrl()}/wp-json/bmw-marathon/v1`
  ).replace(/\/+$/, "");
}

export class WpApiError extends Error {
  status: number;
  code: string;
  constructor(message: string, status: number, code = "error") {
    super(message);
    this.status = status;
    this.code = code;
  }
}

async function handle<T>(res: Response): Promise<T> {
  if (!res.ok) {
    let message = `Request failed (${res.status})`;
    let code = "error";
    try {
      const body = (await res.json()) as { message?: string; code?: string };
      if (body?.message) message = body.message;
      if (body?.code) code = body.code;
    } catch {
      /* non-json error */
    }
    throw new WpApiError(message, res.status, code);
  }
  return (await res.json()) as T;
}

export async function wpFetch<T>(
  path: string,
  init?: RequestInit & { next?: { revalidate?: number | false; tags?: string[] } },
): Promise<T> {
  const res = await fetch(`${wpApiUrl()}${path}`, {
    ...init,
    headers: {
      Accept: "application/json",
      ...(init?.body && !(init.body instanceof FormData)
        ? { "Content-Type": "application/json" }
        : {}),
      ...init?.headers,
    },
  });
  return handle<T>(res);
}
