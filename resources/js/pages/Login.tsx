import { JobsLogo } from '@/components/common/JobsLogo';
import { useState, useEffect } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Loader2, Eye, EyeOff } from 'lucide-react';
import { useAuth } from '@/hooks/useAuth';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { useToast } from '@/hooks/use-toast';
import { OrgLogo } from '@/components/common/OrgLogo';
import api from '@/lib/api';
import { applyBrand } from '@/lib/brandTheme';
import { takeAuthNotice } from '@/lib/session';
import { errorMessage } from '@/services/adminService';

interface Branding {
  name: string;
  slug: string | null;
  logo_url: string | null;
  primary_color: string | null;
  demo_accounts: { label: string; email: string; password: string }[];
}

const NEUTRAL: Branding = { name: 'QualiMoji', slug: null, logo_url: null, primary_color: null, demo_accounts: [] };

export default function Login() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [rememberMe, setRememberMe] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [showForgot, setShowForgot] = useState(false);
  const [forgotEmail, setForgotEmail] = useState('');
  const { slug } = useParams();
  const [branding, setBranding] = useState<Branding | null>(null);
  const [unknownClient, setUnknownClient] = useState(false);
  const [notice] = useState(takeAuthNotice);
  const { login, resetPassword, user, isLoading } = useAuth();
  const navigate = useNavigate();
  const { toast } = useToast();

  useEffect(() => {
    let current = true;
    setUnknownClient(false);
    api.get(slug ? `/branding/${encodeURIComponent(slug)}` : '/branding')
      .then(({ data }) => { if (current) setBranding(data); })
      .catch(() => {
        if (!current) return;
        setBranding(NEUTRAL);
        setUnknownClient(!!slug);
      });
    return () => { current = false; };
  }, [slug]);

  useEffect(() => {
    if (!branding) return;
    applyBrand(branding.primary_color);
    document.title = `Connexion | ${branding.name}`;
    return () => applyBrand(null);
  }, [branding]);

  useEffect(() => {
    if (!isLoading && user) {
      navigate(user.home, { replace: true });
    }
  }, [user, isLoading, navigate]);

  const signIn = async (withEmail: string, withPassword: string) => {
    setIsSubmitting(true);
    try {
      await login(withEmail, withPassword, rememberMe);
    } catch (err: any) {
      toast({
        variant: 'destructive',
        title: 'Erreur de connexion',
        description: errorMessage(err),
      });
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    signIn(email, password);
  };

  const handleForgotPassword = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    try {
      await resetPassword(forgotEmail);
      toast({
        title: 'Email envoyé',
        description: 'Vérifiez votre boîte de réception pour réinitialiser votre mot de passe.',
      });
      setShowForgot(false);
    } catch (err: any) {
      toast({
        variant: 'destructive',
        title: 'Erreur',
        description: errorMessage(err),
      });
    } finally {
      setIsSubmitting(false);
    }
  };

  if (!branding) return <div className="min-h-screen bg-background" />;

  return (
    <div className="min-h-screen flex flex-col items-center justify-center bg-background p-4">
      <Card className="w-full max-w-md glass-card">
        <CardHeader className="text-center pb-2 pt-8">
          <OrgLogo name={branding.name} logoUrl={branding.logo_url} className={branding.logo_url ? 'mx-auto mb-4 h-20 w-44' : 'mx-auto mb-4 h-16 w-16 text-xl'} />
          <h1 className="font-display text-2xl font-bold tracking-tight">{branding.name}</h1>
          <p className="text-sm text-muted-foreground mt-1">Gestion de la satisfaction client</p>
        </CardHeader>
        <CardContent className="p-6 pt-4">
          {(notice || unknownClient) && (
            <p role="alert" className="mb-4 rounded-md border border-warning/40 bg-warning/10 px-3 py-2 text-sm">
              {notice ?? 'Cette adresse ne correspond à aucun espace actif. Vous pouvez vous connecter ici.'}
            </p>
          )}
          {!showForgot ? (
            <>
              <form onSubmit={handleSubmit} className="space-y-4">
                <div className="space-y-2">
                  <Label htmlFor="email">Email</Label>
                  <Input
                    id="email"
                    type="email"
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="vous@entreprise.com"
                    required
                    autoComplete="email"
                  />
                </div>
                <div className="space-y-2">
                  <Label htmlFor="password">Mot de passe</Label>
                  <div className="relative">
                    <Input
                      id="password"
                      type={showPassword ? 'text' : 'password'}
                      value={password}
                      onChange={(e) => setPassword(e.target.value)}
                      required
                      autoComplete="current-password"
                      className="pr-10"
                    />
                    <button
                      type="button"
                      onClick={() => setShowPassword(!showPassword)}
                      className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
                    >
                      {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                    </button>
                  </div>
                </div>
                <div className="flex items-center justify-between">
                  <div className="flex items-center space-x-2">
                    <Checkbox
                      id="remember"
                      checked={rememberMe}
                      onCheckedChange={(checked) => setRememberMe(checked === true)}
                    />
                    <Label htmlFor="remember" className="text-sm text-muted-foreground cursor-pointer">
                      Se souvenir de moi
                    </Label>
                  </div>
                  <button
                    type="button"
                    onClick={() => setShowForgot(true)}
                    className="text-sm text-primary hover:underline"
                  >
                    Mot de passe oublié ?
                  </button>
                </div>
                <Button type="submit" className="w-full" disabled={isSubmitting}>
                  {isSubmitting && <Loader2 className="h-4 w-4 animate-spin mr-2" />}
                  Se connecter
                </Button>
              </form>
              {branding.demo_accounts.length > 0 && (
                <div className="mt-6 border-t border-border pt-4">
                  <p className="mb-2 text-sm text-muted-foreground">Comptes de démonstration</p>
                  <div className="grid gap-2">
                    {branding.demo_accounts.map((account) => (
                      <Button key={account.email} type="button" variant="outline" disabled={isSubmitting} onClick={() => signIn(account.email, account.password)}>
                        {account.label}
                      </Button>
                    ))}
                  </div>
                </div>
              )}
            </>
          ) : (
            <form onSubmit={handleForgotPassword} className="space-y-4">
              <p className="text-sm text-muted-foreground">
                Entrez votre email pour recevoir un lien de réinitialisation.
              </p>
              <div className="space-y-2">
                <Label htmlFor="forgot-email">Email</Label>
                <Input
                  id="forgot-email"
                  type="email"
                  value={forgotEmail}
                  onChange={(e) => setForgotEmail(e.target.value)}
                  placeholder="vous@entreprise.com"
                  required
                />
              </div>
              <Button type="submit" className="w-full" disabled={isSubmitting}>
                {isSubmitting && <Loader2 className="h-4 w-4 animate-spin mr-2" />}
                Envoyer le lien
              </Button>
              <button
                type="button"
                onClick={() => setShowForgot(false)}
                className="w-full text-sm text-muted-foreground hover:text-foreground transition-colors"
              >
                ← Retour à la connexion
              </button>
            </form>
          )}
        </CardContent>
      </Card>
      <p className="mt-6 text-xs text-muted-foreground">
        <Link to="/" className="inline-flex items-center gap-2.5 hover:text-foreground"><JobsLogo className="h-8 w-auto text-[#171652] dark:text-foreground" /> QualiMoji, une solution JOBS Conseil</Link>
      </p>
    </div>
  );
}
