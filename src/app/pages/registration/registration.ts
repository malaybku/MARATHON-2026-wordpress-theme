import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { LucideAngularModule } from 'lucide-angular';

import { WordPressService } from '../../core/wordpress.service';
import { SeoService } from '../../core/seo.service';
import { RegistrationForm } from './registration-form';
import { OfflineRegistration } from './offline-registration';

@Component({
  selector: 'app-registration',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule, RegistrationForm, OfflineRegistration],
  template: `
    <div class="mx-auto max-w-6xl px-4 pb-24 pt-32 sm:px-6 lg:px-8">
      <header class="mb-10 text-center">
        <p class="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          Registration
        </p>
        <h1 class="mt-3 text-4xl font-black sm:text-5xl">
          Join <span class="text-gradient-red">MARATHON-2026</span>
        </h1>
        <p class="mt-3 text-sm text-white/60">
          Registration ID &amp; receipt are issued instantly. BIB numbers are assigned after
          approval.
        </p>
      </header>

      @if (closed()) {
        <div class="glass mx-auto max-w-xl rounded-3xl p-10 text-center">
          <p class="text-lg font-bold">Registration is closed</p>
          <p class="mt-2 text-sm text-white/60">
            The registration window closed on {{ settings()?.event?.registration_close }}.
          </p>
        </div>
      } @else {
        @if (onlineEnabled() && offlineEnabled()) {
          <div class="mx-auto mb-8 flex w-fit rounded-full bg-white/10 p-1">
            <button
              type="button"
              (click)="tab.set('online')"
              class="rounded-full px-6 py-2.5 text-sm font-bold transition"
              [class]="tab() === 'online' ? 'bg-marathon text-white' : 'text-white/60 hover:text-white'"
            >
              Register Online
            </button>
            <button
              type="button"
              (click)="tab.set('offline')"
              class="rounded-full px-6 py-2.5 text-sm font-bold transition"
              [class]="tab() === 'offline' ? 'bg-marathon text-white' : 'text-white/60 hover:text-white'"
            >
              Upload Scanned Form
            </button>
          </div>
        }

        @switch (tab()) {
          @case ('online') {
            <app-registration-form [categories]="categories()" [settings]="settings()" />
          }
          @case ('offline') {
            <app-offline-registration [categories]="categories()" [settings]="settings()" />
          }
        }
      }
    </div>
  `,
})
export class Registration {
  private wp = inject(WordPressService);

  readonly tab = signal<'online' | 'offline'>('online');
  readonly settings = toSignal(this.wp.getSettings(), { initialValue: null });
  readonly categories = toSignal(this.wp.getCategories(), { initialValue: [] });

  readonly onlineEnabled = computed(() => this.settings()?.registration?.online_enabled ?? true);
  readonly offlineEnabled = computed(
    () => this.settings()?.registration?.offline_form_enabled ?? true,
  );
  readonly closed = computed(() => {
    const raw = this.settings()?.event?.registration_close;
    if (!raw) return false;
    const close = new Date(raw.replace(' ', 'T'));
    return !Number.isNaN(close.getTime()) && close.getTime() < Date.now();
  });

  constructor() {
    inject(SeoService).setPage(
      'Registration — MARATHON-2026',
      'Register for MARATHON-2026 online or download the official Bengali registration form, fill, sign, scan and upload.',
    );
  }
}
