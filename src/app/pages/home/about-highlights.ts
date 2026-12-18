import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { LucideAngularModule } from 'lucide-angular';
import { RevealDirective } from '../../shared/reveal.directive';
import { DEFAULT_ABOUT_BENGALI, EventSettings } from '../../core/models';

interface Highlight {
  icon: string;
  title: string;
  text: string;
  color: string;
}

const HIGHLIGHTS: Highlight[] = [
  {
    icon: 'heart-pulse',
    title: 'Run for Health',
    text: 'Every stride builds a fitter, more aware community — morning walkers leading from the front.',
    color: 'text-marathon',
  },
  {
    icon: 'users',
    title: 'Unity & Community',
    text: 'One route, thousands of neighbours — running together for social harmony and friendship.',
    color: 'text-nature',
  },
  {
    icon: 'landmark',
    title: "Bankura's Sporting Spirit",
    text: 'Showcasing the soil, nature and energy of Bankura on a professionally-managed course.',
    color: 'text-royal-light',
  },
  {
    icon: 'clipboard-check',
    title: 'Professional Event Management',
    text: 'Timed categories, route marshals, hydration and medical support throughout the course.',
    color: 'text-amber-300',
  },
  {
    icon: 'medal',
    title: 'Participant Recognition',
    text: 'Finisher certificates, BIB numbers and receipts for every registered participant.',
    color: 'text-white',
  },
];

@Component({
  selector: 'app-about-highlights',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule, RevealDirective],
  template: `
    <section class="relative py-24">
      <div class="mx-auto max-w-4xl px-4 text-center sm:px-6">
        <p appReveal class="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          About Marathon
        </p>
        <h2 appReveal class="mt-4 text-3xl font-extrabold sm:text-4xl">One Run. One Bankura.</h2>
        <p
          appReveal
          [revealDelay]="150"
          class="bengali glass mt-8 rounded-3xl p-8 text-left text-lg leading-loose text-white/85 sm:text-xl"
        >
          {{ about() }}
        </p>
      </div>
    </section>

    <section class="py-8 pb-24">
      <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          @for (h of highlights; track h.title; let i = $index) {
            <article
              appReveal
              [revealDelay]="(i % 3) * 80"
              class="glass relative overflow-hidden rounded-3xl p-6 transition-transform hover:-translate-y-1"
            >
              <div
                class="mb-4 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10"
              >
                <i-lucide [name]="h.icon" [size]="22" [class]="h.color" />
              </div>
              <h3 class="text-lg font-bold">{{ h.title }}</h3>
              <p class="mt-2 text-sm leading-relaxed text-white/60">{{ h.text }}</p>
            </article>
          }
          <article
            appReveal
            class="relative flex flex-col justify-center overflow-hidden rounded-3xl bg-gradient-to-br from-marathon to-royal p-6"
          >
            <p class="text-4xl font-black">MARATHON<span class="text-white/80">-2026</span></p>
            <p class="bengali mt-3 text-sm text-white/85">
              সুস্থ থাকুন, দৌড়ান — ব্যাংকুরার গর্ব হোন।
            </p>
          </article>
        </div>
      </div>
    </section>
  `,
})
export class AboutHighlights {
  readonly settings = input<EventSettings | null>(null);
  readonly highlights = HIGHLIGHTS;
  readonly about = computed(
    () => this.settings()?.branding?.about_bengali || DEFAULT_ABOUT_BENGALI,
  );
}
