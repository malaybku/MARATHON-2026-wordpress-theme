import {
  AfterViewInit,
  ChangeDetectionStrategy,
  Component,
  ElementRef,
  OnDestroy,
  effect,
  inject,
  input,
  viewChild,
} from '@angular/core';
import type * as L from 'leaflet';

import { LatLng, RouteLocation } from '../../core/models';

export function haversineMeters(a: LatLng, b: LatLng): number {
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

export function pathDistanceMeters(path: LatLng[]): number {
  let total = 0;
  for (let i = 1; i < path.length; i++) total += haversineMeters(path[i - 1], path[i]);
  return total;
}

export function pointAt(path: LatLng[], dist: number): { pos: LatLng; angle: number } {
  let acc = 0;
  for (let i = 1; i < path.length; i++) {
    const seg = haversineMeters(path[i - 1], path[i]);
    if (acc + seg >= dist || i === path.length - 1) {
      const t = seg === 0 ? 0 : Math.min(1, (dist - acc) / seg);
      const pos = {
        lat: path[i - 1].lat + (path[i].lat - path[i - 1].lat) * t,
        lng: path[i - 1].lng + (path[i].lng - path[i - 1].lng) * t,
      };
      const angle =
        (Math.atan2(path[i].lng - path[i - 1].lng, path[i].lat - path[i - 1].lat) * 180) /
        Math.PI;
      return { pos, angle };
    }
    acc += seg;
  }
  return { pos: path[0] ?? { lat: 0, lng: 0 }, angle: 0 };
}

function pinIcon(Lmod: typeof L, color: string, label: string, big = false) {
  return Lmod.divIcon({
    className: '',
    html: `<div style="display:flex;flex-direction:column;align-items:center;transform:translateY(-50%)">
      <div style="background:${color};color:#fff;font-weight:700;font-size:${big ? 13 : 11}px;padding:2px 10px;border-radius:9999px;border:2px solid #fff;box-shadow:0 2px 10px rgba(0,0,0,.5)">${label}</div>
      <div style="width:2px;height:12px;background:${color}"></div>
    </div>`,
    iconSize: [0, 0],
  });
}

function runnerIcon(Lmod: typeof L) {
  return Lmod.divIcon({
    className: '',
    html: `<div class="animate-run" style="font-size:26px;filter:drop-shadow(0 2px 6px rgba(0,0,0,.6))">🏃</div>`,
    iconSize: [26, 26],
    iconAnchor: [13, 16],
  });
}

function arrowIcon(Lmod: typeof L, angle: number) {
  return Lmod.divIcon({
    className: '',
    html: `<div style="transform:rotate(${angle}deg);color:#E31E24;font-size:15px;text-shadow:0 1px 3px #000">➤</div>`,
    iconSize: [15, 15],
    iconAnchor: [7, 7],
  });
}

@Component({
  selector: 'app-route-map',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<div #mapHost class="h-[540px] rounded-3xl border border-white/15 bg-navy-soft/60 sm:h-[620px]"></div>`,
  styles: `
    :host {
      display: block;
    }
  `,
})
export class RouteMap implements AfterViewInit, OnDestroy {
  readonly locations = input<RouteLocation[]>([]);
  readonly path = input<LatLng[]>([]);
  readonly playing = input(true);
  readonly speed = input(1);
  readonly progressChange = input<(progress: number) => void>(() => {});

  private host = viewChild.required<ElementRef<HTMLDivElement>>('mapHost');
  private map: L.Map | null = null;
  private leaflet: typeof L | null = null;
  private polyline: L.Polyline | null = null;
  private runner: L.Marker | null = null;
  private markerLayer: L.LayerGroup | null = null;
  private arrowLayer: L.LayerGroup | null = null;
  private raf = 0;
  private dist = 0;
  private destroyed = false;

  constructor() {
    effect(() => {
      const path = this.path();
      if (this.map && this.leaflet) this.draw(path);
    });
    effect(() => {
      const playing = this.playing();
      if (!playing) this.stopAnimation();
      else this.startAnimation();
    });
  }

  async ngAfterViewInit(): Promise<void> {
    const leaflet = await import('leaflet');
    if (this.destroyed) return;
    this.leaflet = leaflet;
    const map = leaflet.map(this.host().nativeElement, {
      zoomControl: true,
      scrollWheelZoom: false,
    });
    leaflet
      .tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
      })
      .addTo(map);
    this.map = map;
    this.draw(this.path());
    if (this.playing()) this.startAnimation();
  }

  ngOnDestroy(): void {
    this.destroyed = true;
    this.stopAnimation();
    this.map?.remove();
    this.map = null;
  }

  private draw(path: LatLng[]): void {
    const leaflet = this.leaflet;
    const map = this.map;
    if (!leaflet || !map || path.length < 2) return;

    this.polyline?.remove();
    this.markerLayer?.remove();
    this.arrowLayer?.remove();

    this.polyline = leaflet
      .polyline(
        path.map((p) => [p.lat, p.lng]),
        { color: '#E31E24', weight: 5, opacity: 0.9 },
      )
      .addTo(map);

    this.markerLayer = leaflet.layerGroup().addTo(map);
    for (const loc of this.locations()) {
      leaflet
        .marker([loc.latitude, loc.longitude], {
          icon: pinIcon(
            leaflet,
            loc.is_start ? '#62C52B' : loc.is_finish ? '#E31E24' : '#182EAB',
            loc.is_start ? 'START' : loc.is_finish ? 'FINISH' : loc.location_name,
            loc.is_start || loc.is_finish,
          ),
        })
        .bindPopup(
          `<strong>${loc.location_name}</strong>${loc.description ? `<br>${loc.description}` : ''}`,
        )
        .addTo(this.markerLayer);
    }

    const total = pathDistanceMeters(path);
    this.arrowLayer = leaflet.layerGroup().addTo(map);
    const step = Math.max(1, Math.floor(total / (path.length * 6)));
    for (let d = step / 2; d < total; d += step) {
      const { pos, angle } = pointAt(path, d);
      leaflet
        .marker([pos.lat, pos.lng], { icon: arrowIcon(leaflet, angle), interactive: false })
        .addTo(this.arrowLayer);
    }

    if (!this.runner) {
      this.runner = leaflet
        .marker([path[0].lat, path[0].lng], { icon: runnerIcon(leaflet) })
        .addTo(map);
    }
    map.fitBounds(leaflet.latLngBounds(path.map((p) => [p.lat, p.lng])), { padding: [40, 40] });
  }

  restart(): void {
    this.dist = 0;
    const path = this.path();
    if (this.runner && path.length) this.runner.setLatLng([path[0].lat, path[0].lng]);
    this.progressChange()(0);
    this.stopAnimation();
    if (this.playing()) this.startAnimation();
  }

  private startAnimation(): void {
    const path = this.path();
    if (!this.runner || path.length < 2 || this.raf) return;
    const total = pathDistanceMeters(path);
    let last = performance.now();
    const stepFn = (now: number) => {
      const dt = (now - last) / 1000;
      last = now;
      this.dist += (this.speed() * (total / 60)) * dt;
      if (this.dist > total) this.dist = 0;
      const { pos } = pointAt(path, this.dist);
      this.runner?.setLatLng([pos.lat, pos.lng]);
      this.progressChange()(total ? this.dist / total : 0);
      this.raf = requestAnimationFrame(stepFn);
    };
    this.raf = requestAnimationFrame(stepFn);
  }

  private stopAnimation(): void {
    if (this.raf) cancelAnimationFrame(this.raf);
    this.raf = 0;
  }
}
