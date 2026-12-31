import { ArrowLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAuthStore } from '@/stores/authStore';
import { leaveClient } from '@/services/adminService';

export function EnteredTenantBanner() {
  const user = useAuthStore((state) => state.user);
  if (!user?.entered_tenant || !user.organization) return null;

  return (
    <div role="status" className="flex flex-wrap items-center justify-between gap-2 border-b border-warning/40 bg-warning/15 px-4 py-2 text-sm">
      <span>
        Vous êtes dans l'espace <strong>{user.organization.name}</strong>. Vos actions y sont journalisées.
      </span>
      <Button size="sm" variant="outline" className="h-7 gap-1.5" onClick={leaveClient}>
        <ArrowLeft className="h-3.5 w-3.5" /> Revenir à JOBS Conseil
      </Button>
    </div>
  );
}
