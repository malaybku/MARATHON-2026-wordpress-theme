import { ChangeDetectionStrategy, Component, DestroyRef, computed, effect, inject, signal, viewChild } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { LucideAngularModule } from 'lucide-angular';

import { WordPressService } from '../../core/wordpress.service';
import { SeoService } from '../../core/seo.service';
import { RevealDirective } from '../../shared/reveal.directive';
import { LatLng } from '../../core/models';
import {
  RouteMap,
  haversineMeters,
  pathDistanceMeters,
} from './route-map';

interface OsrmResponse {
  code: string;
  routes?: { geometry: { coordinates: [number, number][] } }[];
}

@Component({
  selector: 'app-route-page',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule, RouteMap],
  template: `
    <div class="mx-auto max-w-7xl px-4 pb-24 pt-32 sm:px-6 lg:px-8">
      <header class="mb-10 text-center">
        <p class="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          Marathon Route
        </p>
        <h1 class="mt-3 text-4xl font-black sm:text-5xl">
          The Course of <span class="text-gradient-red">MARATHON-2026</span>
        </h1>
        <p class="bengali mx-auto mt-4 max-w-2xl text-white/65">
          শুরু ও শেষ — ব্যাংকুরা জিলা পরিষদ অডিটোরিয়াম। পথ ধরে ব্যাংকুরার মাটি, প্রকৃতি ও মানুষ।
        </p>
      </header>

      @if (ordered().length === 0) {
        <div class="glass mx-auto max-w-xl rounded-3xl p-10 text-center">
          <p class="text-lg font-semibold">Route not published yet</p>
          <p class="mt-2 text-sm text-white/60">
            The organisers are finalising the official route. Please check back soon.
          </p>
        </div>
      } @else {
        <div class="grid gap-8 lg:grid-cols-[1fr_360px]">
          <div>
            @if (mapReady()) {
              <app-route-map
                [locations]="ordered()"
                [path]="path()"
                [playing]="playing()"
                [speed]="speed()"
                [progressChange]="onProgress"
              />
            } @else {
              <div
                class="flex h-[540px] items-center justify-center rounded-3xl border border-white/15 bg-navy-soft/60 sm:h-[620px]"
              >
                <p class="animate-pulse text-sm text-white/60">Loading route map…</p>
              </div>
            }
            <div class="mt-4 flex flex-wrap items-center gap-3">
              <button
                type="button"
                (click)="playing.set(!playing())"
                class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition"
                [class.bg-marathon]="!playing()"
                [class.bg-white/10]="playing()"
              >
                @if (playing()) {
                  <i-lucide name="pause" [size]="16" /> Pause
                } @else {
                  <i-lucide name="play" [size]="16" /> Play
                }
              </button>
              <button
                type="button"
                (click)="restart()"
                class="inline-flex items-center gap-2 rounded-full border border-white/25 px-4 py-2 text-sm font-semibold transition hover:bg-white/10"
              >
                <i-lucide name="rotate-ccw" [size]="16" /> Restart
              </button>
              <label class="flex items-center gap-2 text-xs text-white/60">
                Speed
                <input
                  type="range"
                  min="0.5"
                  max="4"
                  step="0.5"
                  [value]="speed()"
                  (input)="speed.set(+$any($event.target).value)"
                  class="accent-marathon"
                />
                {{ speed() }}x
              </label>
              @if (isProvisional()) {
                <span
                  class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/15 px-3 py-1 text-xs font-semibold text-amber-300"
                >
                  <i-lucide name="triangle-alert" [size]="12" /> Provisional route
                </span>
              } @else {
                <span class="rounded-full bg-nature/15 px-3 py-1 text-xs font-semibold text-nature">
                  Verified road route
                </span>
              }
            </div>
          </div>

          <aside>
            <div class="glass rounded-3xl p-6">
              <p class="text-xs font-bold uppercase tracking-[0.25em] text-nature">
                Route Timeline
              </p>
              <p class="mt-1 text-3xl font-black">{{ distanceKm().toFixed(1) }} km</p>
              <p class="text-xs text-white/50">
                {{ roadPath() ? 'Road-following geometry' : 'Estimated road distance' }}
              </p>
              <ol class="mt-6 space-y-1">
                @for (loc of ordered(); track loc.id; let i = $index) {
                  <li
                    class="flex items-start gap-3 rounded-xl px-3 py-2.5 transition-colors"
                    [class]="
                      i === currentIdx()
                        ? 'bg-marathon/20 ring-1 ring-marathon/50'
                        : i < currentIdx()
                          ? 'opacity-55'
                          : ''
                    "
                  >
                    <span
                      class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                      [class]="
                        loc.is_start
                          ? 'bg-nature text-navy'
                          : loc.is_finish
                            ? 'bg-marathon text-white'
                            : 'bg-royal text-white'
                      "
                    >
                      {{ loc.is_start ? 'S' : loc.is_finish ? 'F' : loc.sequence_order }}
                    </span>
                    <span>
                      <span class="block text-sm font-semibold">{{ loc.location_name }}</span>
                      @if (loc.description) {
                        <span class="block text-xs text-white/55">{{ loc.description }}</span>
                      }
                    </span>
                  </li>
                }
              </ol>
              @if (provisionalNote()) {
                <p class="mt-5 rounded-xl bg-amber-400/10 p-3 text-xs text-amber-200/80">
                  {{ provisionalNote() }}
                </p>
              }
            </div>
          </aside>
        </div>
      }
    </div>
  `,
})
export class RoutePage {
  private wp = inject(WordPressService);
  private mapComponent = viewChild(RouteMap);

