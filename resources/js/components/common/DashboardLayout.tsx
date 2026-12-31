import { useEffect } from 'react';
import { Outlet } from 'react-router-dom';
import { SidebarProvider } from '@/components/ui/sidebar';
import { AppSidebar } from '@/components/common/AppSidebar';
import { AppHeader } from '@/components/common/AppHeader';
import { EnteredTenantBanner } from '@/components/admin/EnteredTenantBanner';
import { useAuth } from '@/hooks/useAuth';
import { useInactivity } from '@/hooks/useInactivity';
import { applyBrand } from '@/lib/brandTheme';

const INACTIVITY_TIMEOUT = 15 * 60; // 15 minutes in seconds

export function DashboardLayout() {
  const { user, logout } = useAuth();
  const organization = user?.organization;

  useEffect(() => {
    applyBrand(organization?.primary_color);
    document.title = organization ? `${organization.name} | Satisfaction client` : 'QualiMoji';
    return () => applyBrand(null);
  }, [organization?.name, organization?.primary_color]);

  useInactivity({ timeout: INACTIVITY_TIMEOUT, onInactive: logout, enabled: true });

  return (
    <SidebarProvider>
      <div className="h-screen flex w-full overflow-hidden">
        <AppSidebar />
        <div className="flex-1 flex flex-col min-w-0 overflow-hidden">
          <EnteredTenantBanner />
          <AppHeader />
          <main id="main-content" className="flex-1 overflow-auto p-4 md:p-6">
            <div className="max-w-7xl mx-auto">
              <Outlet />
            </div>
          </main>
        </div>
      </div>
    </SidebarProvider>
  );
}
