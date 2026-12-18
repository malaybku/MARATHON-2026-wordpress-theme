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

export interface AdminStats {
  total_participants: number;
  total_registrations: number;
  today_registrations: number;
  approved: number;
  pending: number;
  rejected: number;
  payment_completed: number;
  payment_pending: number;
  total_revenue: number;
  daily: { date: string; count: number }[];
  categories: { name: string; count: number }[];
  payments: { status: string; count: number; amount: number }[];
}

export interface Participant {
  id: number;
  registration_id: string;
  bib_number: string | null;
  event_id: number;
  full_name: string;
  bib_name: string;
  age: number;
  gender: string;
  blood_group: string;
  mobile_number: string;
  email: string;
  race_category: string;
  t_shirt_size: string;
  registration_status: string;
  payment_status: string;
  registration_fee: number;
  admin_remarks: string;
  created_at: string;
  guardian_name: string | null;
  guardian_relationship: string | null;
  guardian_mobile: string | null;
  emergency_contact_name: string;
  emergency_phone: string;
  residential_address: string;
  medical_conditions: string;
  running_club: string;
  estimated_finish_time: string;
  government_id_number: string;
  declaration_accepted: boolean;
  documents?: ParticipantDocument[];
  payments?: ParticipantPayment[];
}

export interface ParticipantDocument {
  id: number;
  document_type: string;
  original_filename: string;
  mime_type: string;
  file_size: number;
  uploaded_at: string;
}

export interface ParticipantPayment {
  id: number;
  amount: number;
  payment_method: string;
  transaction_id: string;
  payment_status: string;
  paid_at: string | null;
}

export interface SessionUser {
  id: number;
  name: string;
  email: string;
  roles: string[];
  capabilities: string[];
}