  readonly playing = signal(true);
  readonly speed = signal(1);
  readonly progress = signal(0);
  readonly roadPath = signal<LatLng[] | null>(null);
  readonly roadError = signal(false);
  readonly mapReady = signal(false);

  readonly locations = toSignal(this.wp.getRoute(), { initialValue: [] });
  readonly settings = toSignal(this.wp.getSettings(), { initialValue: null });

  readonly ordered = computed(() =>
    [...this.locations()].sort((a, b) => a.sequence_order - b.sequence_order),
  );
  readonly waypoints = computed<LatLng[]>(() =>
    this.ordered().map((l) => ({ lat: l.latitude, lng: l.longitude })),
  );
  readonly path = computed<LatLng[]>(() => this.roadPath() ?? this.waypoints());
  readonly isProvisional = computed(
    () =>
      (this.settings()?.registration?.is_provisional_route ?? true) ||
      this.roadError() ||
      !this.roadPath(),
  );
  readonly distanceKm = computed(() => {
    const admin = this.settings()?.registration?.route_distance_km ?? 0;
    if (this.roadPath()) return pathDistanceMeters(this.path()) / 1000;
    if (admin) return admin;
    const wp = this.waypoints();
    let km = 0;
    for (let i = 1; i < wp.length; i++) km += haversineMeters(wp[i - 1], wp[i]);
    return (km / 1000) * 1.25;
  });
  readonly currentIdx = computed(() => {
    const n = this.ordered().length;
    if (n <= 1) return 0;
    return Math.min(n - 1, Math.floor(this.progress() * (n - 1) + 0.0001));
  });
  readonly provisionalNote = computed(() => {
    if (!this.roadError() && this.roadPath()) return '';
    return this.settings()?.registration?.is_provisional_route
      ? 'The exact road geometry for this route is not yet verified — the line shown follows the published checkpoint sequence and may differ from the final course.'
      : 'Road geometry could not be fetched right now; the route is drawn between checkpoints as the crow flies.';
  });

  readonly onProgress = (p: number) => this.progress.set(p);

  constructor() {
    inject(SeoService).setPage(
      'Marathon Route — MARATHON-2026',
      'Official MARATHON-2026 route: Bankura Zilla Parishad Auditorium and surrounding landmarks, with an interactive animated map.',
    );
    inject(DestroyRef).onDestroy(() => this.playing.set(false));

    effect((onCleanup) => {
      const wp = this.waypoints();
      if (wp.length < 2) return;
      this.mapReady.set(false);
      const coords = wp.map((p) => `${p.lng},${p.lat}`).join(';');
      const controller = new AbortController();
      onCleanup(() => controller.abort());
      fetch(`https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson`, {
        signal: controller.signal,
      })
        .then((r) => r.json())
        .then((data: OsrmResponse) => {
          if (data.code === 'Ok' && data.routes?.[0]?.geometry) {
            this.roadPath.set(
              data.routes[0].geometry.coordinates.map(([lng, lat]) => ({ lat, lng })),
            );
          } else {
            this.roadError.set(true);
          }
        })
        .catch(() => this.roadError.set(true))
        .finally(() => this.mapReady.set(true));
    });
  }

  restart(): void {
    this.mapComponent()?.restart();
  }
}
