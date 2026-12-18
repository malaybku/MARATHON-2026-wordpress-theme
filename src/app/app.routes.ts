import { Routes } from '@angular/router';

export const routes: Routes = [
  {
    path: '',
    loadComponent: () => import('./pages/home/home').then((m) => m.Home),
    title: 'MARATHON-2026 — Bankura Morning Walkers Group',
  },
  {
    path: 'about',
    loadComponent: () => import('./pages/about/about').then((m) => m.About),
    title: 'About Marathon — MARATHON-2026',
  },
  {
    path: 'route',
    loadComponent: () => import('./pages/route-page/route-page').then((m) => m.RoutePage),
    title: 'Marathon Route — MARATHON-2026',
  },
  {
    path: 'registration',
    loadComponent: () =>
      import('./pages/registration/registration').then((m) => m.Registration),
    title: 'Registration — MARATHON-2026',
  },
  {
    path: 'gallery',
    loadComponent: () => import('./pages/gallery/gallery').then((m) => m.Gallery),
    title: 'Gallery — MARATHON-2026',
  },
  {
    path: 'contact',
    loadComponent: () => import('./pages/contact/contact').then((m) => m.Contact),
    title: 'Contact — MARATHON-2026',
  },
  {
    path: 'verify',
    loadComponent: () => import('./pages/verify/verify').then((m) => m.Verify),
    title: 'Verify Registration — MARATHON-2026',
  },
  {
    path: 'verify/:registrationId',
    loadComponent: () => import('./pages/verify/verify').then((m) => m.Verify),
    title: 'Verify Registration — MARATHON-2026',
  },
  { path: '**', redirectTo: '' },
];
