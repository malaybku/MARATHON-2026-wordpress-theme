import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { toSignal } from '@angular/core/rxjs-interop';
import { LucideAngularModule } from 'lucide-angular';

import { WordPressService } from '../../core/wordpress.service';
import { SeoService } from '../../core/seo.service';
import { Hero } from './hero';
import { Countdown } from './countdown';
import { AboutHighlights } from './about-highlights';
import { CategoryStrip } from './category-strip';
import { GalleryMasonry } from '../../shared/gallery-masonry';
import { RevealDirective } from '../../shared/reveal.directive';

@Component({
  selector: 'app-home',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    RouterLink,
    LucideAngularModule,
    Hero,
    Countdown,
    AboutHighlights,
    CategoryStrip,
    GalleryMasonry,
    RevealDirective,
  ],
  template: `
    <app-hero [event]="event()" [categories]="categories()" />
    <app-countdown [eventDate]="event()?.event_date ?? null" />
    <app-about-highlights [settings]="settings()" />
    <app-category-strip [categories]="categories()" />

    <section class="py-16 pb-24">
      <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <h2 appReveal class="mb-2 text-center text-2xl font-extrabold sm:text-3xl">
          Event Gallery
        </h2>
        <p appReveal class="mb-10 text-center text-sm text-white/55">
          Moments from our community events
        </p>
        <app-gallery-masonry [items]="gallery()" [compact]="true" />
      </div>
    </section>

    <section class="relative overflow-hidden py-20">
      <div
        class="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(24,46,171,0.35),transparent_65%)]"
      ></div>
      <div class="relative mx-auto max-w-3xl px-4 text-center sm:px-6">
        <h2 appReveal class="text-3xl font-black sm:text-4xl">
          Ready to run <span class="text-gradient-red">Bankura?</span>
        </h2>
        <p appReveal class="bengali mt-4 text-white/70">সুস্থ থাকুন, দৌড়ান — ব্যাংকুরার গর্ব হোন।</p>
        <a
          appReveal
          routerLink="/registration"
          class="mt-8 inline-flex h-14 items-center rounded-full bg-marathon px-10 text-base font-bold shadow-glow-red transition hover:bg-marathon-dark"
        >
          REGISTER NOW
        </a>
      </div>
    </section>
  `,
})
export class Home {
  private wp = inject(WordPressService);

  constructor() {
    inject(SeoService).setPage(
      'MARATHON-2026 — Bankura Morning Walkers Group',
      'Run for Fitness. Run for Unity. Run for Bankura. Register for MARATHON-2026, organised by BANKURA MORNING WALKERS GROUP.',
    );
  }

  readonly event = toSignal(this.wp.getEvent(), { initialValue: null });
  readonly settings = toSignal(this.wp.getSettings(), { initialValue: null });
  readonly categories = toSignal(this.wp.getCategories(), { initialValue: [] });
  readonly gallery = toSignal(this.wp.getGallery(24), { initialValue: [] });
}
