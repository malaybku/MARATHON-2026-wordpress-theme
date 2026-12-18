import { ChangeDetectionStrategy, Component, HostListener, input, signal } from '@angular/core';
import { RouterLink, RouterLinkActive } from '@angular/router';
import { LucideAngularModule } from 'lucide-angular';

const links = [
  { href: '/', label: 'Home', exact: true },
  { href: '/about', label: 'About Marathon', exact: false },
  { href: '/route', label: 'Marathon Route', exact: false },
  { href: '/registration', label: 'Registration', exact: false },
  { href: '/gallery', label: 'Gallery', exact: false },
  { href: '/contact', label: 'Contact', exact: false },
];

@Component({
  selector: 'app-navbar',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [RouterLink, RouterLinkActive, LucideAngularModule],
  template: `
    <header
      class="fixed inset-x-0 top-0 z-50 transition-all duration-300"
      [class]="
        scrolled()
          ? 'border-b border-white/10 bg-navy/85 shadow-lg shadow-black/30 backdrop-blur-xl'
          : 'bg-transparent'
      "
    >
      <nav class="mx-auto flex h-18 max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
        <a routerLink="/" class="flex items-center gap-3">
          @if (logoUrl()) {
            <img
              [src]="logoUrl()"
              alt="BANKURA MORNING WALKERS GROUP"
              class="h-12 w-auto rounded-lg bg-white/95 object-contain p-0.5"
            />
          }
          <span class="hidden leading-tight sm:block">
            <span class="block text-sm font-extrabold tracking-wide">MARATHON-2026</span>
            <span class="block text-[10px] font-medium uppercase tracking-[0.18em] text-white/60">
              Bankura Morning Walkers Group
            </span>
          </span>
        </a>

        <div class="hidden items-center gap-1 lg:flex">
          @for (link of links; track link.href) {
            <a
              [routerLink]="link.href"
              routerLinkActive="bg-white/10 text-white"
              [routerLinkActiveOptions]="{ exact: link.exact }"
              class="rounded-full px-4 py-2 text-sm font-medium text-white/70 transition-colors hover:bg-white/5 hover:text-white"
            >
              {{ link.label }}
            </a>
          }
          <a
            routerLink="/verify"
            class="ml-2 flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium text-white/70 transition-colors hover:bg-white/5 hover:text-white"
          >
            <i-lucide name="log-in" [size]="16" /> Verify
          </a>
          <a
            routerLink="/registration"
            class="ml-1 animate-pulse rounded-full bg-marathon px-5 py-2.5 text-sm font-bold text-white shadow-glow-red transition hover:bg-marathon-dark"
          >
            REGISTER NOW
          </a>
        </div>

        <button
          type="button"
          aria-label="Toggle menu"
          class="rounded-full p-2 text-white lg:hidden"
          (click)="open.set(!open())"
        >
          @if (open()) {
            <i-lucide name="x" [size]="24" />
          } @else {
            <i-lucide name="menu" [size]="24" />
          }
        </button>
      </nav>

      @if (open()) {
        <div class="overflow-hidden border-t border-white/10 bg-navy/95 backdrop-blur-xl lg:hidden">
          <div class="flex flex-col gap-1 px-4 py-4">
            @for (link of links; track link.href) {
              <a
                [routerLink]="link.href"
                (click)="open.set(false)"
                class="rounded-xl px-4 py-3 text-sm font-medium text-white/80 hover:bg-white/5"
              >
                {{ link.label }}
              </a>
            }
            <a
              routerLink="/verify"
              (click)="open.set(false)"
              class="rounded-xl px-4 py-3 text-sm font-medium text-white/80 hover:bg-white/5"
            >
              Verify Registration
            </a>
            <a
              routerLink="/registration"
              (click)="open.set(false)"
              class="mt-1 rounded-full bg-marathon px-5 py-3 text-center text-sm font-bold text-white"
            >
              REGISTER NOW
            </a>
          </div>
        </div>
      }
    </header>
  `,
})
export class Navbar {
  readonly links = links;
  readonly scrolled = signal(false);
  readonly open = signal(false);
  readonly logoUrl = input<string>('');

  @HostListener('window:scroll')
  onScroll(): void {
    this.scrolled.set(window.scrollY > 24);
  }
}
