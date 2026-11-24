import {
    Tag,
    Truck,
    Building2,
    Home,
    BookOpen,
    Calendar,
    Headset,
    Factory,
    Bed,
    Plane,
    Utensils,
    Briefcase,
    Users,
    Stethoscope,
    ShoppingCart,
} from 'lucide-react';
import type { ComponentType } from 'react';
import type { NeedCategory } from '@/types';

/**
 * Shared service catalogue powering the /needs service nav and the
 * "Browse categories" grid (and any future surface that needs the same
 * tiles). Every href is a real, working discovery page.
 */
export interface ServiceEntry {
    title: string;
    href: string;
    description: string;
    Icon: ComponentType<{ className?: string }>;
    emoji: string;
    color: string;
    /** Matching need-listing category (/needs/{slug}) when one exists. */
    needSlug?: string;
}

export const FALLBACK_COLORS = ['#3B82F6', '#8B5CF6', '#10B981', '#F59E0B', '#EF4444', '#6366F1', '#EC4899', '#14B8A6'];

export const SERVICE_ENTRIES: ServiceEntry[] = [
    { title: 'Transportation', href: '/transportation', description: 'Moving goods and people', Icon: Truck, emoji: '🚚', color: '#3B82F6', needSlug: 'transportation' },
    { title: 'Building Services', href: '/building-services', description: 'Construction and maintenance', Icon: Building2, emoji: '🏗️', color: '#F59E0B', needSlug: 'building-services' },
    { title: 'Home Cleaning', href: '/needs/home-cleaning', description: 'Cleaning and maintenance', Icon: Home, emoji: '🧹', color: '#10B981', needSlug: 'home-cleaning' },
    { title: 'Tutoring', href: '/learn', description: 'Education and training', Icon: BookOpen, emoji: '📚', color: '#8B5CF6', needSlug: 'tutoring' },
    { title: 'Event Planning', href: '/services', description: 'Events and celebrations', Icon: Calendar, emoji: '🎉', color: '#EC4899', needSlug: 'event-planning' },
    { title: 'Tech Support', href: '/experts', description: 'Technology assistance', Icon: Headset, emoji: '🛠️', color: '#6366F1', needSlug: 'tech-support' },
    { title: 'Agricultural Services', href: '/agriculture', description: 'Farming, supply and agri products', Icon: Factory, emoji: '🌾', color: '#65A30D' },
    { title: 'Hotel Services', href: '/hotels', description: 'Stay, rooms and hospitality', Icon: Bed, emoji: '🏨', color: '#0EA5E9' },
    { title: 'Flight Services', href: '/flights', description: 'Flights and air travel', Icon: Plane, emoji: '✈️', color: '#0284C7' },
    { title: 'Food Services', href: '/food', description: 'Meals, restaurants and delivery', Icon: Utensils, emoji: '🍽️', color: '#EF4444' },
    { title: 'Jobs', href: '/jobs', description: 'Open roles and vacancies', Icon: Briefcase, emoji: '💼', color: '#7C3AED' },
    { title: 'Workers', href: '/job-seekers', description: 'Find skilled workers near you', Icon: Users, emoji: '👷', color: '#F97316' },
    { title: 'Professional Services', href: '/experts', description: 'Experts and consultants', Icon: Briefcase, emoji: '🧑‍💼', color: '#475569' },
    { title: 'Real Estate', href: '/properties', description: 'Homes, land and rentals', Icon: Home, emoji: '🏡', color: '#14B8A6' },
    { title: 'Healthcare Services', href: '/healthcare', description: 'Doctors, labs and health aid', Icon: Stethoscope, emoji: '🩺', color: '#E11D48' },
    { title: 'Merchant Services & Supply', href: '/needs/merchant-services-supply', description: 'Bulk supply for businesses', Icon: ShoppingCart, emoji: '🛒', color: '#059669', needSlug: 'merchant-services-supply' },
];

export const normalizeServiceName = (name: string): string => name.toLowerCase().replace(/\s+/g, ' ').trim();

/**
 * Base catalogue plus any extra root categories the database adds later
 * (idempotent: DB categories that match a built-in title are skipped).
 */
export function buildServiceCatalog(categories: NeedCategory[] = []): ServiceEntry[] {
    const known = new Set(SERVICE_ENTRIES.map((entry) => normalizeServiceName(entry.title)));
    const knownSlugs = new Set(
        SERVICE_ENTRIES.map((entry) => entry.needSlug).filter((slug): slug is string => Boolean(slug)),
    );
    const extras: ServiceEntry[] = categories
        .filter((cat) => !known.has(normalizeServiceName(cat.name)) && !(cat.slug && knownSlugs.has(cat.slug)))
        .map((cat, index) => ({
            title: cat.name,
            href: `/needs/${cat.slug}`,
            description: cat.description ?? 'Browse open requests in this category',
            Icon: Tag,
            emoji: '📦',
            color: cat.color ?? FALLBACK_COLORS[index % FALLBACK_COLORS.length],
            needSlug: cat.slug,
        }));

    return [...SERVICE_ENTRIES, ...extras];
}
