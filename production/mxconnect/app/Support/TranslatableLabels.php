<?php

namespace App\Support;

/**
 * Libellés affichés depuis des listes PHP (constantes) et traduits à l'affichage par __()
 * (multilingue M2, 2026-11-28). Ce registre permet au test de complétude de vérifier que chacun
 * existe dans lang/fr.json et dans chaque langue livrée. Toute nouvelle liste affichée et
 * traduite doit être ajoutée ici.
 */
class TranslatableLabels
{
    /** Listes du réseau social et du portail adhérent (M2). */
    public const LISTS = [
        [\App\Support\JsTranslations::class, 'SOCIAL'],   // textes du JavaScript du réseau (M2b)
        [\App\Services\Social\EditorialService::class, 'CALENDAR_STATUSES'],   // calendrier éditorial (N6)
        [\App\Services\Tenant\SignalBoardService::class, 'STATUSES'], [\App\Models\Tenant\Alert::class, 'DECISIONS'],   // tableau des signaux (2027.01.11)
        [\App\Http\Controllers\Tenant\AccountingStatementController::class, 'SHEET_GROUPS'],   // rubriques du bilan (écran et export)
        [\App\Http\Controllers\Tenant\BillingController::class, 'RIGHTS'], [\App\Http\Controllers\Tenant\BillingController::class, 'INVOICE_STATUSES'],   // Facturation (retests phase 7)
        // Back-office des mutuelles (M3a, 2026-11-30)
        [\App\Support\TenantNav::class, 'ROLE_LABELS'], [\App\Support\TenantNav::class, 'ROLE_DESCRIPTIONS'],
        [\App\Support\CatalogLabels::class, 'STATUSES'], [\App\Support\CatalogLabels::class, 'PERIODICITIES'], [\App\Services\Tenant\CoverageEngine::class, 'STATUSES'], [\App\Models\Tenant\ProviderConvention::class, 'TYPES'],
        [\App\Models\Tenant\CoverageRule::class, 'BENEFICIARY_CATEGORIES'], [\App\Models\Tenant\Preauthorization::class, 'REVIEWS'],
        [\App\Models\Tenant\CoverageLimit::class, 'SCOPES'], [\App\Models\Tenant\CoverageLimit::class, 'HOLDERS'],
        [\App\Models\Tenant\ServiceCategory::class, 'FAMILIES'], [\App\Models\Tenant\Ceiling::class, 'PERIODS'],
        [\App\Models\Tenant\CoverageException::class, 'STATUSES'], [\App\Models\Tenant\CoverageException::class, 'KINDS'],
        [\App\Support\SocialDomains::class, 'ALL'],
        [\App\Models\Social\Post::class, 'TYPES'], [\App\Models\Social\Post::class, 'MEMBER_TYPES'],
        [\App\Models\Social\Post::class, 'ACTIVITY_CATEGORIES'], [\App\Models\Social\Post::class, 'REACTIONS'], [\App\Models\Social\EventSetting::class, 'FORMATS'], [\App\Models\Social\FaqEntry::class, 'TOPICS'], [\App\Http\Controllers\Social\MutualController::class, 'TABS'], [\App\Models\Social\ModerationLog::class, 'ACTIONS'], [\App\Models\Social\ModerationLog::class, 'ACTORS'], [\App\Http\Controllers\Network\AnalyticsController::class, 'POSITIONS'], [\App\Models\Central\ReportSubscription::class, 'STATUSES'], [\App\Models\Partner\PartnerApplication::class, 'KINDS'], [\App\Models\Partner\PartnerApplication::class, 'STATUSES'], [\App\Models\Partner\PartnerProfile::class, 'STATUSES'], [\App\Models\Central\CamPayTransaction::class, 'STATUSES'], [\App\Models\Central\CamPayTransaction::class, 'PURPOSES'], [\App\Models\Partner\PartnerPayout::class, 'STATUSES'], [\App\Models\Central\PaymentGatewaySetting::class, 'MODES'], [\App\Models\Partner\PartnerContractVersion::class, 'STATUSES'], [\App\Models\Partner\PartnerProspect::class, 'KINDS'], [\App\Models\Partner\PartnerProspect::class, 'STAGES'], [\App\Models\Partner\PartnerMutualLink::class, 'STATUSES'], [\App\Models\Partner\PartnerMutualLink::class, 'SOURCES'], [\App\Models\Partner\PartnerCommission::class, 'STATUSES'], [\App\Models\Partner\PartnerCommission::class, 'KINDS'], [\App\Models\Partner\PartnerCommissionPayment::class, 'METHODS'], [\App\Models\Partner\PartnerCampaign::class, 'STATUSES'], [\App\Models\Social\AccountDevice::class, 'TYPES'], [\App\Models\Social\AccountDevice::class, 'MODES'], [\App\Models\Social\AccountDevice::class, 'NETWORKS'], [\App\Models\Social\AccountDevice::class, 'GENDERS'], [\App\Services\AccountsDashboardService::class, 'PERIODS'], [\App\Services\AccountsDashboardService::class, 'STATUSES'], [\App\Services\AccountsDashboardService::class, 'PUSH'], [\App\Models\Social\ScheduledPost::class, 'STATUSES'], [\App\Models\Social\ScheduledPost::class, 'SOURCES'],
        [\App\Models\Social\AdhesionRequest::class, 'STATUSES'], [\App\Models\Social\AdhesionRequest::class, 'RELATIONS'],
        [\App\Models\Social\AdhesionRequest::class, 'DOC_KINDS'],
        [\App\Models\Social\BetaFeedback::class, 'CATEGORIES'], [\App\Models\Social\ContactRequest::class, 'SUBJECTS'],
        [\App\Models\Social\LegalDocument::class, 'TYPES'], [\App\Models\Social\LegalDocument::class, 'ACTIONS'],
        [\App\Models\Social\LegalAcceptance::class, 'ACTIONS'],
        [\App\Models\Social\MutualProfile::class, 'CATEGORIES'],
        [\App\Models\Social\Opportunity::class, 'CATEGORIES'], [\App\Models\Social\Opportunity::class, 'CONTRACTS'],
        [\App\Models\Social\Opportunity::class, 'WORKPLACES'], [\App\Models\Social\Opportunity::class, 'AVAILABILITIES'],
        [\App\Models\Social\Opportunity::class, 'APPLY_MODES'],
        [\App\Models\Social\PageAdmin::class, 'ROLES'], [\App\Models\Social\Poll::class, 'DURATIONS'],
        [\App\Models\Social\Project::class, 'PHASES'], [\App\Models\Social\Project::class, 'STATUSES'],
        [\App\Models\Social\Report::class, 'REASONS'],
        [\App\Models\Social\SocialRequest::class, 'KINDS'], [\App\Models\Social\SocialRequest::class, 'ENGAGEMENT_TYPES'],
        [\App\Models\Social\SocialRequest::class, 'SUPPORT_TYPES'], [\App\Models\Social\SocialRequest::class, 'STATUSES'],
        [\App\Models\Social\Sponsorship::class, 'STATUSES'], [\App\Models\Social\Sponsorship::class, 'CTA'],
        [\App\Http\Controllers\Social\AccountController::class, 'INTERESTS'],
        [\App\Http\Controllers\Social\DiscoverController::class, 'TABS'],
        [\App\Models\Tenant\Complaint::class, 'CATEGORIES'], [\App\Models\Tenant\Complaint::class, 'STATUS_LABELS'],
        [\App\Models\Tenant\MemberChangeRequest::class, 'KINDS'], [\App\Models\Tenant\MemberChangeRequest::class, 'STATUSES'],
        [\App\Services\Tenant\MemberSelfService::class, 'PRESTATION_STATUS'], [\App\Services\Tenant\MemberSelfService::class, 'SCHEDULE_STATUS'],
        // Back-office de la mutuelle (M3b)
        [\App\Models\Tenant\AccountingEntry::class, 'KINDS'], [\App\Models\Tenant\AccountingEntry::class, 'STATUSES'],
        [\App\Models\Tenant\ContributionPayment::class, 'MODES'], [\App\Http\Controllers\Tenant\RetentionController::class, 'STATUS_LABELS'], [\App\Http\Controllers\Tenant\EngagementController::class, 'TABS'],
        [\App\Models\Tenant\ProviderInvoice::class, 'STATUSES'], [\App\Models\Tenant\ProviderInvoiceLine::class, 'STATUSES'],
        [\App\Models\Tenant\InvoiceEvent::class, 'LABELS'], [\App\Models\Tenant\Preauthorization::class, 'STATUSES'],
        [\App\Support\RightsStatus::class, 'HINTS'],
        [\App\Services\Tenant\PilotageService::class, 'STATUSES'], [\App\Services\TestDataResetService::class, 'LABELS'],
        [\App\Support\HealthAccessLog::class, 'LABELS'], [\App\Http\Controllers\Tenant\AuditController::class, 'EVENTS'], [\App\Http\Controllers\Tenant\AuditController::class, 'OBJECTS'], [\App\Models\Tenant\DispensationLine::class, 'REASONS'],
        [\App\Services\Tenant\ProviderBillingService::class, 'MODES'],
        // Espace prestataire central (M4)
        [\App\Support\ProviderAccess::class, 'ROLES'], [\App\Support\ProviderAccess::class, 'PERMISSIONS'],
        [\App\Models\Provider\ProviderDocument::class, 'KINDS'], [\App\Models\Provider\ProviderAffiliation::class, 'STATUSES'],
        [\App\Http\Controllers\Provider\EstablishmentController::class, 'DAYS'],
        // Équipe du réseau (écosystème, phase 2, lot S1)
        [\App\Support\NetworkAccess::class, 'ROLES'],
        // Organisations et affiliations (lot S2, 2026-12-07)
        [\App\Models\Central\Organization::class, 'TYPES'],
        [\App\Models\Central\Organization::class, 'LEVELS'],
        [\App\Models\Central\Organization::class, 'STATUSES'],
        [\App\Models\Central\OrganizationMutualLink::class, 'STATUSES'],
        [\App\Models\Central\OrganizationMutualLink::class, 'KINDS'],
        [\App\Models\Central\SupervisionMission::class, 'THEMES'], [\App\Models\Central\SupervisionMission::class, 'STATUSES'],
        [\App\Models\Central\SupervisionRecommendation::class, 'STATUSES'], [\App\Models\Central\SupervisionRecommendation::class, 'PRIORITIES'],
        [\App\Models\Central\SupervisionMessage::class, 'SYSTEM'],
        [\App\Models\Tenant\CollectiveContract::class, 'STATUSES'],
        [\App\Models\Tenant\CollectiveRequest::class, 'KINDS'], [\App\Models\Tenant\CollectiveRequest::class, 'STATUSES'],
        [\App\Models\Tenant\CollectiveCall::class, 'STATUSES'], [\App\Models\Tenant\CollectiveCall::class, 'SCOPES'], [\App\Models\Tenant\CollectiveCallPayment::class, 'MODES'],
        // Produits, modules et abonnements (lot S3, 2026-12-08)
        [\App\Support\ProductCatalog::class, 'STATES'],
        [\App\Models\Central\BillingSubscription::class, 'STATUSES'],
        // « Mes espaces » (lot S4, 2026-12-09)
        [\App\Models\Central\AccountLink::class, 'KINDS'],
        // Messagerie par dossier et réclamations (lot P1, 2026-12-10)
        [\App\Models\Tenant\CaseThread::class, 'KINDS'],
        [\App\Models\Tenant\CaseThread::class, 'CATEGORIES'],
        [\App\Models\Tenant\CaseThread::class, 'STATUSES'],
        [\App\Models\Tenant\GovernanceBody::class, 'KINDS'],
        [\App\Models\Tenant\BodyMandate::class, 'ROLES'],
        [\App\Models\Tenant\GovernanceMeeting::class, 'KINDS'],
        [\App\Models\Tenant\GovernanceMeeting::class, 'STATUSES'],
        [\App\Models\Tenant\OfficialDocument::class, 'CATEGORIES'],
        [\App\Models\Tenant\HospitalStay::class, 'KINDS'],
        [\App\Models\Tenant\HospitalStay::class, 'STATUSES'],
        [\App\Models\Tenant\StockOutage::class, 'STATUSES'],
        [\App\Models\Tenant\CaseMessage::class, 'SYSTEM'],
    ];

