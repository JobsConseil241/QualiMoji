import api from '@/lib/api';

export interface Client {
  id: string;
  name: string;
  slug: string;
  is_active: boolean;
  show_on_landing: boolean;
  logo_url: string | null;
  primary_color: string;
  template: string | null;
  branch_label_singular: string;
  branch_label_plural: string;
  branches_count: number;
  users_count: number;
  feedbacks_count: number;
  last_feedback_at: string | null;
}

export interface ClientDetail extends Client {
  last_demo_feedback_at: string | null;
  branches: { id: string; name: string; city: string | null }[];
  admins: { id: number; name: string; email: string; last_sign_in_at: string | null }[];
}

export interface Template {
  key: string;
  label: string;
  description: string;
  branch_labels: [string, string];
}

const multipart = { headers: { 'Content-Type': 'multipart/form-data' } };
const base = '/admin/clients';

export const fetchClients = () => api.get<{ clients: Client[]; templates: Template[] }>(base).then((r) => r.data);
export const fetchClient = (id: string) => api.get<{ client: ClientDetail }>(`${base}/${id}`).then((r) => r.data.client);
export const createClient = (form: FormData) =>
  api.post<{ client: ClientDetail; admin: { email: string; password: string } }>(base, form, multipart).then((r) => r.data);
export const updateClient = (id: string, values: Partial<Client>) =>
  api.put<{ client: ClientDetail }>(`${base}/${id}`, values).then((r) => r.data.client);
export function uploadClientLogo(id: string, file: File) {
  const form = new FormData();
  form.append('logo', file);
  return api.post<{ client: ClientDetail }>(`${base}/${id}/logo`, form, multipart).then((r) => r.data.client);
}
export const setClientActive = (id: string, active: boolean) =>
  api.post<{ client: ClientDetail }>(`${base}/${id}/${active ? 'activate' : 'suspend'}`).then((r) => r.data.client);
export const refreshDemo = (id: string) => api.post<{ client: ClientDetail }>(`${base}/${id}/demo`).then((r) => r.data.client);
export const clearDemo = (id: string) => api.delete<{ client: ClientDetail }>(`${base}/${id}/demo`).then((r) => r.data.client);

/** Rechargement complet : aucune donnée d'un client ne doit rester en mémoire dans l'espace d'un autre. */
export async function enterClient(id: string) {
  await api.post(`${base}/${id}/enter`);
  window.location.assign('/dashboard');
}
export async function leaveClient() {
  await api.post('/admin/leave');
  window.location.assign('/admin');
}

/** Premier message d'erreur utile renvoyé par l'API. */
export function errorMessage(error: any): string {
  const data = error?.response?.data;
  const first = data?.errors ? (Object.values(data.errors)[0] as string[])[0] : null;
  return first || data?.message || 'Une erreur est survenue. Réessayez.';
}
