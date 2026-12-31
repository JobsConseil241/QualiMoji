import { terms } from '@/lib/terms';
import * as XLSX from 'xlsx';
import { jsPDF } from 'jspdf';
import autoTable from 'jspdf-autotable';
import { format } from 'date-fns';
import { fr } from 'date-fns/locale';

function extractComment(followUpResponses: any, openQuestionsMap?: Record<string, any>): string {
  if (!followUpResponses) return '';
  // Open mode: array of {question_id, type, answer, other_texts?}
  if (Array.isArray(followUpResponses)) {
    return followUpResponses
      .map((r: any) => {
        const q = openQuestionsMap?.[r.question_id];
        const opts: any[] = Array.isArray(q?.options) ? q.options : [];
        const labelOf = (id: string) => opts.find((o: any) => o.id === id)?.label ?? id;
        const a = r?.answer;
        let base: string | null = null;
        if (a === null || a === undefined) base = null;
        else if (Array.isArray(a)) base = a.map(labelOf).join(', ');
        else if (typeof a === 'string' && opts.length) base = labelOf(a);
        else base = String(a);
        const other = r?.other_texts && typeof r.other_texts === 'object'
          ? Object.values(r.other_texts).filter((t) => typeof t === 'string' && t.trim() !== '').join(' / ')
          : '';
        if (!base && !other) return null;
        const qLabel = q?.label ? `${q.label} : ` : '';
        if (other) return base ? `${qLabel}${base} (autre : ${other})` : `${qLabel}autre : ${other}`;
        return `${qLabel}${base}`;
      })
      .filter((v: string | null) => v !== null && v !== '')
      .join(' | ');
  }
  // Quadrimoji object shape
  return followUpResponses.freeText
    || followUpResponses.comment
    || followUpResponses.selectedOptions?.join(', ')
    || '';
}

export interface ReportData {
  title: string;
  type: 'daily' | 'weekly' | 'monthly' | 'custom';
  period: { start: Date; end: Date };
  generatedAt: Date;
  summary: {
    totalFeedbacks: number;
    averageSatisfaction: number;
    satisfactionTrend: number;
    totalAlerts: number;
    positiveRate: number;
    negativeRate: number;
  };
  branches?: {
    name: string;
    satisfaction: number;
    feedbacks: number;
    alerts: number;
    trend: number;
  }[];
  feedbacks?: {
    date: string;
    branch: string;
    score: number;
    sentiment: string;
    comment: string;
    category: string;
  }[];
  alerts?: {
    date: string;
    branch: string;
    type: string;
    message: string;
    status: string;
  }[];
  sentimentBreakdown?: {
    label: string;
    count: number;
    percentage: number;
  }[];
}

export interface ReportHistoryEntry {
  id: string;
  title: string;
  type: string;
  generatedAt: string;
  period: string;
  format: 'excel' | 'pdf';
}

