import { Component, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { toSignal } from '@angular/core/rxjs-interop';

import { Navbar } from './layout/navbar';
import { Footer } from './layout/footer';
import { WordPressService } from './core/wordpress.service';
import { EventSettings } from './core/models';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, Navbar, Footer],
  template: `
    <app-navbar [logoUrl]="settings()?.branding?.logo_url ?? ''" />
    <main class="flex min-h-screen flex-col">
      <router-outlet />
    </main>
    <app-footer [settings]="settings()" />
  `,
})
export class App {
  private wp = inject(WordPressService);
  readonly settings = toSignal(this.wp.getSettings(), {
    initialValue: null as EventSettings | null,
  });
}
