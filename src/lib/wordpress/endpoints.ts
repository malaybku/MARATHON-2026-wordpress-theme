import { wpFetch, WpApiError } from "./api";
import type {
  EventSettings,
  EventInfo,
  RaceCategory,
  RouteLocation,
  GalleryItem,
  VerifyResult,
} from "@/types";

export async function getEvent(): Promise<EventInfo | null> {
  try {
    return await wpFetch<EventInfo>("/event", {
      next: { revalidate: 60, tags: ["bmw-event"] },
    });
  } catch {
    return null;
  }
}

export async function getSettings(): Promise<EventSettings | null> {
  try {
    return await wpFetch<EventSettings>("/event/settings", {
      next: { revalidate: 60, tags: ["bmw-settings"] },
    });
  } catch {
    return null;
  }
}

export async function getCategories(): Promise<RaceCategory[]> {
  try {
    return await wpFetch<RaceCategory[]>("/categories", {
      next: { revalidate: 60, tags: ["bmw-categories"] },
    });
  } catch {
    return [];
  }
}

export async function getRoute(): Promise<RouteLocation[]> {
  try {
    return await wpFetch<RouteLocation[]>("/route", {
      next: { revalidate: 300, tags: ["bmw-route"] },
    });
  } catch {
    return [];
  }
}

export async function getGallery(): Promise<GalleryItem[]> {
  try {
    return await wpFetch<GalleryItem[]>("/gallery?per_page=60", {
      next: { revalidate: 120, tags: ["bmw-gallery"] },
    });
  } catch {
    return [];
  }
}

export async function verifyRegistration(
  registrationId: string,
): Promise<VerifyResult> {
  try {
    return await wpFetch<VerifyResult>(
      `/registration/verify/${encodeURIComponent(registrationId)}`,
      { cache: "no-store" },
    );
  } catch (err) {
    if (err instanceof WpApiError && err.status === 404) {
      return {
        valid: false,
        registration_id: registrationId,
        bib_number: null,
        participant_name: "",
        race_category: "",
        registration_status: "not_found",
        payment_status: "",
        event_name: "",
        event_date: "",
        registered_at: "",
      };
    }
    throw err;
  }
}
