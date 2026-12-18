import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LucideAngularModule } from 'lucide-angular';
import { RevealDirective } from '../../shared/reveal.directive';
import { RaceCategory } from '../../core/models';

@Component({
  selector: 'app-category-strip',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [RouterLink, LucideAngularModule, RevealDirective],
  template: `
    @if (categories().length) {
      <section class="py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
          <h2 class="text-center text-2xl font-extrabold sm:text-3xl">Race Categories</h2>
          <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @for (cat of categories(); track cat.id; let i = $index) {
              <div
                appReveal
                [revealDelay]="(i % 3) * 80"
                class="glass relative overflow-hidden rounded-3xl p-6 transition-transform hover:-translate-y-1"
              >
                <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-marathon/15 blur-2xl"></div>
                <p class="text-4xl font-black text-gradient-red">
                  {{ cat.distance_km }}<span class="text-lg"> km</span>
                </p>
                <h3 class="mt-3 text-lg font-bold">{{ cat.name }}</h3>
                @if (cat.description) {
                  <p class="mt-1 text-sm text-white/60">{{ cat.description }}</p>
                }
                <div class="mt-4 flex flex-wrap gap-2 text-xs text-white/70">
                  <span class="rounded-full bg-white/10 px-3 py-1">Fee ₹{{ cat.fee }}</span>
                  <span class="rounded-full bg-white/10 px-3 py-1">
                    Age {{ cat.min_age }}{{ cat.max_age ? '–' + cat.max_age : '+' }}
                  </span>
                </div>
              </div>
            }
          </div>
          <p class="mt-8 text-center text-sm text-white/50">
            <a routerLink="/registration" class="inline-flex items-center gap-1 hover:text-white">
              Register for your category <i-lucide name="chevron-right" [size]="16" />
            </a>
          </p>
        </div>
      </section>
    }
  `,
})
export class CategoryStrip {
  readonly categories = input<RaceCategory[]>([]);
}
