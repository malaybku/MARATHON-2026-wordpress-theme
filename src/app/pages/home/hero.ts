import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LucideAngularModule } from 'lucide-angular';
import { EventInfo, RaceCategory } from '../../core/models';

@Component({
  selector: 'app-hero',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [RouterLink, LucideAngularModule],
  template: `
    <section class="relative flex min-h-[100svh] items-center justify-center overflow-hidden">
      <div class="hero-bg absolute inset-0">
        <div class="absolute inset-0 bg-gradient-to-b from-navy via-navy-soft to-navy"></div>
        <div class="absolute inset-0 opacity-40">
          <img src="/images/hero-runners.jpg" alt="" class="h-full w-full object-cover object-center" />
        </div>
        <div
          class="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_120%,rgba(227,30,36,0.35),transparent_55%)]"
        ></div>
        <div
          class="absolute left-1/2 top-[62%] h-64 w-[80vw] -translate-x-1/2 rounded-full bg-[radial-gradient(ellipse,rgba(255,170,60,0.4),transparent_65%)] blur-2xl"
        ></div>
      </div>

      <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden>
        @for (dot of particles; track $index) {
          <span
            class="absolute rounded-full bg-white/40"
            [style.left.%]="dot.left"
            [style.top.%]="dot.top"
            [style.width.px]="dot.size"
            [style.height.px]="dot.size"
            [style.animation]="
              'particle-drift ' + dot.duration + 's ease-in-out ' + dot.delay + 's infinite'
            "
          ></span>
        }
      </div>

      @for (runner of runners; track $index) {
        <div
          class="pointer-events-none absolute"
          [style.bottom]="runner.bottom"
          [style.animation]="'hero-run 14s linear ' + runner.delay + 's infinite'"
          aria-hidden
        >
          <div class="animate-run" [style.transform]="'scale(' + runner.scale + ')'">
            <svg width="46" height="52" viewBox="0 0 46 52" fill="none">
              <circle cx="30" cy="8" r="6" fill="#E31E24" />
              <path
                d="M28 16 L18 28 L26 34 L20 46 M28 16 L38 22 L44 18 M28 20 L16 22 L8 18 M24 30 L36 38 L40 48"
                stroke="#62C52B"
                stroke-width="4"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
            </svg>
          </div>
        </div>
      }

      <div class="hero-content relative z-10 mx-auto max-w-5xl px-4 pb-20 pt-28 text-center sm:px-6">
        <div
          class="glass animate-fade-up mx-auto mb-6 inline-flex items-center gap-2 rounded-full px-5 py-2 text-xs font-semibold uppercase tracking-[0.22em] text-white/80"
        >
          <i-lucide name="trophy" [size]="14" class="text-nature" />
          BANKURA MORNING WALKERS GROUP presents
        </div>

        <h1
          class="animate-fade-up text-6xl font-black tracking-tight [animation-delay:150ms] sm:text-8xl lg:text-9xl"
        >
          MARATHON<span class="text-gradient-red">-2026</span>
        </h1>

        <p class="bengali animate-fade-up mt-6 text-xl text-white/85 [animation-delay:400ms] sm:text-2xl">
          &ldquo;{{ tagline() }}&rdquo;
        </p>

        <div
          class="animate-fade-up mt-10 flex flex-wrap items-center justify-center gap-3 text-sm text-white/75 [animation-delay:550ms]"
        >
          <span class="glass flex items-center gap-2 rounded-full px-4 py-2">
            <i-lucide name="timer" [size]="16" class="text-nature" /> {{ dateStr() }}
          </span>
          @if (event()?.reporting_time) {
            <span class="glass flex items-center gap-2 rounded-full px-4 py-2">
              <i-lucide name="flag" [size]="16" class="text-nature" />
              Reporting {{ event()!.reporting_time }}
            </span>
          }
          @if (event()?.start_location) {
            <span class="glass flex items-center gap-2 rounded-full px-4 py-2">
              <i-lucide name="map-pin" [size]="16" class="text-nature" />
              {{ event()!.start_location }}
            </span>
          }
          @if (categories().length > 0) {
            <span class="glass flex items-center gap-2 rounded-full px-4 py-2">
              <i-lucide name="trophy" [size]="16" class="text-nature" />
              {{ categories().length }} race categories
            </span>
          }
        </div>

        <div
          class="animate-fade-up mt-12 flex flex-col items-center justify-center gap-4 [animation-delay:700ms] sm:flex-row"
        >
          <a
            routerLink="/registration"
            class="inline-flex h-14 w-56 items-center justify-center rounded-full bg-marathon text-base font-bold text-white shadow-glow-red transition hover:bg-marathon-dark"
          >
            REGISTER NOW
          </a>
          <a
            routerLink="/route"
            class="inline-flex h-14 w-56 items-center justify-center rounded-full border border-white/25 text-base font-bold text-white transition hover:bg-white/10"
          >
            EXPLORE ROUTE
          </a>
        </div>
      </div>

      <a
        href="#countdown"
        aria-label="Scroll to countdown"
        class="absolute bottom-6 left-1/2 z-10 -translate-x-1/2 text-white/50"
        [style.animation]="'bounce-soft 1.8s ease-in-out infinite'"
      >
        <i-lucide name="chevron-down" [size]="28" />
      </a>
    </section>
  `,
})
export class Hero {
  readonly event = input<EventInfo | null>(null);
  readonly categories = input<RaceCategory[]>([]);

  readonly runners = [
    { delay: 0, bottom: '12%', scale: 1 },
    { delay: 5, bottom: '20%', scale: 0.7 },
    { delay: 9, bottom: '8%', scale: 1.25 },
  ];
  readonly particles = Array.from({ length: 26 }, (_, i) => ({
    left: (i * 37) % 100,
    top: (i * 53) % 100,
    size: 2 + (i % 4),
    delay: (i % 9) * 0.6,
    duration: 5 + (i % 7),
  }));

  readonly tagline = computed(
    () => 'Run for Fitness. Run for Unity. Run for Bankura.',
  );
  readonly dateStr = computed(() => {
    const raw = this.event()?.event_date;
    if (!raw) return 'Coming soon';
    const date = new Date(raw.replace(' ', 'T'));
    return Number.isNaN(date.getTime())
      ? raw
      : date.toLocaleDateString('en-IN', {
          weekday: 'long',
          day: 'numeric',
          month: 'long',
          year: 'numeric',
        });
  });
}
