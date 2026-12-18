"use client";

import dynamic from "next/dynamic";
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { motion } from "framer-motion";
import { Play, Pause, RotateCcw, TriangleAlert } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import type { RouteLocation } from "@/types";
import type { LatLng } from "./marathon-map";

const MarathonMap = dynamic(() => import("./marathon-map").then((m) => m.MarathonMap), {
  ssr: false,
  loading: () => (
    <div className="flex h-[540px] items-center justify-center rounded-3xl border border-white/15 bg-navy-soft/60 sm:h-[620px]">
      <p className="animate-pulse text-sm text-white/60">Loading route map…</p>
    </div>
  ),
});

interface OsrmResponse {
  code: string;
  routes?: { geometry: { coordinates: [number, number][] }; distance: number }[];
}

function haversineKm(a: LatLng, b: LatLng) {
  const R = 6371;
  const dLat = ((b.lat - a.lat) * Math.PI) / 180;
  const dLng = ((b.lng - a.lng) * Math.PI) / 180;
  const h =
    Math.sin(dLat / 2) ** 2 +
    Math.cos((a.lat * Math.PI) / 180) *
      Math.cos((b.lat * Math.PI) / 180) *
      Math.sin(dLng / 2) ** 2;
  return 2 * R * Math.asin(Math.sqrt(h));
}

export function RouteView({
  locations,
  provisional,
  adminDistanceKm,
}: {
  locations: RouteLocation[];
  provisional: boolean;
  adminDistanceKm: number;
}) {
  const ordered = useMemo(
    () => [...locations].sort((a, b) => a.sequence_order - b.sequence_order),
    [locations],
  );
  const waypoints = useMemo<LatLng[]>(
    () => ordered.map((l) => ({ lat: l.latitude, lng: l.longitude })),
    [ordered],
  );

  const [roadPath, setRoadPath] = useState<LatLng[] | null>(null);
  const [roadError, setRoadError] = useState(false);
  const [playing, setPlaying] = useState(true);
  const [speed, setSpeed] = useState(1);
  const [progress, setProgress] = useState(0);
  const progressRef = useRef(0);

  useEffect(() => {
    progressRef.current = progress;
  }, [progress]);

  useEffect(() => {
    if (waypoints.length < 2) return;
    const coords = waypoints.map((p) => `${p.lng},${p.lat}`).join(";");
    const controller = new AbortController();
    fetch(
      `https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson`,
      { signal: controller.signal },
    )
      .then((r) => r.json())
      .then((data: OsrmResponse) => {
        if (data.code === "Ok" && data.routes?.[0]?.geometry) {
          const pts = data.routes[0].geometry.coordinates.map(([lng, lat]) => ({
            lat,
            lng,
          }));
          setRoadPath(pts);
        } else {
          setRoadError(true);
        }
      })
      .catch(() => setRoadError(true));
    return () => controller.abort();
  }, [waypoints]);

  const path = roadPath ?? waypoints;
  const isProvisional = provisional || roadError || !roadPath;

  const straightKm = useMemo(() => {
    let km = 0;
    for (let i = 1; i < waypoints.length; i++)
      km += haversineKm(waypoints[i - 1], waypoints[i]);
    return km;
  }, [waypoints]);

  const roadKm = useMemo(() => {
    let km = 0;
    for (let i = 1; i < path.length; i++)
      km += haversineKm(path[i - 1], path[i]);
    return km;
  }, [path]);

  const distanceKm = roadPath ? roadKm : adminDistanceKm || straightKm * 1.25;

  const onProgress = useCallback((p: number) => {
    setProgress(p);
  }, []);

  const currentIdx = Math.min(
    ordered.length - 1,
    Math.floor(progress * (ordered.length - 1) + 0.0001),
  );

  return (
    <div className="grid gap-8 lg:grid-cols-[1fr_360px]">
      <div>
        <MarathonMap
          locations={ordered}
          path={path}
          playing={playing}
          speed={speed}
          onProgress={onProgress}
        />
        <div className="mt-4 flex flex-wrap items-center gap-3">
          <Button
            size="sm"
            variant={playing ? "secondary" : "default"}
            onClick={() => setPlaying((v) => !v)}
          >
            {playing ? (
              <>
                <Pause className="h-4 w-4" /> Pause
              </>
            ) : (
              <>
                <Play className="h-4 w-4" /> Play
              </>
            )}
          </Button>
          <Button
            size="sm"
            variant="outline"
            onClick={() => {
              progressRef.current = 0;
              setPlaying(false);
              setTimeout(() => setPlaying(true), 50);
            }}
          >
            <RotateCcw className="h-4 w-4" /> Restart
          </Button>
          <label className="flex items-center gap-2 text-xs text-white/60">
            Speed
            <input
              type="range"
              min={0.5}
              max={4}
              step={0.5}
              value={speed}
              onChange={(e) => setSpeed(Number(e.target.value))}
              className="accent-marathon"
            />
            {speed}x
          </label>
          {isProvisional ? (
            <Badge tone="warning" className="gap-1.5">
              <TriangleAlert className="h-3 w-3" /> Provisional route
            </Badge>
          ) : (
            <Badge tone="success">Verified road route</Badge>
          )}
        </div>
      </div>

      <aside>
        <div className="glass rounded-3xl p-6">
          <p className="text-xs font-bold uppercase tracking-[0.25em] text-nature">
            Route Timeline
          </p>
          <p className="mt-1 text-3xl font-black">{distanceKm.toFixed(1)} km</p>
          <p className="text-xs text-white/50">
            {roadPath ? "Road-following geometry" : "Estimated road distance"}
          </p>
          <ol className="mt-6 space-y-1">
            {ordered.map((loc, i) => {
              const active = i === currentIdx;
              const passed = i < currentIdx;
              return (
                <motion.li
                  key={loc.id}
                  initial={{ opacity: 0, x: 18 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ delay: i * 0.05 }}
                  className={`flex items-start gap-3 rounded-xl px-3 py-2.5 transition-colors ${
                    active
                      ? "bg-marathon/20 ring-1 ring-marathon/50"
                      : passed
                        ? "opacity-55"
                        : ""
                  }`}
                >
                  <span
                    className={`mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold ${
                      loc.is_start
                        ? "bg-nature text-navy"
                        : loc.is_finish
                          ? "bg-marathon text-white"
                          : "bg-royal text-white"
                    }`}
                  >
                    {loc.is_start ? "S" : loc.is_finish ? "F" : loc.sequence_order}
                  </span>
                  <span>
                    <span className="block text-sm font-semibold">
                      {loc.location_name}
                    </span>
                    {loc.description ? (
                      <span className="block text-xs text-white/55">
                        {loc.description}
                      </span>
                    ) : null}
                  </span>
                </motion.li>
              );
            })}
          </ol>
          {!roadPath && !roadError && waypoints.length >= 2 ? (
            <p className="mt-4 text-xs text-white/40">
              Fetching verified road geometry from OSRM…
            </p>
          ) : null}
        </div>
      </aside>
    </div>
  );
}
