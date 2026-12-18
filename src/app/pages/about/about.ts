import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { toSignal } from '@angular/core/rxjs-interop';
import { WordPressService } from '../../core/wordpress.service';
import { SeoService } from '../../core/seo.service';
import { AboutHighlights } from '../home/about-highlights';

@Component({
  selector: 'app-about',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [RouterLink, AboutHighlights],
  template: `
    <div class="pt-16">
      <section class="mx-auto max-w-4xl px-4 pb-8 pt-24 text-center sm:px-6">
        <p class="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          About Marathon
        </p>
        <h1 class="mt-3 text-4xl font-black sm:text-5xl">Run for Fitness. Run for Unity.</h1>
        <p class="bengali mt-6 text-lg leading-loose text-white/75">{{ about() }}</p>
        @if (logoUrl()) {
          <img
            [src]="logoUrl()"
            alt="BANKURA MORNING WALKERS GROUP"
            class="mx-auto mt-10 max-h-36 rounded-2xl bg-white p-2"
          />
        }
      </section>
      <app-about-highlights [settings]="settings()" />
      <section class="pb-24 text-center">
        <a
          routerLink="/registration"
          class="inline-flex h-14 items-center rounded-full bg-marathon px-10 text-base font-bold shadow-glow-red transition hover:bg-marathon-dark"
        >
          REGISTER NOW
        </a>
      </section>
    </div>
  `,
})
export class About {
  private wp = inject(WordPressService);

  constructor() {
    inject(SeoService).setPage(
      'About Marathon — MARATHON-2026',
      'The story behind MARATHON-2026 — organised by BANKURA MORNING WALKERS GROUP to unite Bankura through fitness, discipline and community spirit.',
    );
  }

  readonly settings = toSignal(this.wp.getSettings(), { initialValue: null });
  readonly about = () =>
    this.settings()?.branding?.about_bengali ||
    'ব্যাংকুরার মাটি, প্রকৃতি ও মানুষের প্রাণশক্তিকে একসূত্রে বাঁধতে BANKURA MORNING WALKERS GROUP-এর উদ্যোগে আয়োজিত হচ্ছে MARATHON-2026।';
  readonly logoUrl = () => this.settings()?.branding?.logo_url ?? '';
}
