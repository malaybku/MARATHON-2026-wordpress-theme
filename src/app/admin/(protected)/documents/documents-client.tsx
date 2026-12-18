"use client";

import { useEffect, useState } from "react";
import { Loader2, FileText } from "lucide-react";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import type { ParticipantDocument } from "@/types";

interface DocRow extends ParticipantDocument {
  registration_id: string;
  participant_name: string;
}

export function DocumentsClient() {
  const [rows, setRows] = useState<DocRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [type, setType] = useState("");
  const [search, setSearch] = useState("");

  useEffect(() => {
    const t = setTimeout(() => setLoading(true), 0);
    const params = new URLSearchParams();
    if (type) params.set("document_type", type);
    if (search) params.set("search", search);
    fetch(`/api/admin/documents?${params}`)
      .then((r) => (r.ok ? r.json() : { items: [] }))
      .then((b) => setRows(b.items ?? []))
      .finally(() => setLoading(false));
    return () => clearTimeout(t);
  }, [type, search]);

  return (
    <div>
      <div className="mb-4 flex flex-wrap gap-3">
        <Input
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Search participant or file name…"
          className="max-w-xs"
        />
        <Select value={type} onChange={(e) => setType(e.target.value)} className="w-48">
          <option value="">All document types</option>
          <option value="photo">Photograph</option>
          <option value="scanned_form">Scanned Form</option>
          <option value="age_proof">Age Proof</option>
          <option value="guardian_id">Guardian ID</option>
        </Select>
      </div>
      <div className="glass overflow-hidden rounded-2xl">
        {loading ? (
          <div className="p-12 text-center">
            <Loader2 className="mx-auto h-6 w-6 animate-spin text-white/40" />
          </div>
        ) : rows.length === 0 ? (
          <p className="p-12 text-center text-sm text-white/50">No documents found.</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[720px] text-sm">
              <thead>
                <tr className="border-b border-white/10 text-left text-xs uppercase tracking-wider text-white/45">
                  <th className="px-4 py-3">Participant</th>
                  <th className="px-4 py-3">Registration ID</th>
                  <th className="px-4 py-3">Type</th>
                  <th className="px-4 py-3">File</th>
                  <th className="px-4 py-3">Size</th>
                  <th className="px-4 py-3 text-right">View</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((d) => (
                  <tr key={d.id} className="border-b border-white/5 hover:bg-white/5">
                    <td className="px-4 py-3 font-medium">{d.participant_name}</td>
                    <td className="px-4 py-3 font-mono text-xs">{d.registration_id}</td>
                    <td className="px-4 py-3 text-xs">{d.document_type}</td>
                    <td className="px-4 py-3 max-w-48 truncate text-xs">{d.original_filename}</td>
                    <td className="px-4 py-3 text-xs">{(d.file_size / 1024).toFixed(0)} KB</td>
                    <td className="px-4 py-3 text-right">
                      <a
                        href={`/api/admin/documents/${d.id}`}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-nature hover:bg-nature/15"
                      >
                        <FileText className="h-3.5 w-3.5" /> Open
                      </a>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
