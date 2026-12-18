import { ChangeDetectionStrategy, Component, DestroyRef, Input, computed, inject, signal } from '@angular/core';
import { LucideAngularModule } from 'lucide-angular';

function pad(n: number): string {
  return String(Math.max(0, n)).padStart(2, '0');
}

@Component({
  selector: 'app-countdown',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule],
  template: `
    <section id="countdown" class="relative py-20">
      <div class="mx-auto max-w-5xl px-4 text-center sm:px-6">
        <p class="text-xs font-bold uppercase tracking-[0.3em] text-nature">
          {{ reached() ? 'The race is on!' : 'Race begins in' }}
        </p>
        <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4 sm:gap-6">
          @for (u of units(); track u.label) {
            <div class="glass rounded-3xl px-4 py-8">
              <div class="text-5xl font-black tabular-nums tracking-tight sm:text-6xl">
                {{ pad(u.value) }}
              </div>
              <div class="mt-2 text-xs font-semibold uppercase tracking-[0.25em] text-white/55">
                {{ u.label }}
              </div>
            </div>
          }
        </div>
      </div>
    </section>
  `,
})
export class Countdown {
  @Input({ required: true }) set eventDate(value: string | null) {
    this.target =
      value && !Number.isNaN(new Date(value.replace(' ', 'T')).getTime())
        ? new Date(value.replace(' ', 'T')).getTime()
        : null;
    this.tick();
  }

  private target: number | null = null;
  private now = signal(Date.now());
  private timer: ReturnType<typeof setInterval> | null = null;

  readonly reached = computed(() => {
    const t = this.target;
    return t === null || t - this.now() <= 0;
  });

  readonly units = computed(() => {
    const t = this.target;
    const diff = t === null ? 0 : t - this.now();
    return [
      { label: 'Days', value: Math.floor(diff / 86_400_000) },
      { label: 'Hours', value: Math.floor(diff / 3_600_000) % 24 },
      { label: 'Minutes', value: Math.floor(diff / 60_000) % 60 },
      { label: 'Seconds', value: Math.floor(diff / 1_000) % 60 },
    ];
  });

  constructor() {
    inject(DestroyRef).onDestroy(() => {
      if (this.timer) clearInterval(this.timer);
    });
    this.timer = setInterval(() => this.tick(), 1000);
  }

  protected pad(n: number): string {
    return pad(n);
  }

  private tick(): void {
    this.now.set(Date.now());
  }
}
