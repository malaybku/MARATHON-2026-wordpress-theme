import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Observable, catchError, of, throwError } from 'rxjs';

import { environment } from '../../environments/environment';
import {
  EventInfo,
  EventSettings,
  GalleryItem,
  RaceCategory,
  RegistrationResult,
  RouteLocation,
  VerifyResult,
} from './models';

export class WpApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public code = 'error',
  ) {
    super(message);
  }
}

function restBase(): string {
  const raw = environment.wordpressApiUrl || environment.wordpressUrl;
  const root = raw.replace(/\/+$/, '');
  if (!root) return '/wp-json/bmw-marathon/v1';
  return root.endsWith('/wp-json/bmw-marathon/v1')
    ? root
    : `${root}/wp-json/bmw-marathon/v1`;
}

@Injectable({ providedIn: 'root' })
export class WordPressService {
  private http = inject(HttpClient);
  private base = restBase();

  private fail<T>(fallback: T) {
    return (err: HttpErrorResponse): Observable<T> => {
      if (environment.production) console.error('WP API error', err.status, err.message);
      return of(fallback);
    };
  }

  getEvent(): Observable<EventInfo | null> {
    return this.http
      .get<EventInfo>(`${this.base}/event`)
      .pipe(catchError(this.fail<EventInfo | null>(null)));
  }

  getSettings(): Observable<EventSettings | null> {
    return this.http
      .get<EventSettings>(`${this.base}/event/settings`)
      .pipe(catchError(this.fail<EventSettings | null>(null)));
  }

  getCategories(): Observable<RaceCategory[]> {
    return this.http
      .get<RaceCategory[]>(`${this.base}/categories`)
      .pipe(catchError(this.fail<RaceCategory[]>([])));
  }

  getRoute(): Observable<RouteLocation[]> {
    return this.http
      .get<RouteLocation[]>(`${this.base}/route`)
      .pipe(catchError(this.fail<RouteLocation[]>([])));
  }

  getGallery(perPage = 60): Observable<GalleryItem[]> {
    return this.http
      .get<GalleryItem[]>(`${this.base}/gallery`, { params: { per_page: perPage } })
      .pipe(catchError(this.fail<GalleryItem[]>([])));
  }

  verify(registrationId: string): Observable<VerifyResult> {
    const id = encodeURIComponent(registrationId.trim());
    return this.http
      .get<VerifyResult>(`${this.base}/registration/verify/${id}`)
      .pipe(
        catchError((err: HttpErrorResponse) => {
          if (err.status === 404) {
            return of({
              valid: false,
              registration_id: registrationId,
              bib_number: null,
              participant_name: '',
              race_category: '',
              registration_status: 'not_found',
              payment_status: '',
              event_name: '',
              event_date: '',
              registered_at: '',
            } satisfies VerifyResult);
          }
          return throwError(() => new WpApiError(err.error?.message ?? 'Verification failed', err.status));
        }),
      );
  }

  submitRegistration(form: FormData): Observable<RegistrationResult> {
    return this.http.post<RegistrationResult>(`${this.base}/registration`, form).pipe(
      catchError((err: HttpErrorResponse) =>
        throwError(
          () => new WpApiError(err.error?.message ?? 'Registration failed. Please try again.', err.status),
        ),
      ),
    );
  }

  downloadFormUrl(format: 'docx' | 'pdf' | 'html'): string {
    return `${this.base}/registration/download-form?format=${format}`;
  }

  receiptUrl(registrationId: string): string {
    return `${this.base}/registration/receipt?registration_id=${encodeURIComponent(registrationId)}`;
  }
}
