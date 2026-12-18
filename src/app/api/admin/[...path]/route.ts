import { NextRequest, NextResponse } from "next/server";
import { getSessionToken } from "@/lib/wordpress/auth";
import { wpApiUrl } from "@/lib/wordpress/api";

async function proxy(req: NextRequest, method: string) {
  const token = await getSessionToken();
  if (!token) {
    return NextResponse.json({ message: "Not authenticated" }, { status: 401 });
  }
  const path = req.nextUrl.pathname.replace(/^\/api\/admin/, "");
  const url = `${wpApiUrl()}${path}${req.nextUrl.search}`;
  const headers: HeadersInit = {
    Authorization: `Bearer ${token}`,
    Accept: "application/json",
  };
  let body: BodyInit | undefined;
  if (method !== "GET" && method !== "DELETE") {
    const contentType = req.headers.get("content-type") ?? "";
    if (contentType.includes("application/json")) {
      headers["Content-Type"] = "application/json";
      body = await req.text();
    } else {
      body = await req.formData();
    }
  }
  const res = await fetch(url, { method, headers, body, cache: "no-store" });
  const contentType = res.headers.get("content-type") ?? "";
  if (!contentType.includes("application/json")) {
    const blob = await res.blob();
    return new NextResponse(blob, {
      status: res.status,
      headers: {
        "Content-Type": contentType,
        "Content-Disposition": res.headers.get("content-disposition") ?? "",
      },
    });
  }
  const data = await res.json().catch(() => ({}));
  return NextResponse.json(data, { status: res.status });
}

export async function GET(req: NextRequest) {
  return proxy(req, "GET");
}
export async function POST(req: NextRequest) {
  return proxy(req, "POST");
}
export async function PATCH(req: NextRequest) {
  return proxy(req, "PATCH");
}
export async function PUT(req: NextRequest) {
  return proxy(req, "PUT");
}
export async function DELETE(req: NextRequest) {
  return proxy(req, "DELETE");
}