/* ─── Excel ─── */
export function exportToExcel(data: ReportData, filename: string, orgName?: string) {
  const wb = XLSX.utils.book_new();

  // Summary sheet
  const summaryRows = [
    ['Organisation', orgName || 'QualiMoji'],
    ['Rapport', data.title],
    ['Période', `${format(data.period.start, 'dd/MM/yyyy')} - ${format(data.period.end, 'dd/MM/yyyy')}`],
    ['Généré le', format(data.generatedAt, 'dd/MM/yyyy HH:mm', { locale: fr })],
    [],
    ['RÉSUMÉ'],
    ['Total feedbacks', data.summary.totalFeedbacks],
    ['Satisfaction moyenne', `${data.summary.averageSatisfaction}%`],
    ['Tendance', `${data.summary.satisfactionTrend > 0 ? '+' : ''}${data.summary.satisfactionTrend}%`],
    ['Alertes', data.summary.totalAlerts],
    ['Taux positif', `${data.summary.positiveRate}%`],
    ['Taux négatif', `${data.summary.negativeRate}%`],
  ];
  const wsSummary = XLSX.utils.aoa_to_sheet(summaryRows);
  wsSummary['!cols'] = [{ wch: 22 }, { wch: 40 }];
  XLSX.utils.book_append_sheet(wb, wsSummary, 'Résumé');

  // Branches sheet
  if (data.branches?.length) {
    const hasZone = data.branches.some((b: any) => b.zone);
    const branchHeader = hasZone
      ? ['Zone', terms().One, 'Satisfaction', 'Feedbacks', 'Alertes', 'Tendance (%)']
      : [terms().One, 'Satisfaction', 'Feedbacks', 'Alertes', 'Tendance (%)'];
    const branchRows = data.branches.map((b: any) => hasZone
      ? [b.zone || '—', b.name, `${b.satisfaction}%`, b.feedbacks, b.alerts, b.trend]
      : [b.name, `${b.satisfaction}%`, b.feedbacks, b.alerts, b.trend]
    );
    const wsBranches = XLSX.utils.aoa_to_sheet([branchHeader, ...branchRows]);
    wsBranches['!cols'] = hasZone
      ? [{ wch: 18 }, { wch: 30 }, { wch: 14 }, { wch: 12 }, { wch: 10 }, { wch: 14 }]
      : [{ wch: 30 }, { wch: 14 }, { wch: 12 }, { wch: 10 }, { wch: 14 }];
    XLSX.utils.book_append_sheet(wb, wsBranches, terms().Many.slice(0, 31));
  }

  // Feedbacks sheet
  if (data.feedbacks?.length) {
    const hasZone = data.feedbacks.some((f: any) => f.zone);
    const fbHeader = hasZone
      ? ['Date', 'Zone', terms().One, 'Score', 'Sentiment', 'Catégorie', 'Commentaire']
      : ['Date', terms().One, 'Score', 'Sentiment', 'Catégorie', 'Commentaire'];
    const fbRows = data.feedbacks.map((f: any) => hasZone
      ? [f.date, f.zone || '—', f.branch, f.score, f.sentiment, f.category, f.comment]
      : [f.date, f.branch, f.score, f.sentiment, f.category, f.comment]
    );
    const wsFb = XLSX.utils.aoa_to_sheet([fbHeader, ...fbRows]);
    wsFb['!cols'] = hasZone
      ? [{ wch: 12 }, { wch: 18 }, { wch: 28 }, { wch: 8 }, { wch: 12 }, { wch: 14 }, { wch: 50 }]
      : [{ wch: 12 }, { wch: 28 }, { wch: 8 }, { wch: 12 }, { wch: 14 }, { wch: 50 }];
    XLSX.utils.book_append_sheet(wb, wsFb, 'Feedbacks');
  }

  // Alerts sheet
  if (data.alerts?.length) {
    const aHeader = ['Date', terms().One, 'Type', 'Message', 'Statut'];
    const aRows = data.alerts.map((a) => [a.date, a.branch, a.type, a.message, a.status]);
    const wsAlerts = XLSX.utils.aoa_to_sheet([aHeader, ...aRows]);
    wsAlerts['!cols'] = [{ wch: 12 }, { wch: 28 }, { wch: 10 }, { wch: 50 }, { wch: 12 }];
    XLSX.utils.book_append_sheet(wb, wsAlerts, 'Alertes');
  }

  XLSX.writeFile(wb, `${filename}.xlsx`);
}

