import { NextRequest, NextResponse } from "next/server";
import { login, logout } from "@/lib/wordpress/auth";

export async function POST(req: NextRequest) {
  const { username, password } = (await req.json()) as {
    username?: string;
    password?: string;
  };
  if (!username || !password) {
    return NextResponse.json(
      { message: "Username and password are required" },
      { status: 400 },
    );
  }
  try {
    const user = await login(username, password);
    return NextResponse.json({ user: user.user });
  } catch (err) {
    const message =
      err instanceof Error ? err.message : "Authentication failed";
    return NextResponse.json({ message }, { status: 401 });
  }
}

export async function DELETE() {
  await logout();
  return NextResponse.json({ ok: true });
}
