import { useCallback, useEffect, useState } from 'react';
import BranchContentEditor from '@/components/settings/BranchContentEditor';
import { BranchOverridePanel } from '@/components/settings/BranchOverridePanel';
import { useToast } from '@/hooks/use-toast';
import api from '@/lib/api';
import type { BranchModeEntry, QuestionnaireMode } from '@/types/questionnaire';

/** Questionnaire d'un seul lieu, pour les responsables sans accès aux paramètres de l'entreprise. */
export function BranchQuestionnaire({ branchId }: { branchId: string }) {
  const { toast } = useToast();
  const [orgMode, setOrgMode] = useState<QuestionnaireMode>('quadrimoji');
  const [branch, setBranch] = useState<BranchModeEntry | null>(null);
  const [editing, setEditing] = useState<QuestionnaireMode | null>(null);

  const load = useCallback(async () => {
    const { data } = await api.get('/settings/questionnaire-mode');
    setOrgMode(data.org_mode);
    setBranch(data.branches.find((entry: BranchModeEntry) => entry.branch_id === branchId) ?? null);
  }, [branchId]);

  useEffect(() => { load().catch(() => setBranch(null)); }, [load]);

  const setMode = async (mode: QuestionnaireMode | null) => {
    try {
      await api.put('/settings/questionnaire-mode', { mode, branch_id: branchId });
      await load();
      toast({ title: 'Questionnaire mis à jour' });
    } catch (e: any) {
      toast({ title: 'Erreur', description: e?.response?.data?.message, variant: 'destructive' });
    }
  };

  if (!branch) return null;
  return (
    <>
      <BranchOverridePanel
        orgMode={orgMode} branches={[branch]}
        onOverride={(_, mode) => setMode(mode)} onRestoreInherit={() => setMode(null)}
        onEditContent={(_, mode) => setEditing(mode)}
      />
      {editing && (
        <BranchContentEditor branchId={branchId} branchName={branch.name} effectiveMode={editing} open onClose={() => setEditing(null)} onSaved={load} />
      )}
    </>
  );
}