/* ─── PDF ─── */
export function exportToPDF(data: ReportData, template: 'daily' | 'weekly' | 'monthly' | 'custom', orgName?: string) {
  const doc = new jsPDF('p', 'mm', 'a4');
  const pageW = doc.internal.pageSize.getWidth();
  let y = 15;

  // Header
  doc.setFillColor(14, 116, 144); // primary color
  doc.rect(0, 0, pageW, 35, 'F');
  doc.setTextColor(255, 255, 255);
  doc.setFontSize(18);
  doc.setFont('helvetica', 'bold');
  doc.text(orgName || 'QualiMoji', 15, 15);
  doc.setFontSize(10);
  doc.setFont('helvetica', 'normal');
  doc.text('Rapport Qualité', 15, 22);
  doc.setFontSize(12);
  doc.setFont('helvetica', 'bold');
  doc.text(data.title, pageW - 15, 15, { align: 'right' });
  doc.setFontSize(9);
  doc.setFont('helvetica', 'normal');
  doc.text(
    `${format(data.period.start, 'dd MMM yyyy', { locale: fr })} — ${format(data.period.end, 'dd MMM yyyy', { locale: fr })}`,
    pageW - 15, 22, { align: 'right' }
  );
  doc.text(`Généré le ${format(data.generatedAt, 'dd/MM/yyyy à HH:mm', { locale: fr })}`, pageW - 15, 29, { align: 'right' });

  y = 45;
  doc.setTextColor(30, 41, 59);

  // Executive Summary
  doc.setFontSize(14);
  doc.setFont('helvetica', 'bold');
  doc.text('Résumé Exécutif', 15, y);
  y += 8;

  const summaryItems = [
    ['Total feedbacks', String(data.summary.totalFeedbacks)],
    ['Satisfaction moyenne', `${data.summary.averageSatisfaction}%`],
    ['Tendance', `${data.summary.satisfactionTrend > 0 ? '+' : ''}${data.summary.satisfactionTrend}%`],
    ['Alertes actives', String(data.summary.totalAlerts)],
    ['Taux positif', `${data.summary.positiveRate}%`],
    ['Taux négatif', `${data.summary.negativeRate}%`],
  ];

  autoTable(doc, {
    startY: y,
    head: [['Indicateur', 'Valeur']],
    body: summaryItems,
    theme: 'grid',
    headStyles: { fillColor: [14, 116, 144], fontSize: 9 },
    bodyStyles: { fontSize: 9 },
    margin: { left: 15, right: 15 },
    tableWidth: 'auto',
  });

  y = (doc as any).lastAutoTable.finalY + 12;

  // Sentiment breakdown
  if (data.sentimentBreakdown?.length) {
    doc.setFontSize(14);
    doc.setFont('helvetica', 'bold');
    doc.text('Répartition des sentiments', 15, y);
    y += 8;

    autoTable(doc, {
      startY: y,
      head: [['Sentiment', 'Nombre', 'Pourcentage']],
      body: data.sentimentBreakdown.map((s) => [s.label, String(s.count), `${s.percentage}%`]),
      theme: 'grid',
      headStyles: { fillColor: [14, 116, 144], fontSize: 9 },
      bodyStyles: { fontSize: 9 },
      margin: { left: 15, right: 15 },
    });

    y = (doc as any).lastAutoTable.finalY + 12;
  }

  // Branches table
  if (data.branches?.length) {
    if (y > 220) { doc.addPage(); y = 20; }
    doc.setFontSize(14);
    doc.setFont('helvetica', 'bold');
    doc.text(`Détail par ${terms().one}`, 15, y);
    y += 8;

    const bHasZone = data.branches.some((b: any) => b.zone);
    autoTable(doc, {
      startY: y,
      head: [bHasZone
        ? ['Zone', terms().One, 'Satisfaction', 'Feedbacks', 'Alertes', 'Tendance']
        : [terms().One, 'Satisfaction', 'Feedbacks', 'Alertes', 'Tendance']
      ],
      body: data.branches.map((b: any) => bHasZone
        ? [b.zone || '—', b.name, `${b.satisfaction}%`, String(b.feedbacks), String(b.alerts), `${b.trend > 0 ? '+' : ''}${b.trend}%`]
        : [b.name, `${b.satisfaction}%`, String(b.feedbacks), String(b.alerts), `${b.trend > 0 ? '+' : ''}${b.trend}%`]
      ),
      theme: 'striped',
      headStyles: { fillColor: [14, 116, 144], fontSize: 9 },
      bodyStyles: { fontSize: 8 },
      margin: { left: 15, right: 15 },
    });

    y = (doc as any).lastAutoTable.finalY + 12;
  }

  // Feedbacks
  if (data.feedbacks?.length) {
    if (y > 180) { doc.addPage(); y = 20; }
    doc.setFontSize(14);
    doc.setFont('helvetica', 'bold');
    doc.text('Liste des feedbacks', 15, y);
    y += 8;

    const fHasZone = data.feedbacks.some((f: any) => f.zone);
    autoTable(doc, {
      startY: y,
      head: [fHasZone
        ? ['Date', 'Zone', terms().One, 'Score', 'Sentiment', 'Commentaire']
        : ['Date', terms().One, 'Score', 'Sentiment', 'Commentaire']
      ],
      body: data.feedbacks.slice(0, 50).map((f: any) => fHasZone
        ? [f.date, f.zone || '—', f.branch, String(f.score), f.sentiment, f.comment.substring(0, 80)]
        : [f.date, f.branch, String(f.score), f.sentiment, f.comment.substring(0, 80)]
      ),
      theme: 'striped',
      headStyles: { fillColor: [14, 116, 144], fontSize: 8 },
      bodyStyles: { fontSize: 7 },
      margin: { left: 15, right: 15 },
      columnStyles: fHasZone ? { 5: { cellWidth: 50 } } : { 4: { cellWidth: 60 } },
    });

    y = (doc as any).lastAutoTable.finalY + 12;
  }

  // Alerts
  if (data.alerts?.length) {
    if (y > 200) { doc.addPage(); y = 20; }
    doc.setFontSize(14);
    doc.setFont('helvetica', 'bold');
    doc.text('Alertes de la période', 15, y);
    y += 8;

    autoTable(doc, {
      startY: y,
      head: [['Date', terms().One, 'Type', 'Message']],
      body: data.alerts.map((a) => [a.date, a.branch, a.type, a.message]),
      theme: 'striped',
      headStyles: { fillColor: [14, 116, 144], fontSize: 8 },
      bodyStyles: { fontSize: 7 },
      margin: { left: 15, right: 15 },
    });
  }

  // Footer on all pages
  const totalPages = doc.internal.pages.length - 1;
  for (let i = 1; i <= totalPages; i++) {
    doc.setPage(i);
    doc.setFontSize(8);
    doc.setTextColor(150, 150, 150);
    doc.text(
      `${orgName || 'QualiMoji'} — Rapport confidentiel — Page ${i}/${totalPages}`,
      pageW / 2,
      doc.internal.pageSize.getHeight() - 8,
      { align: 'center' }
    );
  }

  doc.save(`${data.title.replace(/\s+/g, '_')}.pdf`);
}

