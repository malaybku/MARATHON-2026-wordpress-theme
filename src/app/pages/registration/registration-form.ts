import { ChangeDetectionStrategy, Component, computed, inject, input, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { toSignal } from '@angular/core/rxjs-interop';
import { LucideAngularModule } from 'lucide-angular';
import { RouterLink } from '@angular/router';

import { WordPressService } from '../../core/wordpress.service';
import {
  DEFAULT_DECLARATION_BENGALI,
  DEFAULT_GUARDIAN_CONSENT_BENGALI,
  EventSettings,
  RaceCategory,
  ageFromDob,
} from '../../core/models';
import { FileUpload } from './file-upload';
import { SignaturePad } from './signature-pad';

const MOBILE_PATTERN = /^[6-9]\d{9}$/;

const STEPS = [
  { title: 'Participant', fields: ['full_name', 'date_of_birth', 'gender', 'blood_group', 'government_id_number'] },
  {
    title: 'Contact',
    fields: [
      'mobile_number',
      'email',
      'emergency_contact_name',
      'emergency_relationship',
      'emergency_phone',
      'residential_address',
    ],
  },
  {
    title: 'Race',
    fields: ['race_category_id', 't_shirt_size', 'previous_timing_link'],
  },
  { title: 'Declaration', fields: ['health_declaration', 'declaration_accepted'] },
] as const;

@Component({
  selector: 'app-registration-form',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [ReactiveFormsModule, LucideAngularModule, RouterLink, FileUpload, SignaturePad],
  templateUrl: './registration-form.html',
})
export class RegistrationForm {
  private fb = inject(NonNullableFormBuilder);
  protected wp = inject(WordPressService);

  readonly categories = input.required<RaceCategory[]>();
  readonly settings = input<EventSettings | null>(null);

  readonly step = signal(0);
  readonly photo = signal<File | null>(null);
  readonly photoError = signal<string | undefined>(undefined);
  readonly signature = signal<string | null>(null);
  readonly guardianSignature = signal<string | null>(null);
  readonly ageProof = signal<File | null>(null);
  readonly guardianId = signal<File | null>(null);
  readonly minorDocError = signal<string | undefined>(undefined);
  readonly submitting = signal(false);
  readonly serverError = signal<string | null>(null);
  readonly result = signal<{ registration_id: string; receipt_url: string } | null>(null);

  readonly form = this.fb.group({
    full_name: ['', [Validators.required, Validators.minLength(3)]],
    bib_name: ['', Validators.maxLength(20)],
    date_of_birth: ['', Validators.required],
    gender: ['', Validators.required],
    blood_group: ['', Validators.required],
    government_id_number: ['', [Validators.required, Validators.minLength(4)]],
    mobile_number: ['', [Validators.required, Validators.pattern(MOBILE_PATTERN)]],
    email: ['', [Validators.required, Validators.email]],
    emergency_contact_name: ['', [Validators.required, Validators.minLength(3)]],
    emergency_relationship: ['', [Validators.required, Validators.minLength(2)]],
    emergency_phone: ['', [Validators.required, Validators.pattern(MOBILE_PATTERN)]],
    residential_address: ['', [Validators.required, Validators.minLength(10)]],
    medical_conditions: ['', Validators.maxLength(500)],
    allergy: [false],
    asthma: [false],
    regular_medication: ['', Validators.maxLength(300)],
    race_category_id: ['', Validators.required],
    t_shirt_size: ['', Validators.required],
    estimated_finish_time: [''],
    previous_timing_link: ['', Validators.pattern(/^https?:\/\/.+/)],
    running_club: ['', Validators.maxLength(120)],
    health_declaration: [false, Validators.requiredTrue],
    declaration_accepted: [false, Validators.requiredTrue],
    guardian_name: [''],
    guardian_relationship: [''],
    guardian_mobile: [''],
    guardian_id_number: [''],
    guardian_presence: [true],
  });

  private formValue = toSignal(this.form.valueChanges, { initialValue: this.form.getRawValue() });

  readonly age = computed(() => ageFromDob(String(this.formValue().date_of_birth ?? '')));
  readonly isMinor = computed(() => {
    const a = this.age();
    return a !== null && a < 18;
  });
  readonly selectedCategory = computed(() =>
    this.categories().find((c) => String(c.id) === this.formValue().race_category_id),
  );
  readonly minimumAge = computed(() => this.settings()?.event?.minimum_age ?? 0);
  readonly tshirtSizes = computed(
    () => this.settings()?.registration?.tshirt_sizes ?? ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
  );
  readonly declarationBn = computed(
    () => this.settings()?.form?.declaration_bengali ?? DEFAULT_DECLARATION_BENGALI,
  );
  readonly guardianConsentBn = computed(() =>
    (this.settings()?.form?.guardian_consent_bengali ?? DEFAULT_GUARDIAN_CONSENT_BENGALI).replace(
      '[ইভেন্টের নাম]',
      this.settings()?.event?.event_name ?? 'MARATHON-2026',
    ),
  );

  readonly genderOptions = ['Male', 'Female', 'Other'];
  readonly bpOptions = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'];
  protected readonly steps = STEPS;
  protected readonly inputCls =
    'h-11 w-full rounded-xl border border-white/15 bg-white/5 px-4 text-white placeholder:text-white/35 focus:border-marathon focus:outline-none';
  protected readonly selectCls =
    'h-11 w-full rounded-xl border border-white/15 bg-navy px-3 text-white focus:border-marathon focus:outline-none';

  protected err(field: string): string | null {
    const control = this.form.get(field);
    if (!control || !control.invalid || !control.touched) return null;
    if (control.errors?.['required']) return 'This field is required';
    if (control.errors?.['requiredTrue']) return 'This confirmation is required';
    if (control.errors?.['pattern']) {
      if (field === 'previous_timing_link') return 'Enter a valid URL starting with https://';
      return 'Enter a valid 10-digit Indian mobile number';
    }
    if (control.errors?.['email']) return 'Enter a valid email';
    if (control.errors?.['minlength'])
      return `Minimum ${control.errors['minlength'].requiredLength} characters`;
    if (control.errors?.['maxlength'])
      return `Maximum ${control.errors['maxlength'].requiredLength} characters`;
    return 'Invalid value';
  }

  protected next(): void {
    const fields = STEPS[this.step()].fields;
    let valid = true;
    for (const f of fields) {
      const control = this.form.get(f);
      control?.markAsTouched();
      if (control?.invalid) valid = false;
    }
    if (!valid) return;
    if (this.step() === 0) {
      if (!this.photo()) {
        this.photoError.set('Passport-size photograph is required');
        return;
      }
      const minAge = this.minimumAge();
      const age = this.age();
      if (minAge && age !== null && age < minAge) {
        this.serverError.set(
          `Minimum age for this event is ${minAge} years. Please contact the organisers.`,
        );
        return;
      }
    }
    this.serverError.set(null);
    this.step.update((s) => Math.min(s + 1, STEPS.length - 1));
  }

  protected back(): void {
    this.step.update((s) => Math.max(0, s - 1));
  }

  protected submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    if (!this.signature()) {
      this.serverError.set('Please provide your signature on the declaration step.');
      return;
    }
    if (this.isMinor()) {
      const guardian = this.form.getRawValue();
      if (
        guardian.guardian_name.trim().length < 3 ||
        guardian.guardian_relationship.trim().length < 2 ||
        !MOBILE_PATTERN.test(guardian.guardian_mobile) ||
        guardian.guardian_id_number.trim().length < 4
      ) {
        this.serverError.set(
          'Please complete all guardian consent fields for participants under 18.',
        );
        return;
      }
    }
    if (this.isMinor() && (!this.ageProof() || !this.guardianId())) {
      this.minorDocError.set(
        'Age proof and guardian ID uploads are mandatory for participants under 18.',
      );
      return;
    }
    this.minorDocError.set(undefined);
    this.submitting.set(true);
    this.serverError.set(null);

    const data = this.form.getRawValue();
    const minor = this.isMinor()
      ? {
          guardian_name: data.guardian_name,
          guardian_relationship: data.guardian_relationship,
          guardian_mobile: data.guardian_mobile,
          guardian_id_number: data.guardian_id_number,
          guardian_signature: this.guardianSignature(),
          guardian_presence: data.guardian_presence,
        }
      : null;

    const form = new FormData();
    form.append(
      'data',
      JSON.stringify({
        ...data,
        race_category_id: Number(data.race_category_id),
        age: this.age(),
        signature: this.signature(),
        minor,
        method: 'online',
      }),
    );
    if (this.photo()) form.append('photo', this.photo()!);
    if (this.isMinor() && this.ageProof()) form.append('age_proof', this.ageProof()!);
    if (this.isMinor() && this.guardianId()) form.append('guardian_id', this.guardianId()!);

    this.wp.submitRegistration(form).subscribe({
      next: (res) => {
        this.result.set({
          registration_id: res.registration_id ?? '',
          receipt_url: res.receipt_url ?? '',
        });
        this.submitting.set(false);
        window.scrollTo({ top: 0, behavior: 'smooth' });
      },
      error: (err: Error) => {
        this.serverError.set(err.message);
        this.submitting.set(false);
      },
    });
  }
}
