import { ChangeDetectionStrategy, Component, computed, effect, input, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LucideAngularModule } from 'lucide-angular';
import { GalleryItem } from '../core/models';

@Component({
  selector: 'app-gallery-masonry',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [RouterLink, LucideAngularModule],
  template: `
    <div>
      @if (categoryList().length > 0 && !compact()) {
        <p class="mb-6 text-center text-xs uppercase tracking-[0.25em] text-white/50">
          Categories: {{ categoryList().join(' · ') }}
        </p>
      }
      <div class="columns-2 gap-4 sm:columns-3 lg:columns-4 [&>*]:mb-4">
        @for (item of shown(); track item.id; let i = $index) {
          <button
            type="button"
            (click)="active.set(item)"
            class="group relative block w-full overflow-hidden rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-marathon"
          >
            <img
              [src]="item.thumbnail || item.url"
              [alt]="item.title"
              [attr.loading]="i < 4 ? 'eager' : 'lazy'"
              class="w-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
            <span
              class="absolute inset-0 flex items-end justify-between bg-gradient-to-t from-navy/90 via-transparent p-3 opacity-0 transition-opacity group-hover:opacity-100"
            >
              <span class="text-left text-sm font-semibold">{{ item.title }}</span>
              <i-lucide name="zoom-in" [size]="20" class="text-white/80" />
            </span>
          </button>
        }
      </div>

      @if (compact() && items().length > shown().length) {
        <div class="mt-10 text-center">
          <a
            routerLink="/gallery"
            class="inline-flex h-11 items-center rounded-full border border-white/25 px-6 text-sm font-bold transition hover:bg-white/10"
          >
            View Full Gallery
          </a>
        </div>
      }

      @if (active(); as item) {
        <div
          class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 p-4 backdrop-blur-sm"
          (click)="active.set(null)"
        >
          <button
            type="button"
            aria-label="Close"
            class="absolute right-5 top-5 rounded-full bg-white/10 p-2 hover:bg-white/20"
            (click)="active.set(null)"
          >
            <i-lucide name="x" [size]="24" />
          </button>
          <figure class="max-h-[85vh] max-w-5xl" (click)="$event.stopPropagation()">
            <img
              [src]="item.url"
              [alt]="item.title"
              class="max-h-[78vh] w-auto rounded-2xl object-contain"
            />
            <figcaption class="mt-3 text-center text-sm text-white/70">
              {{ item.title }}{{ item.category ? ' · ' + item.category : '' }}
            </figcaption>
          </figure>
        </div>
      }
    </div>
  `,
})
export class GalleryMasonry {
  readonly items = input<GalleryItem[]>([]);
  readonly compact = input(false);
  readonly active = signal<GalleryItem | null>(null);

  readonly shown = computed(() =>
    this.compact() ? this.items().slice(0, 8) : this.items(),
  );
  readonly categoryList = computed(() => [
    ...new Set(this.items().map((i) => i.category).filter(Boolean)),
  ]);

  constructor() {
    effect((onCleanup) => {
      if (this.active()) {
        const onKey = (e: KeyboardEvent) => {
          if (e.key === 'Escape') this.active.set(null);
        };
        document.addEventListener('keydown', onKey);
        document.body.style.overflow = 'hidden';
        onCleanup(() => {
          document.removeEventListener('keydown', onKey);
          document.body.style.overflow = '';
        });
      }
    });
  }
}