/* ─── Build report data from mock ─── */
export function buildReportData(
  title: string,
  type: ReportData['type'],
  periodStart: Date,
  periodEnd: Date,
  sourceData: {
    branches?: any[];
    stats?: any;
    feedbacks?: any[];
    alerts?: any[];
    zones?: any[];
    openQuestionsMap?: Record<string, any>;
  },
  options?: {
    includeBranches?: boolean;
    includeFeedbacks?: boolean;
    includeAlerts?: boolean;
    includeCharts?: boolean;
    branchIds?: string[];
    sentiments?: string[];
  }
): ReportData {
  const allBranches = sourceData.branches ?? [];
  const allFeedbacks = sourceData.feedbacks ?? [];
  const allAlerts = sourceData.alerts ?? [];
  const allZones = sourceData.zones ?? [];
  const stats = sourceData.stats ?? {};
  const openQuestionsMap = sourceData.openQuestionsMap;

  // Zone lookup by ID
  const zoneMap: Record<string, string> = {};
  allZones.forEach((z: any) => { zoneMap[z.id] = z.name; });
  // Branch to zone name
  const branchZoneMap: Record<string, string> = {};
  allBranches.forEach((b: any) => { if (b.zone_id && zoneMap[b.zone_id]) branchZoneMap[b.id] = zoneMap[b.zone_id]; });

  const filteredBranches = options?.branchIds?.length
    ? allBranches.filter((b: any) => options.branchIds!.includes(b.id))
    : allBranches;

  const sentimentScores: Record<string, number> = { very_happy: 5, happy: 4, neutral: 3, unhappy: 2, very_unhappy: 1 };
  const sentimentLabels: Record<string, string> = { very_happy: 'Très satisfait', happy: 'Satisfait', neutral: 'Neutre', unhappy: 'Insatisfait', very_unhappy: 'Très insatisfait' };

  const filteredFeedbacks = allFeedbacks.filter((f: any) => {
    if (options?.branchIds?.length && !options.branchIds.includes(f.branch_id)) return false;
    if (options?.sentiments?.length && !options.sentiments.includes(f.sentiment)) return false;
    // Filter by date period
    const fbDate = new Date(f.created_at);
    if (fbDate < periodStart || fbDate > periodEnd) return false;
    return true;
  });

  const filteredAlerts2 = allAlerts.filter((a: any) => {
    const aDate = new Date(a.created_at);
    return aDate >= periodStart && aDate <= periodEnd;
  });

  const totalFb = filteredFeedbacks.length;
  const posCount = filteredFeedbacks.filter((f: any) => f.sentiment === 'happy' || f.sentiment === 'very_happy').length;
  const negCount = filteredFeedbacks.filter((f: any) => f.sentiment === 'unhappy' || f.sentiment === 'very_unhappy').length;
  const avgScore = totalFb > 0
    ? filteredFeedbacks.reduce((s: number, f: any) => s + (sentimentScores[f.sentiment] || 3), 0) / totalFb
    : 0;

  // Build sentiment breakdown from filtered feedbacks
  const sentimentCounts: Record<string, number> = {};
  filteredFeedbacks.forEach((f: any) => {
    sentimentCounts[f.sentiment] = (sentimentCounts[f.sentiment] || 0) + 1;
  });

  // Build branch stats from feedbacks
  const branchFbMap: Record<string, any[]> = {};
  filteredFeedbacks.forEach((f: any) => {
    if (!branchFbMap[f.branch_id]) branchFbMap[f.branch_id] = [];
    branchFbMap[f.branch_id].push(f);
  });

  return {
    title,
    type,
    period: { start: periodStart, end: periodEnd },
    generatedAt: new Date(),
    summary: {
      totalFeedbacks: totalFb,
      averageSatisfaction: totalFb > 0 ? Math.round((avgScore / 4) * 100) : 0,
      satisfactionTrend: Math.round((stats.trend ?? 0) * 10) / 10,
      totalAlerts: filteredAlerts2.length,
      positiveRate: totalFb ? Math.round((posCount / totalFb) * 100) : 0,
      negativeRate: totalFb ? Math.round((negCount / totalFb) * 100) : 0,
    },
    branches: options?.includeBranches !== false
      ? filteredBranches.map((b: any) => {
          const bFb = branchFbMap[b.id] || [];
          const bPos = bFb.filter((f: any) => f.sentiment === 'happy' || f.sentiment === 'very_happy').length;
          return {
            zone: branchZoneMap[b.id] || '',
            name: b.name,
            satisfaction: bFb.length > 0 ? Math.round((bPos / bFb.length) * 100) : 0,
            feedbacks: bFb.length,
            alerts: filteredAlerts2.filter((a: any) => a.branch_id === b.id).length,
            trend: 0,
          };
        })
      : undefined,
    feedbacks: options?.includeFeedbacks !== false
      ? filteredFeedbacks.slice(0, 200).map((f: any) => {
          const branch = allBranches.find((b: any) => b.id === f.branch_id);
          return {
            date: format(new Date(f.created_at), 'dd/MM/yyyy'),
            zone: branchZoneMap[f.branch_id] || '',
            branch: branch?.name ?? '',
            score: sentimentScores[f.sentiment] || 3,
            sentiment: sentimentLabels[f.sentiment] || f.sentiment,
            comment: extractComment(f.follow_up_responses, openQuestionsMap),
            category: f.sentiment,
          };
        })
      : undefined,
    alerts: options?.includeAlerts !== false
      ? filteredAlerts2.map((a: any) => ({
          date: format(new Date(a.created_at), 'dd/MM/yyyy'),
          branch: a.branch_name ?? '',
          type: a.type === 'critical' ? 'Critique' : a.type === 'warning' ? 'Attention' : 'Info',
          message: a.message,
          status: a.is_read ? 'Lu' : 'Non lu',
        }))
      : undefined,
    sentimentBreakdown: Object.entries(sentimentCounts).map(([sentiment, count]) => ({
      label: sentimentLabels[sentiment] || sentiment,
      count,
      percentage: totalFb > 0 ? Math.round((count / totalFb) * 100) : 0,
    })),
  };
}