    /** Tous les textes (chaînes) de ces listes, à plat et sans doublon. */
    public static function all(): array
    {
        $out = [];
        foreach (self::LISTS as [$class, $const]) {
            $name = $class . '::' . $const;
            if (! defined($name)) {
                continue;
            }
            $values = constant($name);
            array_walk_recursive($values, function ($s) use (&$out) {
                if (is_string($s) && preg_match('/\p{L}/u', $s) && ! in_array($s, ['accept', 'acknowledge'], true)) {
                    $out[$s] = true;
                }
            });
        }

        // Libellés portés par des clés de tableau ou des méthodes (menu, cartes des paramètres, matrice des droits).
        foreach (self::extra() as $s) {
            $out[$s] = true;
        }

        return array_keys($out);
    }

    /** Menu du back-office, cartes « Paramètres », rubriques de la page « Rôles et droits ». */
    private static function extra(): array
    {
        $out = [];
        foreach (TenantNav::groups() as $group => $items) {
            $out[] = $group;
            foreach ($items as [$label]) {
                if (! str_starts_with($label, 'mxconnect.')) {
                    $out[] = $label;
                }
            }
        }
        foreach (TenantSettings::SECTIONS as $section => $cards) {
            $out[] = $section;
            foreach ($cards as [$title, $desc]) {
                $out[] = $title;
                $out[] = $desc;
            }
        }
        // Réglages de la politique pharmaceutique [libellé, type] : seul le libellé est un texte.
        foreach (\App\Models\Tenant\MutualSetting::KEYS as [$label]) {
            $out[] = $label;
        }
        // Intitulés des états comptables [route, libellé] : seul le libellé est un texte.
        foreach (\App\Http\Controllers\Tenant\AccountingStatementController::STATEMENTS as [, $label]) {
            $out[] = $label;
        }
        // Listes à deux colonnes [libellé, teinte] : seul le libellé est un texte.
        foreach ([\App\Support\RightsStatus::LABELS, \App\Models\Tenant\Medicine::CATEGORIES] as $list) {
            foreach ($list as [$label]) {
                $out[] = $label;
            }
        }
        array_push($out, ...\App\Support\ProductCatalog::labels());
        foreach (TenantAccess::SUMMARY as $section => $actions) {
            $out[] = $section;
            foreach ($actions as $label) {
                $out[] = $label;
            }
        }

        // Groupes de droits de l'espace prestataire (clés du tableau).
        foreach (array_keys(ProviderAccess::PERMISSIONS) as $group) {
            $out[] = $group;
        }
        // Rôles de l'espace organisation, par type d'organisation (lot F1).
        foreach (\App\Support\OrganizationAccess::ROLES as $roles) {
            array_push($out, ...array_values($roles));
        }
        foreach (\App\Support\OrganizationApi::SCOPES as $scopes) {   // portées de l'API des organisations (lot I1)
            array_push($out, ...array_values($scopes));
        }

        return $out;
    }
}
