import { Navigate } from 'react-router-dom';
import { useAuth } from '@/hooks/useAuth';
import { loginPath } from '@/lib/session';
import { Button } from '@/components/ui/button';
import { Loader2 } from 'lucide-react';
import type { AuthUser } from '@/stores/authStore';

interface ProtectedRouteProps {
  children: React.ReactNode;
  /** `tenant` : espace d'un client. `admin` : administration JOBS Conseil. */
  area?: 'tenant' | 'admin';
  allow?: (user: AuthUser) => boolean;
}

export function ProtectedRoute({ children, area = 'tenant', allow }: ProtectedRouteProps) {
  const { isAuthenticated, isLoading, user } = useAuth();

  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-background">
        <Loader2 className="h-8 w-8 animate-spin text-primary" />
      </div>
    );
  }

  if (!isAuthenticated || !user) return <Navigate to={loginPath()} replace />;
  if (area === 'admin' && user.role !== 'super_admin') return <Navigate to={user.home} replace />;
  if (area === 'tenant' && !user.organization) {
    return user.role === 'super_admin' ? <Navigate to="/admin" replace /> : <NoOrganization />;
  }
  if (allow && !allow(user)) return <Navigate to="/dashboard" replace />;

  return <>{children}</>;
}

function NoOrganization() {
  const { logout } = useAuth();
  return (
    <div className="min-h-screen flex flex-col items-center justify-center gap-4 bg-background p-6 text-center">
      <p className="text-sm text-muted-foreground">Votre compte n'est rattaché à aucune entreprise. Contactez JOBS Conseil.</p>
      <Button variant="outline" onClick={logout}>Déconnexion</Button>
    </div>
  );
}
