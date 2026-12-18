"use client";

import Image from "next/image";
import { useRef } from "react";
import { UploadCloud, FileText, X } from "lucide-react";

export function FileUpload({
  label,
  accept = "image/jpeg,image/png,application/pdf",
  maxSizeMb = 5,
  file,
  onChange,
  error,
  hint,
}: {
  label: string;
  accept?: string;
  maxSizeMb?: number;
  file: File | null;
  onChange: (file: File | null) => void;
  error?: string;
  hint?: string;
}) {
  const inputRef = useRef<HTMLInputElement>(null);
  const previewUrl = file && file.type.startsWith("image/") ? URL.createObjectURL(file) : null;

  return (
    <div>
      <span className="mb-1.5 block text-sm font-medium text-white/85">{label}</span>
      {file ? (
        <div className="flex items-center gap-3 rounded-xl border border-nature/40 bg-nature/10 p-3">
          {previewUrl ? (
            <Image
              src={previewUrl}
              alt={file.name}
              width={44}
              height={44}
              unoptimized
              className="h-11 w-11 rounded-lg object-cover"
              onLoad={() => previewUrl && URL.revokeObjectURL(previewUrl)}
            />
          ) : (
            <FileText className="h-8 w-8 text-nature" />
          )}
          <div className="min-w-0 flex-1">
            <p className="truncate text-sm font-medium">{file.name}</p>
            <p className="text-xs text-white/50">{(file.size / 1024).toFixed(0)} KB</p>
          </div>
          <button
            type="button"
            aria-label={`Remove ${label}`}
            onClick={() => {
              onChange(null);
              if (inputRef.current) inputRef.current.value = "";
            }}
            className="rounded-full p-1.5 text-white/60 hover:bg-white/10 hover:text-white"
          >
            <X className="h-4 w-4" />
          </button>
        </div>
      ) : (
        <button
          type="button"
          onClick={() => inputRef.current?.click()}
          className={`flex w-full flex-col items-center gap-2 rounded-xl border-2 border-dashed p-6 text-center transition-colors hover:bg-white/5 ${
            error ? "border-marathon/70" : "border-white/20"
          }`}
        >
          <UploadCloud className="h-7 w-7 text-white/60" />
          <span className="text-sm text-white/70">
            Click to upload {label.toLowerCase()}
          </span>
          <span className="text-xs text-white/40">
            {hint ?? "JPG, PNG or PDF"} · max {maxSizeMb} MB
          </span>
        </button>
      )}
      <input
        ref={inputRef}
        type="file"
        accept={accept}
        className="hidden"
        onChange={(e) => {
          const f = e.target.files?.[0];
          if (f && f.size > maxSizeMb * 1024 * 1024) {
            alert(`File exceeds ${maxSizeMb} MB limit`);
            e.target.value = "";
            return;
          }
          onChange(f ?? null);
        }}
      />
      {error ? <p className="mt-1.5 text-xs text-marathon-light">{error}</p> : null}
    </div>
  );
}
