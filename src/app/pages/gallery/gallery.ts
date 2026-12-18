import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { WordPressService } from '../../core/wordpress.service';
import { SeoService } from '../../core/seo.service';
import { GalleryMasonry } from '../../shared/gallery-masonry';

@Component({
  selector: 'app-gallery',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [GalleryMasonry],
  template: `
    <div class="mx-auto max-w-7xl px-4 pb-24 pt-32 sm:px-6 lg:px-8">
      <header class="mb-10 text-center">
        <p class="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">Gallery</p>
        <h1 class="mt-3 text-4xl font-black sm:text-5xl">
          Moments from <span class="text-gradient-red">Bankura</span>
        </h1>
        <p class="mt-3 text-sm text-white/60">
          Walks, runs and community events by BANKURA MORNING WALKERS GROUP.
        </p>
      </header>
      @if (gallery().length === 0) {
        <div class="glass mx-auto max-w-xl rounded-3xl p-10 text-center">
          <p class="text-lg font-semibold">No photos published yet</p>
          <p class="mt-2 text-sm text-white/60">
            Event photographs will appear here once the organisers upload them.
          </p>
        </div>
      } @else {
        <app-gallery-masonry [items]="gallery()" />
      }
    </div>
  `,
})
export class Gallery {
  private wp = inject(WordPressService);

  constructor() {
    inject(SeoService).setPage(
      'Gallery — MARATHON-2026',
      'Photo gallery of MARATHON-2026 and BANKURA MORNING WALKERS GROUP community events.',
    );
  }

  readonly gallery = toSignal(this.wp.getGallery(), { initialValue: [] });
}
