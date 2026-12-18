"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import {
  MapContainer,
  TileLayer,
  Polyline,
  Marker,
  Popup,
  useMap,
} from "react-leaflet";
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import type { RouteLocation } from "@/types";

export interface LatLng {
  lat: number;
  lng: number;
}

const pinIcon = (color: string, label: string, big = false) =>
  L.divIcon({
    className: "",
    html: `<div style="display:flex;flex-direction:column;align-items:center;transform:translateY(-50%)">
      <div style="background:${color};color:#fff;font-weight:700;font-size:${big ? 13 : 11}px;padding:2px 10px;border-radius:9999px;border:2px solid #fff;box-shadow:0 2px 10px rgba(0,0,0,.5)">${label}</div>
      <div style="width:2px;height:12px;background:${color}"></div>
    </div>`,
    iconSize: [0, 0],
  });

const runnerIcon = () =>
  L.divIcon({
    className: "",
    html: `<div class="animate-run" style="font-size:26px;filter:drop-shadow(0 2px 6px rgba(0,0,0,.6))">🏃</div>`,
    iconSize: [26, 26],
    iconAnchor: [13, 16],
  });

function arrowIcon(angle: number) {
  return L.divIcon({
    className: "",
    html: `<div style="transform:rotate(${angle}deg);color:#E31E24;font-size:15px;text-shadow:0 1px 3px #000">➤</div>`,
    iconSize: [15, 15],
    iconAnchor: [7, 7],
  });
}

function haversine(a: LatLng, b: LatLng) {
  const R = 6371000;
  const dLat = ((b.lat - a.lat) * Math.PI) / 180;
  const dLng = ((b.lng - a.lng) * Math.PI) / 180;
  const la1 = (a.lat * Math.PI) / 180;
  const la2 = (b.lat * Math.PI) / 180;
  const h =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(la1) * Math.cos(la2) * Math.sin(dLng / 2) ** 2;
  return 2 * R * Math.asin(Math.sqrt(h));
}

export function segmentDistance(points: LatLng[]): number {
  let total = 0;
  for (let i = 1; i < points.length; i++) total += haversine(points[i - 1], points[i]);
  return total;
}

function pointAt(path: LatLng[], dist: number): { pos: LatLng; angle: number } {
  let acc = 0;
  for (let i = 1; i < path.length; i++) {
    const seg = haversine(path[i - 1], path[i]);
    if (acc + seg >= dist || i === path.length - 1) {
      const t = seg === 0 ? 0 : Math.min(1, (dist - acc) / seg);
      const pos = {
        lat: path[i - 1].lat + (path[i].lat - path[i - 1].lat) * t,
        lng: path[i - 1].lng + (path[i].lng - path[i - 1].lng) * t,
      };
      const angle =
        (Math.atan2(path[i].lng - path[i - 1].lng, path[i].lat - path[i - 1].lat) *
          180) /
        Math.PI;
      return { pos, angle };
    }
    acc += seg;
  }
  return { pos: path[0], angle: 0 };
}

function FitBounds({ path }: { path: LatLng[] }) {
  const map = useMap();
  useEffect(() => {
    if (path.length > 1) {
      map.fitBounds(L.latLngBounds(path.map((p) => [p.lat, p.lng])), {
        padding: [40, 40],
      });
    }
  }, [map, path]);
  return null;
}

