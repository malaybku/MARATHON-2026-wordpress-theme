import { ChangeDetectionStrategy, Component, computed, input, model } from '@angular/core';
import { LucideAngularModule } from 'lucide-angular';

@Component({
  selector: 'app-file-upload',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule],
  template: `
    <div>
      <span class="mb-1.5 block text-sm font-medium text-white/85">{{ label() }}</span>
      @if (file(); as f) {
        <div class="flex items-center gap-3 rounded-xl border border-nature/40 bg-nature/10 p-3">
          @if (previewUrl(); as url) {
            <img [src]="url" [alt]="f.name" class="h-11 w-11 rounded-lg object-cover" />
          } @else {
            <i-lucide name="file-text" [size]="32" class="text-nature" />
          }
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium">{{ f.name }}</p>
            <p class="text-xs text-white/50">{{ (f.size / 1024).toFixed(0) }} KB</p>
          </div>
          <button
            type="button"
            [attr.aria-label]="'Remove ' + label()"
            (click)="clear()"
            class="rounded-full p-1.5 text-white/60 hover:bg-white/10 hover:text-white"
          >
            <i-lucide name="x" [size]="16" />
          </button>
        </div>
      } @else {
        <button
          type="button"
          (click)="input.click()"
          class="flex w-full flex-col items-center gap-2 rounded-xl border-2 border-dashed p-6 text-center transition-colors hover:bg-white/5"
          [class]="error() ? 'border-marathon/70' : 'border-white/20'"
        >
          <i-lucide name="upload-cloud" [size]="28" class="text-white/60" />
          <span class="text-sm text-white/70">Click to upload</span>
          @if (hint(); as h) {
            <span class="text-xs text-white/40">{{ h }}</span>
          }
        </button>
      }
      @if (error(); as e) {
        <p class="mt-1.5 text-xs text-marathon-light">{{ e }}</p>
      }
      <input
        #input
        type="file"
        class="hidden"
        [accept]="accept()"
        (change)="onFile($any($event.target).files?.[0] ?? null)"
      />
    </div>
  `,
})
export class FileUpload {
  readonly label = input.required<string>();
  readonly accept = input('image/jpeg,image/png,application/pdf');
  readonly maxSizeMb = input(5);
  readonly hint = input<string | undefined>(undefined);
  readonly error = input<string | undefined>(undefined);
  readonly file = model<File | null>(null);

  protected readonly previewUrl = computed(() => {
    const f = this.file();
    return f && f.type.startsWith('image/') ? URL.createObjectURL(f) : null;
  });

  protected onFile(file: File | null): void {
    if (file && file.size > this.maxSizeMb() * 1024 * 1024) {
      this.file.set(null);
      return;
    }
    this.file.set(file);
  }

  protected clear(): void {
    this.file.set(null);
  }
}
