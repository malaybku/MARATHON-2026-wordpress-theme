import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LucideAngularModule } from 'lucide-angular';
import { EventSettings } from '../core/models';

@Component({
  selector: 'app-footer',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [RouterLink, LucideAngularModule],
  template: `
    <footer class="border-t border-white/10 bg-navy-soft/60">
      <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-3 lg:px-8">
        <div>
          <p class="text-lg font-extrabold">
            MARATHON<span class="text-marathon">-2026</span>
          </p>
          <p class="mt-1 text-xs uppercase tracking-[0.2em] text-white/50">
            {{ settings()?.branding?.organizer_name ?? 'BANKURA MORNING WALKERS GROUP' }}
          </p>
          <p class="bengali mt-4 text-sm text-white/70">
            {{ settings()?.branding?.tagline ?? 'Run for Fitness. Run for Unity. Run for Bankura.' }}
          </p>
        </div>
        <div>
          <p class="text-sm font-bold uppercase tracking-wider text-white/70">Quick Links</p>
          <ul class="mt-4 space-y-2 text-sm text-white/60">
            <li><a routerLink="/about" class="hover:text-white">About Marathon</a></li>
            <li><a routerLink="/route" class="hover:text-white">Marathon Route</a></li>
            <li><a routerLink="/registration" class="hover:text-white">Registration</a></li>
            <li><a routerLink="/gallery" class="hover:text-white">Gallery</a></li>
            <li><a routerLink="/verify" class="hover:text-white">Verify Registration</a></li>
            <li><a routerLink="/contact" class="hover:text-white">Contact</a></li>
          </ul>
        </div>
        <div>
          <p class="text-sm font-bold uppercase tracking-wider text-white/70">Contact</p>
          <ul class="mt-4 space-y-3 text-sm text-white/60">
            @if (settings()?.contact?.email) {
              <li class="flex items-center gap-2">
                <i-lucide name="mail" [size]="16" class="text-marathon" />
                {{ settings()!.contact.email }}
              </li>
            }
            @if (settings()?.contact?.phone) {
              <li class="flex items-center gap-2">
                <i-lucide name="phone" [size]="16" class="text-marathon" />
                {{ settings()!.contact.phone }}
              </li>
            }
            @if (settings()?.contact?.address) {
              <li class="flex items-start gap-2">
                <i-lucide name="map-pin" [size]="16" class="mt-0.5 text-marathon" />
                <span>{{ settings()!.contact.address }}</span>
              </li>
            }
          </ul>
        </div>
      </div>
      <div class="border-t border-white/5 py-5 text-center text-xs text-white/40">
        © {{ year }} BANKURA MORNING WALKERS GROUP · MARATHON-2026. All rights reserved.
      </div>
    </footer>
  `,
})
export class Footer {
  readonly settings = input<EventSettings | null>(null);
  readonly year = new Date().getFullYear();
}
