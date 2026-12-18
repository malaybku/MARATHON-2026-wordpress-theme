export interface RaceCategory {
  id: number;
  name: string;
  slug: string;
  distance_km: number;
  fee: number;
  min_age: number;
  max_age: number | null;
  description: string;
  is_active: boolean;
}

export interface RouteLocation {
  id: number;
  location_name: string;
  latitude: number;
  longitude: number;
  sequence_order: number;
  description: string;
  is_start: boolean;
  is_finish: boolean;
}

export interface GalleryItem {
  id: number;
  title: string;
  category: string;
  url: string;
  thumbnail: string;
  width: number;
  height: number;
}

export interface EventInfo {
  id: number;
  event_name: string;
  event_year: number;
  event_date: string;
  reporting_time: string;
  start_time: string;
  start_location: string;
  finish_location: string;
  event_description: string;
  registration_open: string;
  registration_close: string;
  minimum_age: number;
  registration_fee: number;
  event_status: string;
}

export interface EventSettings {
  event: EventInfo;
  branding: {
    logo_url: string;
    hero_banner_url: string;
    tagline: string;
    about_bengali: string;
    organizer_name: string;
  };
  contact: {
    email: string;
    phone: string;
    whatsapp: string;
    address: string;
  };
  form?: {
    declaration_bengali: string;
    guardian_consent_bengali: string;
  };
  registration: {
    online_enabled: boolean;
    offline_form_enabled: boolean;
    tshirt_sizes: string[];
    id_prefix: string;
    bib_prefix: string;
    bib_start_number: number;
    is_provisional_route: boolean;
    route_distance_km: number;
  };
}

export interface VerifyResult {
  valid: boolean;
  registration_id: string;
  bib_number: string | null;
  participant_name: string;
  race_category: string;
  registration_status: string;
  payment_status: string;
  event_name: string;
  event_date: string;
  registered_at: string;
}

export interface RegistrationResult {
  registration_id?: string;
  receipt_url?: string;
  message?: string;
}

export interface LatLng {
  lat: number;
  lng: number;
}

export const DEFAULT_ABOUT_BENGALI =
  'ব্যাংকুরার মাটি, প্রকৃতি ও মানুষের প্রাণশক্তিকে একসূত্রে বাঁধতে BANKURA MORNING WALKERS GROUP-এর উদ্যোগে আয়োজিত হচ্ছে MARATHON-2026। এই দৌড় শুধুমাত্র একটি প্রতিযোগিতা নয়, এটি সুস্থ জীবনযাপন, শৃঙ্খলা, ঐক্য এবং সামাজিক সম্প্রীতির এক অনন্য উদ্যোগ। আসুন, দৌড়ের মাধ্যমে গড়ে তুলি সুস্থ ও সচেতন সমাজ।';

export const DEFAULT_DECLARATION_BENGALI =
  'আমি এতদ্বারা ঘোষণা করছি যে আমি শারীরিকভাবে সুস্থ এবং এই দৌড়ে অংশগ্রহণের জন্য পর্যাপ্ত প্রশিক্ষণ নিয়েছি। দূরপাল্লার দৌড়ের সাথে যুক্ত ঝুঁকি সম্পর্কে আমি অবগত এবং ইভেন্ট চলাকালীন যেকোনো আঘাত, অসুস্থতা বা ক্ষতির সম্পূর্ণ দায়ভার স্বেচ্ছায় গ্রহণ করছি। আমি আয়োজক, স্পনসর ও স্বেচ্ছাসেবকদের সকল দায় থেকে অব্যাহতি দিচ্ছি, নিজ খরচে জরুরি চিকিৎসার অনুমতি দিচ্ছি এবং প্রচারমূলক কাজে আমার ছবি বা ভিডিও ব্যবহারের সম্মতি প্রদান করছি।';

export const DEFAULT_GUARDIAN_CONSENT_BENGALI =
  'উপরোক্ত অপ্রাপ্তবয়স্কের পিতা/মাতা বা আইনগত অভিভাবক হিসেবে আমি তাকে [ইভেন্টের নাম]-এ অংশগ্রহণের পূর্ণ অনুমতি দিচ্ছি। আমি নিশ্চিত করছি যে সে ন্যূনতম বয়সের শর্ত পূরণ করে ও শারীরিকভাবে সুস্থ এবং তার অংশগ্রহণজনিত যেকোনো দাবি বা দায় থেকে আয়োজকদের মুক্ত রাখছি। (বিব সংগ্রহের সময় অপ্রাপ্তবয়স্কের বয়সের প্রমাণপত্র ও অভিভাবকের পরিচয়পত্রের প্রতিলিপি জমা দিন।)';

export function ageFromDob(dob: string): number | null {
  if (!dob) return null;
  const birth = new Date(dob);
  if (Number.isNaN(birth.getTime())) return null;
  const now = new Date();
  let age = now.getFullYear() - birth.getFullYear();
  const monthDiff = now.getMonth() - birth.getMonth();
  if (monthDiff < 0 || (monthDiff === 0 && now.getDate() < birth.getDate())) age--;
  return age >= 0 && age < 130 ? age : null;
}
