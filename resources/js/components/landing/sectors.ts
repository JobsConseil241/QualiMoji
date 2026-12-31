export type Sentiment = 'very_happy' | 'happy' | 'unhappy' | 'very_unhappy';

export const SENTIMENTS: { key: Sentiment; label: string; color: string }[] = [
  { key: 'very_happy', label: 'Très satisfait', color: '#16A34A' },
  { key: 'happy', label: 'Satisfait', color: '#86EFAC' },
  { key: 'unhappy', label: 'Insatisfait', color: '#FCA5A5' },
  { key: 'very_unhappy', label: 'Très insatisfait', color: '#DC2626' },
];

export const isPositive = (sentiment: Sentiment) => sentiment === 'very_happy' || sentiment === 'happy';

export interface Sector {
  key: string;
  label: string;
  /** Fond de l'en-tête : montre que chaque espace prend la couleur de son entreprise. */
  color: string;
  /** Teinte vive, pour la lumière derrière le verre. */
  glow: string;
  place: string;
  question: string;
  positive: string[];
  negative: string[];
  /** Avis fictifs de départ, dans l'ordre de SENTIMENTS. */
  counts: [number, number, number, number];
}

export const SECTORS: Sector[] = [
  {
    key: 'bank', label: 'Banque', color: '#12385F', glow: '#3B8FE8', place: 'Agence Centre',
    question: "Comment s'est passée votre visite en agence ?",
    positive: ['Accueil', 'Rapidité', 'Conseil reçu'],
    negative: ["Temps d'attente", 'Accueil', 'Guichet automatique'],
    counts: [17, 14, 6, 3],
  },
  {
    key: 'airport', label: 'Aéroport', color: '#0D4A3A', glow: '#1FB889', place: 'Terminal Arrivées',
    question: "Comment s'est passé votre passage à l'aéroport ?",
    positive: ['Propreté', 'Orientation', 'Contrôles fluides'],
    negative: ['Attente aux bagages', 'Signalétique', 'Propreté'],
    counts: [15, 18, 5, 2],
  },
  {
    key: 'health', label: 'Santé', color: '#5A2342', glow: '#E0508F', place: 'Service Consultations',
    question: "Comment s'est passée votre consultation ?",
    positive: ['Écoute', 'Clarté des explications', 'Accueil'],
    negative: ["Temps d'attente", 'Prise de rendez-vous', 'Accueil'],
    counts: [20, 12, 5, 3],
  },
];