export function MarathonMap({
  locations,
  path,
  playing,
  speed,
  onProgress,
}: {
  locations: RouteLocation[];
  path: LatLng[];
  playing: boolean;
  speed: number;
  onProgress?: (progress: number) => void;
}) {
  const mapRef = useRef<L.Map | null>(null);
  const runnerRef = useRef<L.Marker | null>(null);
  const arrowsRef = useRef<L.LayerGroup | null>(null);
  const [runnerPos, setRunnerPos] = useState<LatLng>(path[0] ?? { lat: 0, lng: 0 });

  const total = useMemo(() => segmentDistance(path), [path]);
  const start = locations.find((l) => l.is_start);
  const finish = locations.find((l) => l.is_finish);
  const intermediates = locations.filter((l) => !l.is_start && !l.is_finish);

  useEffect(() => {
    if (!playing || path.length < 2) return;
    let raf = 0;
    let dist = 0;
    const marker = runnerRef.current;
    if (!marker) return;
    const step = () => {
      dist += (speed * (total / 60)) / 60;
      if (dist > total) dist = 0;
      const { pos } = pointAt(path, dist);
      marker.setLatLng([pos.lat, pos.lng]);
      setRunnerPos(pos);
      onProgress?.(dist / total);
      raf = requestAnimationFrame(step);
    };
    raf = requestAnimationFrame(step);
    return () => cancelAnimationFrame(raf);
  }, [playing, path, speed, total, onProgress]);

  useEffect(() => {
    const map = mapRef.current;
    if (!map || path.length < 2) return;
    const group = L.layerGroup().addTo(map);
    arrowsRef.current = group;
    const step = Math.max(1, Math.floor(total / (path.length * 6)));
    for (let d = step / 2; d < total; d += step) {
      const { pos, angle } = pointAt(path, d);
      L.marker([pos.lat, pos.lng], { icon: arrowIcon(angle), interactive: false }).addTo(
        group,
      );
    }
    return () => {
      map.removeLayer(group);
    };
  }, [path, total]);

  useEffect(() => {
    const map = mapRef.current;
    if (!map || path.length < 2) return;
    const marker = L.marker([path[0].lat, path[0].lng], {
      icon: runnerIcon(),
      zIndexOffset: 1000,
    }).addTo(map);
    runnerRef.current = marker;
    return () => {
      map.removeLayer(marker);
      runnerRef.current = null;
    };
  }, [path]);

  const fullscreen = () => {
    const el = mapRef.current?.getContainer();
    if (!el) return;
    if (document.fullscreenElement) document.exitFullscreen();
    else el.requestFullscreen();
  };

  return (
    <div className="relative h-[540px] overflow-hidden rounded-3xl border border-white/15 sm:h-[620px]">
      <MapContainer
        ref={(m) => {
          mapRef.current = m;
        }}
        center={path[0] ? [path[0].lat, path[0].lng] : [23.2324, 87.0746]}
        zoom={13}
        scrollWheelZoom
        className="h-full w-full"
      >
        <TileLayer
          attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
          url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
        />
        <Polyline
          positions={path.map((p) => [p.lat, p.lng])}
          pathOptions={{ color: "#E31E24", weight: 5, opacity: 0.9 }}
        />
        <Polyline
          positions={path.map((p) => [p.lat, p.lng])}
          pathOptions={{
            color: "#62C52B",
            weight: 2,
            opacity: 0.9,
            dashArray: "1 12",
            lineCap: "round",
          }}
        />
        {start ? (
          <Marker
            position={[start.latitude, start.longitude]}
            icon={pinIcon("#62C52B", "START", true)}
          >
            <Popup>
              <strong>{start.location_name}</strong>
              <br />
              {start.description}
            </Popup>
          </Marker>
        ) : null}
        {finish ? (
          <Marker
            position={[finish.latitude, finish.longitude]}
            icon={pinIcon("#E31E24", "FINISH", true)}
          >
            <Popup>
              <strong>{finish.location_name}</strong>
              <br />
              {finish.description}
            </Popup>
          </Marker>
        ) : null}
        {intermediates.map((loc) => (
          <Marker
            key={loc.id}
            position={[loc.latitude, loc.longitude]}
            icon={pinIcon("#182EAB", `${loc.sequence_order}. ${loc.location_name}`)}
          >
            <Popup>
              <strong>
                {loc.sequence_order}. {loc.location_name}
              </strong>
              <br />
              {loc.description}
            </Popup>
          </Marker>
        ))}
        <FitBounds path={path} />
      </MapContainer>

      <button
        type="button"
        onClick={fullscreen}
        className="absolute right-3 top-3 z-[500] rounded-lg bg-navy/90 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-navy-soft"
      >
        ⛶ Fullscreen
      </button>
      <div className="pointer-events-none absolute bottom-3 left-3 z-[500] rounded-lg bg-navy/90 px-3 py-2 text-xs text-white/80 shadow">
        Runner: {runnerPos.lat.toFixed(4)}, {runnerPos.lng.toFixed(4)} ·{" "}
        {(total / 1000).toFixed(1)} km total
      </div>
    </div>
  );
}
