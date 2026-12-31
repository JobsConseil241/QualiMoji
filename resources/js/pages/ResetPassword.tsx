import { useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { Loader2 } from 'lucide-react';
import api, { getCsrfCookie } from '@/lib/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { useToast } from '@/hooks/use-toast';
import { loginPath } from '@/lib/session';
import { errorMessage } from '@/services/adminService';

/** Ouverte depuis le lien reçu par e-mail : /reset-password?token=...&email=... */
export default function ResetPassword() {
  const [params] = useSearchParams();
  const token = params.get('token');
  const email = params.get('email');
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const [error, setError] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);
  const navigate = useNavigate();
  const { toast } = useToast();

  const handleSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    if (password !== confirmation) {
      setError('Les deux mots de passe sont différents.');
      return;
    }
    setError('');
    setIsSubmitting(true);
    try {
      await getCsrfCookie();
      const { data } = await api.post('/auth/reset-password', { token, email, password, password_confirmation: confirmation });
      toast({ title: 'Mot de passe changé', description: 'Vous pouvez vous connecter.' });
      navigate(data.login_path, { replace: true });
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-background p-4">
      <Card className="w-full max-w-md glass-card">
        <CardHeader className="text-center pb-2 pt-8">
          <h1 className="font-display text-xl font-bold tracking-tight">Nouveau mot de passe</h1>
        </CardHeader>
        <CardContent className="p-6 pt-4">
          {!token || !email ? (
            <p className="text-center text-sm text-muted-foreground">
              Ce lien est incomplet. <Link to={loginPath()} className="text-primary underline">Demandez-en un nouveau</Link> depuis la page de connexion.
            </p>
          ) : (
            <form onSubmit={handleSubmit} className="space-y-4">
              <div className="space-y-2">
                <Label htmlFor="new-password">Nouveau mot de passe</Label>
                <Input id="new-password" type="password" autoComplete="new-password" value={password} onChange={(e) => setPassword(e.target.value)} required minLength={8} />
                <p className="text-xs text-muted-foreground">8 caractères minimum.</p>
              </div>
              <div className="space-y-2">
                <Label htmlFor="confirm-password">Confirmer</Label>
                <Input id="confirm-password" type="password" autoComplete="new-password" value={confirmation} onChange={(e) => setConfirmation(e.target.value)} required />
              </div>
              {error && <p role="alert" className="text-sm text-destructive">{error}</p>}
              <Button type="submit" className="w-full" disabled={isSubmitting}>
                {isSubmitting && <Loader2 className="h-4 w-4 animate-spin mr-2" />}
                Enregistrer
              </Button>
            </form>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
