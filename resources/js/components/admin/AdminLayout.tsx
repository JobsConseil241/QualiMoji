import { useEffect } from 'react';
import { Link, Outlet } from 'react-router-dom';
import { LogOut } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { JobsLogo } from '@/components/common/JobsLogo';
import { ThemeToggle } from '@/components/common/ThemeToggle';
import { useAuth } from '@/hooks/useAuth';
import { applyBrand } from '@/lib/brandTheme';

export function AdminLayout() {
  const { user, logout } = useAuth();

  useEffect(() => {
    applyBrand(null);
    document.title = 'Clients | QualiMoji';
  }, []);

  return (
    <div className="min-h-screen bg-background">
      <header className="sticky top-0 z-30 border-b border-border bg-card">
        <div className="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4">
          <Link to="/admin" className="flex items-center gap-3 font-display font-bold tracking-tight">
            <JobsLogo className="h-9 w-auto text-[#171652] dark:text-foreground" />
            <span>QualiMoji <span className="ml-1.5 text-sm font-normal text-muted-foreground">JOBS Conseil</span></span>
          </Link>
          <div className="flex items-center gap-2">
            <span className="hidden text-sm text-muted-foreground sm:inline">{user?.email}</span>
            <ThemeToggle />
            <Button variant="ghost" size="sm" className="gap-1.5" onClick={logout}>
              <LogOut className="h-4 w-4" /> Déconnexion
            </Button>
          </div>
        </div>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-8">
        <Outlet />
      </main>
    </div>
  );
}
