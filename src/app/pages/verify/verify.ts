import { ChangeDetectionStrategy, Component, DestroyRef, inject, signal } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { LucideAngularModule } from 'lucide-angular';
import { WordPressService } from '../../core/wordpress.service';
import { SeoService } from '../../core/seo.service';
import { VerifyResult } from '../../core/models';

@Component({
  selector: 'app-verify',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule],
  template: `
    <div class="mx-auto max-w-xl px-4 pb-24 pt-32 sm:px-6">
      <header class="mb-10 text-center">
        <p class="text-xs font-bold uppercase tracking-[0.3em] text-marathon-light">
          Verification
        </p>
        <h1 class="mt-3 text-4xl font-black">Verify Registration</h1>
        <p class="mt-3 text-sm text-white/60">
          Enter a Registration ID (e.g. BMWM26-00001) to confirm it is genuine.
        </p>
      </header>

      <form (submit)="onSubmit($event)" class="glass flex gap-3 rounded-2xl p-4">
        <input
          type="text"
          [value]="value()"
          (input)="value.set($any($event.target).value.toUpperCase())"
          placeholder="BMWM26-00001"
          aria-label="Registration ID"
          class="font-mono h-11 w-full rounded-xl border border-white/15 bg-white/5 px-4 text-white placeholder:text-white/35 focus:border-marathon focus:outline-none"
        />
        <button
          type="submit"
          [disabled]="loading()"
          class="inline-flex h-11 shrink-0 items-center gap-2 rounded-xl bg-marathon px-5 text-sm font-bold transition hover:bg-marathon-dark disabled:opacity-60"
        >
          <i-lucide name="search" [size]="16" /> Verify
        </button>
      </form>

      @if (error(); as err) {
        <p class="mt-6 rounded-xl bg-marathon/15 px-4 py-3 text-sm text-marathon-light">{{ err }}</p>
      }

      @if (result(); as r) {
        <div
          class="mt-8 rounded-3xl p-8 text-center"
          [class]="r.valid ? 'glass border-nature/40' : 'glass border-marathon/40'"
        >
          @if (r.valid) {
            <i-lucide name="shield-check" [size]="48" class="mx-auto text-nature" />
            <p class="mt-3 text-lg font-bold">Valid Registration</p>
            <p class="font-mono text-xl font-bold">{{ r.registration_id }}</p>
            <dl class="mt-6 space-y-2 text-sm">
              @if (r.bib_number) {
                <div class="flex justify-between border-b border-white/10 pb-2">
                  <dt class="text-white/50">BIB Number</dt>
                  <dd class="font-bold">{{ r.bib_number }}</dd>
                </div>
              }
              <div class="flex justify-between border-b border-white/10 pb-2">
                <dt class="text-white/50">Participant</dt>
                <dd>{{ r.participant_name || '—' }}</dd>
              </div>
              <div class="flex justify-between border-b border-white/10 pb-2">
                <dt class="text-white/50">Race Category</dt>
                <dd>{{ r.race_category || '—' }}</dd>
              </div>
              <div class="flex justify-between border-b border-white/10 pb-2">
                <dt class="text-white/50">Event</dt>
                <dd>{{ r.event_name }}</dd>
              </div>
              <div class="flex justify-between border-b border-white/10 pb-2">
                <dt class="text-white/50">Event Date</dt>
                <dd>{{ r.event_date }}</dd>
              </div>
              <div class="flex justify-between pt-1">
                <dt class="text-white/50">Status</dt>
                <dd class="flex gap-2">
                  <span
                    class="rounded-full px-3 py-0.5 text-xs font-semibold"
                    [class]="statusTone(r.registration_status)"
                  >
                    {{ r.registration_status }}
                  </span>
                  @if (r.payment_status) {
                    <span
                      class="rounded-full px-3 py-0.5 text-xs font-semibold"
                      [class]="
                        r.payment_status === 'completed'
                          ? 'bg-nature/15 text-nature'
                          : 'bg-amber-400/15 text-amber-300'
                      "
                    >
                      payment: {{ r.payment_status }}
                    </span>
                  }
                </dd>
              </div>
            </dl>
          } @else {
            <i-lucide name="shield-x" [size]="48" class="mx-auto text-marathon-light" />
            <p class="mt-3 text-lg font-bold">Registration not found</p>
            <p class="mt-1 text-sm text-white/60">
              No registration exists with ID
              <span class="font-mono">{{ r.registration_id }}</span
              >. Please check and try again.
            </p>
          }
        </div>
      }
    </div>
  `,
})
export class Verify {
  private wp = inject(WordPressService);
  private route = inject(ActivatedRoute);

  readonly value = signal('');
  readonly loading = signal(false);
  readonly result = signal<VerifyResult | null>(null);
  readonly error = signal<string | null>(null);

  constructor() {
    inject(SeoService).setPage(
      'Verify Registration — MARATHON-2026',
      'Verify that a MARATHON-2026 registration ID is genuine.',
    );
    this.route.paramMap.pipe(takeUntilDestroyed()).subscribe((params) => {
      const id = params.get('registrationId');
      if (id) {
        this.value.set(id.toUpperCase());
        this.verify();
      }
    });
  }

  onSubmit(event: Event): void {
    event.preventDefault();
    this.verify();
  }

  verify(): void {
    const id = this.value().trim();
    if (!id) return;
    this.loading.set(true);
    this.error.set(null);
    this.result.set(null);
    this.wp.verify(id).subscribe({
      next: (r) => {
        this.result.set(r);
        this.loading.set(false);
      },
      error: (err: Error) => {
        this.error.set(err.message);
        this.loading.set(false);
      },
    });
  }

  protected statusTone(status: string): string {
    if (status === 'approved') return 'bg-nature/15 text-nature';
    if (status === 'rejected') return 'bg-marathon/15 text-marathon-light';
    return 'bg-amber-400/15 text-amber-300';
  }
}
