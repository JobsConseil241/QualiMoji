import {
  Shield, Luggage, Navigation, Sparkles, Crown, ShoppingBag, Plane, PlaneTakeoff,
  Utensils, Coffee, Wifi, Car, Info, Armchair, Accessibility, Clock, MapPin,
  Building2, Ticket, Baby, ConciergeBell, Bell, DoorOpen, Tag,
  type LucideIcon,
} from 'lucide-react';

// Jeu d'icônes proposé pour les espaces (nom PascalCase de lucide-react).
// Partagé entre le kiosque (rendu) et l'éditeur admin (sélecteur).
export const ZONE_ICON_MAP: Record<string, LucideIcon> = {
  Shield, Luggage, Navigation, Sparkles, Crown, ShoppingBag, Plane, PlaneTakeoff,
  Utensils, Coffee, Wifi, Car, Info, Armchair, Accessibility, Clock, MapPin,
  Building2, Ticket, Baby, ConciergeBell, Bell, DoorOpen, Tag,
};

export const ZONE_ICON_NAMES = Object.keys(ZONE_ICON_MAP);

export const FALLBACK_ZONE_ICON: LucideIcon = Tag;

export function getZoneIcon(name?: string | null): LucideIcon {
  return (name && ZONE_ICON_MAP[name]) || FALLBACK_ZONE_ICON;
}
