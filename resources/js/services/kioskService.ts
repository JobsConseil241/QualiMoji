import api from '@/lib/api';

export interface KioskQuestion {
    sentiment: string;
    emoji: string;
    label: string;
    question: string;
    options: { id: string; label: string; order: number }[];
    allowFreeText: boolean;
    isActive: boolean;
}

export async function fetchKioskConfig(branchId: string) {
    const { data } = await api.get(`/kiosk/config/${branchId}`);

    const raw = data.kiosk_config;
    const org = data.organization ?? {};
    const branch = data.branch ?? {};
    const questionConfigs = data.question_configs ?? [];
    const openQuestions = data.open_questions ?? [];
    const rawZones = data.zones ?? [];
    const zones = rawZones.map((z: any) => ({
        key: z.key,
        label: z.label,
        icon: z.icon ?? null,
        negativeOptions: Array.isArray(z.negative_options) ? z.negative_options : [],
        positiveOptions: Array.isArray(z.positive_options) ? z.positive_options : [],
        allowFreeText: z.allow_free_text ?? true,
    }));
    const questionnaireMode = data.questionnaire_mode ?? 'quadrimoji';

    const DEFAULT_SENTIMENTS: KioskQuestion[] = [
        { sentiment: 'very_happy', emoji: '😍', label: 'Très satisfait', question: '', options: [], allowFreeText: false, isActive: true },
        { sentiment: 'happy', emoji: '😊', label: 'Satisfait', question: '', options: [], allowFreeText: false, isActive: true },
        { sentiment: 'neutral', emoji: '😐', label: 'Neutre', question: '', options: [], allowFreeText: false, isActive: true },
        { sentiment: 'unhappy', emoji: '😕', label: 'Insatisfait', question: '', options: [], allowFreeText: false, isActive: true },
        { sentiment: 'very_unhappy', emoji: '😡', label: 'Très insatisfait', question: '', options: [], allowFreeText: false, isActive: true },
    ];

    // Transform question_configs to KioskQuestion[]
    const mapped: KioskQuestion[] = questionConfigs
        .filter((q: any) => q.is_active !== false)
        .map((q: any) => ({
            sentiment: q.sentiment,
            emoji: q.emoji ?? (({ very_happy: '😍', happy: '😊', neutral: '😐', unhappy: '😕', very_unhappy: '😡' } as Record<string, string>)[q.sentiment] || '🙂'),
            label: q.label ?? q.sentiment,
            question: q.question ?? '',
            options: Array.isArray(q.options)
                ? q.options.map((o: any, i: number) => ({
                    id: o.id ?? String(i),
                    label: o.label ?? '',
                    order: o.order ?? i,
                }))
                : [],
            allowFreeText: q.allow_free_text ?? true,
            isActive: q.is_active ?? true,
        }));

    // In Open mode the backend returns no question_configs; fall back to the
    // default 4 sentiments so the initial smiley selector still renders.
    // In Quadrimoji mode with an empty config (fresh branch override), do the
    // same so the kiosk is never blank.
    const questions: KioskQuestion[] = mapped.length > 0 ? mapped : DEFAULT_SENTIMENTS;

    // Build unified config object expected by Kiosk component
    const config = {
        welcomeMessage: raw?.welcome_message ?? 'Comment évaluez-vous votre expérience ?',
        startButtonText: raw?.start_button_text ?? 'Donner mon avis',
        inactivityTimeout: raw?.inactivity_timeout ?? 30,
        screensaverDelay: raw?.screensaver_delay ?? 60,
        autoResetDelay: raw?.auto_reset_delay ?? 10,
        screensaverEnabled: raw?.screensaver_enabled ?? true,
        soundsEnabled: raw?.sounds_enabled ?? false,
        hapticEnabled: raw?.haptic_enabled ?? true,
        offlineModeEnabled: raw?.offline_mode_enabled ?? true,
        wizardIntroMessages: raw?.wizard_intro_messages ?? {},
        screensaverSlides: (raw?.screensaver_slides ?? []).map((s: any) => ({
            id: s.id ?? crypto.randomUUID(),
            imageUrl: s.imageUrl ?? s.image_url ?? '',
            title: s.title ?? '',
            subtitle: s.subtitle ?? '',
            order: s.order ?? 0,
        })),
        footerText: raw?.footer_text ?? 'Propulsé par QualityHub',
        branchName: branch.name ?? '',
        questions,
        branding: {
            orgName: org.name ?? '',
            logoUrl: org.logo_url ?? null,
            primaryColor: org.primary_color ?? '#3b82f6',
            logoSize: org.kiosk_logo_size ?? 'medium',
            logoPosition: org.kiosk_logo_position ?? 'center',
            showOrgName: org.kiosk_show_org_name ?? true,
            showBranchName: org.kiosk_show_branch_name ?? true,
        },
        questionnaireMode,
        openQuestions,
        zones,
    };

    return {
        config,
        questionConfigs: questions,
        organization: org,
        branch,
    };
}

export async function submitKioskFeedback(feedback: {
    branchId: string;
    sentiment: string;
    zoneArea?: string;
    followUpResponses?: any;
    customerName?: string;
    customerEmail?: string;
    customerPhone?: string;
    wantsCallback?: boolean;
}) {
    const { data } = await api.post('/kiosk/feedback', {
        branch_id: feedback.branchId,
        sentiment: feedback.sentiment,
        zone_area: feedback.zoneArea,
        follow_up_responses: feedback.followUpResponses,
        customer_name: feedback.customerName,
        customer_email: feedback.customerEmail,
        customer_phone: feedback.customerPhone,
        wants_callback: feedback.wantsCallback,
    });
    return data.feedback ?? data;
}

export async function syncOfflineFeedbacks(feedbacks: any[]) {
    const { data } = await api.post('/kiosk/sync', { feedbacks });
    return data;
}
