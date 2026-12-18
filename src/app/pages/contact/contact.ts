import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { LucideAngularModule } from 'lucide-angular';
import { WordPressService } from '../../core/wordpress.service';
import { SeoService } from '../../core/seo.service';

@Component({
  selector: 'app-contact',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule],
  template: `
    <div class="mx-auto max-w-4xl px-4 pb-24 pt-32 sm:px-6">
      <header class="mb-10 text-center">
        <p class="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">Contact</p>
        <h1 class="mt-3 text-4xl font-black sm:text-5xl">Get in Touch</h1>
        <p class="bengali mt-3 text-white/60">
          যেকোনো প্রশ্ন থাকলে আয়োজক কমিটির সঙ্গে যোগাযোগ করুন।
        </p>
      </header>
      <div class="grid gap-5 sm:grid-cols-2">
        @if (contact()?.email) {
          <a
            [href]="'mailto:' + contact()!.email"
            class="glass flex items-center gap-4 rounded-2xl p-6 transition hover:bg-white/10"
          >
            <i-lucide name="mail" [size]="32" class="text-marathon" />
            <span>
              <span class="block text-xs uppercase tracking-wider text-white/50">Email</span>
              <span class="font-semibold">{{ contact()!.email }}</span>
            </span>
          </a>
        }
        @if (contact()?.phone) {
          <a
            [href]="'tel:' + contact()!.phone"
            class="glass flex items-center gap-4 rounded-2xl p-6 transition hover:bg-white/10"
          >
            <i-lucide name="phone" [size]="32" class="text-marathon" />
            <span>
              <span class="block text-xs uppercase tracking-wider text-white/50">Phone</span>
              <span class="font-semibold">{{ contact()!.phone }}</span>
            </span>
          </a>
        }
        @if (contact()?.whatsapp) {
          <a
            [href]="'https://wa.me/' + contact()!.whatsapp.replace(/\\D/g, '')"
            target="_blank"
            rel="noreferrer"
            class="glass flex items-center gap-4 rounded-2xl p-6 transition hover:bg-white/10"
          >
            <i-lucide name="message-circle" [size]="32" class="text-nature" />
            <span>
              <span class="block text-xs uppercase tracking-wider text-white/50">WhatsApp</span>
              <span class="font-semibold">{{ contact()!.whatsapp }}</span>
            </span>
          </a>
        }
        @if (contact()?.address) {
          <div class="glass flex items-center gap-4 rounded-2xl p-6">
            <i-lucide name="map-pin" [size]="32" class="text-marathon" />
            <span>
              <span class="block text-xs uppercase tracking-wider text-white/50">Address</span>
              <span class="font-semibold">{{ contact()!.address }}</span>
            </span>
          </div>
        }
      </div>

      <div class="glass mt-10 rounded-3xl p-8 text-center">
        <h2 class="text-lg font-bold">BANKURA MORNING WALKERS GROUP</h2>
        <p class="bengali mt-2 text-sm text-white/60">
          প্রতিদিন সকালের হাঁটা থেকে শুরু — আজ পূর্ণ ম্যারাথন আয়োজনের পথে। আমাদের সঙ্গে যুক্ত হোন।
        </p>
      </div>
    </div>
  `,
})
export class Contact {
  private wp = inject(WordPressService);

  constructor() {
    inject(SeoService).setPage(
      'Contact — MARATHON-2026',
      'Contact the MARATHON-2026 organising team, BANKURA MORNING WALKERS GROUP.',
    );
  }

  readonly settings = toSignal(this.wp.getSettings(), { initialValue: null });
  readonly contact = () => this.settings()?.contact ?? null;
}
