import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Loader2, LogIn, Plus } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { OrgLogo } from '@/components/common/OrgLogo';
import { useToast } from '@/hooks/use-toast';
import { enterClient, errorMessage, fetchClients } from '@/services/adminService';

export const formatDate = (value: string | null) =>
  value ? new Date(value).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : 'Aucun';

export default function Clients() {
  const { toast } = useToast();
  const [entering, setEntering] = useState<string | null>(null);
  const { data, isLoading, error, refetch } = useQuery({ queryKey: ['admin', 'clients'], queryFn: fetchClients, staleTime: 0 });

  const enter = async (id: string) => {
    setEntering(id);
    try {
      await enterClient(id);
    } catch (e) {
      setEntering(null);
      toast({ title: "Impossible d'ouvrir l'espace", description: errorMessage(e), variant: 'destructive' });
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl font-bold tracking-tight">Clients</h1>
          <p className="mt-1 text-sm text-muted-foreground">Chaque client a son espace, ses couleurs et ses données.</p>
        </div>
        <Button asChild className="gap-1.5">
          <Link to="/admin/clients/new"><Plus className="h-4 w-4" /> Nouveau client</Link>
        </Button>
      </div>

      {isLoading && <Loader2 className="mx-auto my-16 h-6 w-6 animate-spin text-muted-foreground" />}
      {error && (
        <Card className="p-6 text-sm">
          <p>{errorMessage(error)}</p>
          <Button variant="outline" size="sm" className="mt-3" onClick={() => refetch()}>Réessayer</Button>
        </Card>
      )}
      {data && data.clients.length === 0 && (
        <Card className="p-10 text-center text-sm text-muted-foreground">Aucun client pour l'instant. Créez le premier pour préparer une présentation.</Card>
      )}
      {data && data.clients.length > 0 && (
        <Card className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Client</TableHead>
                <TableHead className="text-right">Lieux</TableHead>
                <TableHead className="text-right">Utilisateurs</TableHead>
                <TableHead className="text-right">Avis</TableHead>
                <TableHead>Dernier avis</TableHead>
                <TableHead><span className="sr-only">Actions</span></TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.clients.map((client) => (
                <TableRow key={client.id}>
                  <TableCell>
                    <Link to={`/admin/clients/${client.id}`} className="flex items-center gap-3 font-medium hover:underline">
                      <OrgLogo name={client.name} logoUrl={client.logo_url} className="h-10 w-16 border border-border text-sm" />
                      {client.name}
                      {!client.is_active && <Badge variant="outline" className="border-warning/50 text-warning">Suspendu</Badge>}
                    </Link>
                  </TableCell>
                  <TableCell className="text-right tabular-nums">{client.branches_count}</TableCell>
                  <TableCell className="text-right tabular-nums">{client.users_count}</TableCell>
                  <TableCell className="text-right tabular-nums">{client.feedbacks_count.toLocaleString('fr-FR')}</TableCell>
                  <TableCell className="whitespace-nowrap text-muted-foreground">{formatDate(client.last_feedback_at)}</TableCell>
                  <TableCell className="text-right">
                    <Button size="sm" variant="outline" className="gap-1.5" disabled={entering !== null} onClick={() => enter(client.id)}>
                      {entering === client.id ? <Loader2 className="h-3.5 w-3.5 animate-spin" /> : <LogIn className="h-3.5 w-3.5" />}
                      Ouvrir l'espace
                    </Button>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </Card>
      )}
    </div>
  );
}
