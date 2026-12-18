import {
  AfterViewInit,
  ChangeDetectionStrategy,
  Component,
  ElementRef,
  inject,
  input,
  model,
  signal,
  viewChild,
} from '@angular/core';
import { LucideAngularModule } from 'lucide-angular';

@Component({
  selector: 'app-signature-pad',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [LucideAngularModule],
  template: `
    <div>
      <label class="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-white/85">
        <i-lucide name="pen-line" [size]="16" class="text-nature" /> {{ label() }}
      </label>
      <div class="relative overflow-hidden rounded-xl border border-white/15 bg-white">
        <canvas
          #canvas
          class="block h-36 w-full touch-none"
          (pointerdown)="start($event)"
          (pointermove)="move($event)"
          (pointerup)="end($event)"
          (pointerleave)="end($event)"
        ></canvas>
        @if (empty()) {
          <span
            class="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-navy/40"
          >
            Sign here
          </span>
        }
      </div>
      <button
        type="button"
        (click)="clear()"
        class="mt-2 inline-flex items-center gap-1.5 text-xs text-white/50 hover:text-white"
      >
        <i-lucide name="eraser" [size]="14" /> Clear
      </button>
    </div>
  `,
})
export class SignaturePad implements AfterViewInit {
  readonly label = input.required<string>();
  readonly value = model<string | null>(null);

  private canvasRef = viewChild.required<ElementRef<HTMLCanvasElement>>('canvas');
  private drawing = false;
  protected readonly empty = signal(true);

  constructor() {}

  ngAfterViewInit(): void {
    const canvas = this.canvasRef().nativeElement;
    const ratio = window.devicePixelRatio || 1;
    const rect = canvas.getBoundingClientRect();
    canvas.width = rect.width * ratio;
    canvas.height = rect.height * ratio;
    canvas.getContext('2d')?.scale(ratio, ratio);
  }

  private pos(event: PointerEvent): { x: number; y: number } {
    const rect = (event.target as HTMLCanvasElement).getBoundingClientRect();
    return { x: event.clientX - rect.left, y: event.clientY - rect.top };
  }

  start(event: PointerEvent): void {
    const ctx = this.ctx(event);
    if (!ctx) return;
    this.drawing = true;
    const { x, y } = this.pos(event);
    ctx.beginPath();
    ctx.moveTo(x, y);
    (event.target as HTMLCanvasElement).setPointerCapture(event.pointerId);
  }

  move(event: PointerEvent): void {
    if (!this.drawing) return;
    const ctx = this.ctx(event);
    if (!ctx) return;
    const { x, y } = this.pos(event);
    ctx.strokeStyle = '#101828';
    ctx.lineWidth = 2.2;
    ctx.lineCap = 'round';
    ctx.lineTo(x, y);
    ctx.stroke();
    if (this.empty()) this.empty.set(false);
  }

  end(event: PointerEvent): void {
    this.drawing = false;
    if (!this.empty()) {
      this.value.set((event.target as HTMLCanvasElement).toDataURL('image/png'));
    }
  }

  clear(): void {
    const canvas = this.canvasRef().nativeElement;
    const ctx = canvas.getContext('2d');
    if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
    this.empty.set(true);
    this.value.set(null);
  }

  private ctx(event: PointerEvent): CanvasRenderingContext2D | null {
    return (event.target as HTMLCanvasElement).getContext('2d');
  }
}
