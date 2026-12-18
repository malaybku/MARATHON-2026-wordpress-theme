import { InputHTMLAttributes, forwardRef } from "react";
import { cn } from "@/lib/utils";

const Input = forwardRef<HTMLInputElement, InputHTMLAttributes<HTMLInputElement>>(
  ({ className, type, ...props }, ref) => (
    <input
      type={type}
      ref={ref}
      className={cn(
        "flex h-11 w-full rounded-xl border border-white/15 bg-white/5 px-4 text-sm text-white placeholder:text-white/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-marathon/60 disabled:opacity-50 file:mr-3 file:rounded-full file:border-0 file:bg-marathon/20 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white",
        className,
      )}
      {...props}
    />
  ),
);
Input.displayName = "Input";

export { Input };
