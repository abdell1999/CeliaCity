export type ThemeKey = 'editorial' | 'patrimonio' | 'atlas';

export type PlaceStatus = 'draft' | 'published' | 'archived';

export type TenantRole = 'tenant_admin' | 'editor' | 'member';

export type ModerationStatus = 'pending' | 'approved' | 'rejected';

export type TenancyMode = 'path' | 'subdomain' | 'single';

export type ContentLocale = 'es' | 'en' | 'ar';

export type MediaKind = 'image' | 'video' | 'document';

export interface AuthUser {
    id: string;
    name: string;
    email: string;
    avatarPath: string | null;
    isSuperAdmin: boolean;
    tenantRole: TenantRole | null;
}

export interface TenantSettings {
    shortDescription: string;
    longDescription: string;
    history: string;
    contactEmail: string;
    mapCenterLat: number;
    mapCenterLng: number;
    mapZoom: number;
    commentModeration: boolean;
    seoTitle: string | null;
    seoDescription: string | null;
    ownerName: string | null;
    logoPath: string | null;
    faviconPath: string | null;
    coverPath: string | null;
    secondaryCoverPath: string | null;
    featuredPlaceIds: string[];
    defaultLocale: ContentLocale;
    enabledLocales: ContentLocale[];
}

export interface Tenant {
    id: string;
    slug: string;
    name: string;
    tagline: string | null;
    theme: ThemeKey;
    settings: TenantSettings;
}

export interface PlatformTenantSummary {
    slug: string;
    name: string;
    tagline: string | null;
    theme: ThemeKey;
    url: string;
    shortDescription: string;
    coverUrl: string | null;
}

export interface CategoryTranslation {
    name: string;
}

export interface Category {
    id: string;
    slug: string;
    name: string;
    icon: string | null;
    sortOrder: number;
    translations?: Partial<Record<ContentLocale, CategoryTranslation>>;
}

export interface MediaAsset {
    id: string;
    placeId: string | null;
    url: string;
    thumbnailUrl: string | null;
    altText: string;
    kind: MediaKind | string;
    width: number | null;
    height: number | null;
    sortOrder: number;
}

export interface PlaceSummary {
    id: string;
    slug: string;
    name: string;
    summary: string;
    latitude: number;
    longitude: number;
    isFeatured: boolean;
    status: PlaceStatus;
    sortOrder: number;
    categoryIds: string[];
    coverUrl: string | null;
}

export interface PlaceTranslation {
    name: string;
    summary: string;
    descriptionHtml: string;
}

export interface PlaceDetail extends PlaceSummary {
    descriptionHtml: string;
    phone: string | null;
    address: string | null;
    website: string | null;
    openingHours?: string | null;
    admissionInfo?: string | null;
    wheelchairAccessible?: boolean;
    hasParking?: boolean;
    hasAudioGuide?: boolean;
    media: MediaAsset[];
    categories: Category[];
    translations?: Partial<Record<ContentLocale, PlaceTranslation>>;
}

export interface CommentAuthor {
    id: string;
    name: string;
    avatarPath: string | null;
}

export interface CommentView {
    id: string;
    rating: number;
    body: string;
    status: ModerationStatus;
    createdAt: string;
    author: CommentAuthor;
    placeId?: string;
}

export interface MemberSummary {
    userId: string;
    name: string;
    email: string;
    avatarPath: string | null;
    role: TenantRole;
}

export interface AdminDashboardStats {
    publishedPlaces: number;
    draftPlaces: number;
    archivedPlaces: number;
    categories: number;
    mediaAssets: number;
    pendingComments: number;
}

export interface MapConfig {
    tileUrl: string;
    tileAttribution: string;
}

export interface FlashMessages {
    success: string | null;
    error: string | null;
}

export interface SharedPageProps {
    [key: string]: unknown;
    tenancyMode: TenancyMode;
    tenant: Tenant | null;
    auth: {
        user: AuthUser | null;
    };
    flash: FlashMessages;
    mapConfig: MapConfig;
    pinnedAnnouncement?: { id: string; title: string; severity: 'info' | 'warning' | 'urgent' } | null;
}

export type ItineraryDifficulty = 'easy' | 'moderate' | 'hard';

export interface ItinerarySummary {
    id: string;
    slug: string;
    name: string;
    summary: string;
    difficulty: ItineraryDifficulty;
    durationMinutes: number;
    distanceKm: number;
    stopCount: number;
}

export interface ItineraryDetail {
    id: string;
    slug: string;
    name: string;
    summary: string;
    difficulty: ItineraryDifficulty;
    durationMinutes: number;
    distanceKm: number;
    stops: PlaceSummary[];
}

export interface AdminItinerary {
    id: string;
    slug: string;
    name: string;
    summary: string;
    difficulty: ItineraryDifficulty;
    durationMinutes: number;
    distanceKm: number;
    isPublished: boolean;
    sortOrder: number;
    placeIds: string[];
    translations?: Partial<Record<ContentLocale, { name: string; summary: string }>>;
}
