import { HTMLAttributes } from "react";
import { cn } from "@/lib/utils";

export function Badge({
  className,
  tone = "neutral",
  ...props
}: HTMLAttributes<HTMLSpanElement> & {
  tone?: "neutral" | "success" | "warning" | "danger" | "info";
}) {
  const tones: Record<string, string> = {
    neutral: "bg-white/10 text-white/80 border-white/20",
    success: "bg-nature/15 text-nature border-nature/40",
    warning: "bg-amber-400/15 text-amber-300 border-amber-400/40",
    danger: "bg-marathon/15 text-marathon-light border-marathon/40",
    info: "bg-royal/25 text-royal-light border-royal/50",
  };
  return (
    <span
      className={cn(
        "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold",
        tones[tone],
        className,
      )}
      {...props}
    />
  );
}
