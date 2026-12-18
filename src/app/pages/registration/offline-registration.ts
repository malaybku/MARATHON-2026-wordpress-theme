import { ChangeDetectionStrategy, Component, inject, input, signal } from '@angular/core';
import { LucideAngularModule } from 'lucide-angular';

import { WordPressService } from '../../core/wordpress.service';
import { EventSettings, RaceCategory } from '../../core/models';
import { FileUpload } from './file-upload';

@Component({
  selector: 'app-offline-registration',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule, FileUpload],
  template: `
    @if (registrationId(); as id) {
      <div class="glass mx-auto max-w-xl rounded-3xl p-10 text-center">
        <i-lucide name="party-popper" [size]="48" class="mx-auto text-nature" />
        <h3 class="mt-4 text-xl font-extrabold">Form Received</h3>
        <p class="mt-2 text-sm text-white/65">
          Our team will verify your scanned form and confirm your registration.
        </p>
        <p class="mt-5 rounded-2xl bg-white/10 py-4 font-mono text-xl font-bold tracking-wider">
          {{ id }}
        </p>
      </div>
    } @else {
      <div class="grid gap-8 lg:grid-cols-2">
        <div class="glass rounded-3xl p-8">
          <h3 class="text-lg font-bold">Step 1 — Download the Form</h3>
          <p class="bengali mt-2 text-sm text-white/60">
            অফিসিয়াল বাংলা রেজিস্ট্রেশন ফর্ম ডাউনলোড করুন, প্রিন্ট করে পূরণ করুন, সই করুন এবং স্ক্যান করুন।
          </p>
          <div class="mt-5 flex flex-wrap gap-3">
            <a
              [href]="wp.downloadFormUrl('docx')"
              class="inline-flex items-center gap-2 rounded-full bg-white/90 px-5 py-2.5 text-sm font-bold text-navy transition hover:bg-white"
            >
              <i-lucide name="download" [size]="16" /> DOWNLOAD DOCX
            </a>
            <a
              [href]="wp.downloadFormUrl('pdf')"
              target="_blank"
              rel="noreferrer"
              class="inline-flex items-center gap-2 rounded-full border border-white/25 px-5 py-2.5 text-sm font-bold transition hover:bg-white/10"
            >
              <i-lucide name="download" [size]="16" /> DOWNLOAD PDF
            </a>
            <a
              [href]="wp.downloadFormUrl('html')"
              target="_blank"
              rel="noreferrer"
              class="inline-flex items-center gap-2 rounded-full border border-white/25 px-5 py-2.5 text-sm font-bold transition hover:bg-white/10"
            >
              PRINTABLE FORM
            </a>
          </div>
          <p class="mt-6 text-xs text-white/40">
            Supported upload formats: PDF, JPG, JPEG, PNG · max 10 MB
          </p>
        </div>

        <form (submit)="submit($event)" class="glass rounded-3xl p-8">
          <h3 class="text-lg font-bold">
            <span class="inline-flex items-center gap-2">
              <i-lucide name="file-up" [size]="20" class="text-marathon" />
              Step 2 — Upload Scanned Form
            </span>
          </h3>
          <div class="mt-5 grid gap-4">
            <div>
              <label for="off_name" class="mb-1.5 block text-sm font-medium text-white/85">
                Full Name *
              </label>
              <input
                id="off_name"
                type="text"
                [value]="name()"
                (input)="name.set($any($event.target).value)"
                class="h-11 w-full rounded-xl border border-white/15 bg-white/5 px-4 text-white placeholder:text-white/35 focus:border-marathon focus:outline-none"
              />
            </div>
            <div>
              <label for="off_mobile" class="mb-1.5 block text-sm font-medium text-white/85">
                WhatsApp Mobile Number *
              </label>
              <input
                id="off_mobile"
                type="tel"
                inputmode="numeric"
                [value]="mobile()"
                (input)="mobile.set($any($event.target).value)"
                class="h-11 w-full rounded-xl border border-white/15 bg-white/5 px-4 text-white placeholder:text-white/35 focus:border-marathon focus:outline-none"
              />
            </div>
            <div>
              <label for="off_category" class="mb-1.5 block text-sm font-medium text-white/85">
                Race Category *
              </label>
              <select
                id="off_category"
                [value]="categoryId()"
                (change)="categoryId.set($any($event.target).value)"
                class="h-11 w-full rounded-xl border border-white/15 bg-navy px-3 text-white focus:border-marathon focus:outline-none"
              >
                <option value="">Select…</option>
                @for (c of activeCategories(); track c.id) {
                  <option [value]="c.id">{{ c.name }} ({{ c.distance_km }} km) — ₹{{ c.fee }}</option>
                }
              </select>
            </div>
            <app-file-upload
              label="Scanned Registration Form *"
              accept="application/pdf,image/jpeg,image/png"
              [maxSizeMb]="10"
              hint="PDF, JPG or PNG of the filled and signed form"
              [(file)]="file"
            />
            @if (error(); as e) {
              <p class="rounded-xl bg-marathon/15 px-4 py-3 text-sm text-marathon-light">{{ e }}</p>
            }
            <button
              type="submit"
              [disabled]="submitting()"
              class="inline-flex h-12 items-center justify-center rounded-full bg-marathon text-sm font-bold shadow-glow-red transition hover:bg-marathon-dark disabled:opacity-60"
            >
              {{ submitting() ? 'Submitting…' : 'SUBMIT SCANNED FORM' }}
            </button>
          </div>
        </form>
      </div>
    }
  `,
})
export class OfflineRegistration {
  protected wp = inject(WordPressService);

  readonly categories = input.required<RaceCategory[]>();
  readonly settings = input<EventSettings | null>(null);

  readonly name = signal('');
  readonly mobile = signal('');
  readonly categoryId = signal('');
  readonly file = signal<File | null>(null);
  readonly submitting = signal(false);
  readonly error = signal<string | null>(null);
  readonly registrationId = signal<string | null>(null);

  readonly activeCategories = () => this.categories().filter((c) => c.is_active);

  submit(event: Event): void {
    event.preventDefault();
    this.error.set(null);
    if (!this.name().trim() || !/^[6-9]\d{9}$/.test(this.mobile()) || !this.categoryId()) {
      this.error.set('Please fill your name, a valid mobile number and race category.');
      return;
    }
    if (!this.file()) {
      this.error.set('Please attach the scanned registration form.');
      return;
    }
    this.submitting.set(true);
    const form = new FormData();
    form.append(
      'data',
      JSON.stringify({
        method: 'offline',
        full_name: this.name(),
        mobile_number: this.mobile(),
        race_category_id: Number(this.categoryId()),
      }),
    );
    form.append('scanned_form', this.file()!);
    this.wp.submitRegistration(form).subscribe({
      next: (res) => {
        this.registrationId.set(res.registration_id ?? null);
        this.submitting.set(false);
      },
      error: (err: Error) => {
        this.error.set(err.message);
        this.submitting.set(false);
      },
    });
  }
}
