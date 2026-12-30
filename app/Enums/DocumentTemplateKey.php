<?php

namespace App\Enums;

enum DocumentTemplateKey: string
{
    // RH-numbered templates first (ascending), then unnumbered forms.
    case InitialNeedsAssessment = 'initial_needs_assessment';
    case ExcludedLicenseAgreement = 'excluded_license_agreement';
    case FireSafetyInduction = 'fire_safety_induction';
    case HousingBenefitAuthorisation = 'housing_benefit_authorisation';
    case MissingPersonForm = 'missing_person_form';
    case NilIncomeForm = 'nil_income_form';
    case ServiceChargeNotice = 'service_charge_notice';
    case RiskAssessmentGuidance = 'risk_assessment_guidance';
    case RiskAssessment = 'risk_assessment';
    case StaffRiskAssessment = 'staff_risk_assessment';
    case SupportPlan = 'support_plan';
    case SupportPlanSchedule = 'support_plan_schedule';
    case ResidentReviewForm = 'resident_review_form';
    case SupportSessionRecord = 'support_session_record';
    case SupportContactLog = 'support_contact_log';
    case IncidentReport = 'incident_report';
    case MissedMeetingLetter = 'missed_meeting_letter';
    case WarningLetter = 'warning_letter';
    case FinalWarning = 'final_warning';
    case KnowingYourRights = 'knowing_your_rights';
    case ResidentExitForm = 'resident_exit_form';
    case ListOfInventory = 'list_of_inventory';
    case IdChecklist = 'id_checklist';
    case ReferralForm = 'referral_form';
    case MoveOnPlan = 'move_on_plan';

    public function label(): string
    {
        return match ($this) {
            self::InitialNeedsAssessment => 'Initial Needs Assessment (RH-1)',
            self::ExcludedLicenseAgreement => 'Excluded License Agreement (RH-2)',
            self::FireSafetyInduction => 'Fire Safety Induction (RH-3)',
            self::HousingBenefitAuthorisation => 'Housing Benefit Authorisation Form (RH-4)',
            self::MissingPersonForm => 'Missing Person Form (RH-5)',
            self::NilIncomeForm => 'Nil Income Form (RH-6)',
            self::ServiceChargeNotice => 'Weekly Service Charge Notice (RH-7)',
            self::RiskAssessmentGuidance => 'Risk Assessment Guidance (RH-8)',
            self::RiskAssessment => 'Your Risk Assessment (RH-9)',
            self::StaffRiskAssessment => 'Risk Assessment for Staff Eyes Only (RH-10)',
            self::SupportPlan => 'Your Support Plan (RH-11)',
            self::SupportPlanSchedule => 'Support Plan Schedule',
            self::ResidentReviewForm => 'Resident Review Form (RH-12)',
            self::SupportSessionRecord => 'Support Session Record (RH-13)',
            self::SupportContactLog => 'Support / Contact Log (RH-14)',
            self::IncidentReport => 'Incident Form (RH-15)',
            self::MissedMeetingLetter => 'Missed Meeting Letter (RH-16)',
            self::WarningLetter => 'Warning Letter (RH-17)',
            self::FinalWarning => 'Final Warning for Non-Engagement (RH-18)',
            self::KnowingYourRights => 'Knowing Your Rights (RH-19)',
            self::ResidentExitForm => 'Resident Exit Form (RH-20)',
            self::ListOfInventory => 'List of Inventory (RH-21)',
            self::IdChecklist => 'ID Check List (RH-22)',
            self::ReferralForm => 'Referral & Support Assessment Form',
            self::MoveOnPlan => 'Resident Move-On Plan',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::InitialNeedsAssessment => 'Full initial needs assessment covering health, risk, finances, skills, and equality data.',
            self::ExcludedLicenseAgreement => 'Excluded license agreement with charges, property rules, and signatures.',
            self::FireSafetyInduction => 'Fire safety induction completed with the resident on move-in day.',
            self::HousingBenefitAuthorisation => 'Authorisation for Coventry City Council to discuss Housing Benefit with the provider.',
            self::MissingPersonForm => 'Personal details stored so the provider can act if contact cannot be established.',
            self::NilIncomeForm => 'Nil income declaration with support methods and savings confirmation.',
            self::RiskAssessmentGuidance => 'Answer each guidance question, score the risk with the matrix, and write a management plan when the score is over 5.',
            self::RiskAssessment => 'Resident risk assessment and support-plan scores across key risk areas.',
            self::StaffRiskAssessment => 'Staff-only risk management plans where resident scores are disputed or sensitive.',
            self::SupportPlan => 'Resident support plan with goals, review dates, and engagement commitments.',
            self::SupportPlanSchedule => 'Fixed support plan and schedule PDF with no fields to fill. Download as-is.',
            self::ResidentReviewForm => 'Resident support review covering goals, contact frequency, and next steps.',
            self::SupportSessionRecord => 'Record of a support session, the goal it relates to, and any follow-up.',
            self::SupportContactLog => 'Log of support contacts and welfare checks.',
            self::IncidentReport => 'Incident report with details, witnesses, emergency services, and follow-up.',
            self::MissedMeetingLetter => 'Letter confirming a missed support session and rearranged appointment.',
            self::WarningLetter => 'Written warning for licence agreement breach with meeting details.',
            self::FinalWarning => 'Final warning for missed support sessions with meeting details.',
            self::KnowingYourRights => 'Resident statement of understanding for rights and commitments.',
            self::ResidentExitForm => 'Exit form covering leave reason, belongings, benefits, and follow-up.',
            self::ListOfInventory => 'Property inventory list with item, description, and quantity.',
            self::IdChecklist => 'ID and supporting-document checklist for move-in.',
            self::ReferralForm => 'Referral and support assessment covering needs, health, and consent.',
            self::MoveOnPlan => 'Supported exempt accommodation move-on plan with goals and reviews.',
            self::ServiceChargeNotice => 'Notice of weekly service charge, payment schedule, and bank details.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::InitialNeedsAssessment => 'bx:bx-user-check',
            self::ExcludedLicenseAgreement => 'bx:bx-file',
            self::FireSafetyInduction => 'bx:bx-check-square',
            self::HousingBenefitAuthorisation => 'bx:bx-home-alt',
            self::MissingPersonForm => 'bx:bx-search-alt',
            self::NilIncomeForm => 'bx:bx-wallet',
            self::RiskAssessmentGuidance => 'bx:bx-info-circle',
            self::RiskAssessment => 'bx:bx-shield-quarter',
            self::StaffRiskAssessment => 'bx:bx-show-alt',
            self::SupportPlan => 'bx:bx-target-lock',
            self::SupportPlanSchedule => 'bx:bx-download',
            self::ResidentReviewForm => 'bx:bx-revision',
            self::SupportSessionRecord => 'bx:bx-conversation',
            self::SupportContactLog => 'bx:bx-phone',
            self::IncidentReport => 'bx:bx-first-aid',
            self::MissedMeetingLetter => 'bx:bx-calendar-x',
            self::WarningLetter => 'bx:bx-error',
            self::FinalWarning => 'bx:bx-error-circle',
            self::KnowingYourRights => 'bx:bx-check-shield',
            self::ResidentExitForm => 'bx:bx-log-out',
            self::ListOfInventory => 'bx:bx-list-ul',
            self::IdChecklist => 'bx:bx-id-card',
            self::ReferralForm => 'bx:bx-clipboard',
            self::MoveOnPlan => 'bx:bx-map',
            self::ServiceChargeNotice => 'bx:bx-money',
        };
    }

    public function view(): string
    {
        return 'backend::admin.documents.templates.'.$this->value;
    }

    /**
     * Static templates have no fillable fields. Download/generate the fixed PDF as-is.
     */
    public function isStatic(): bool
    {
        return match ($this) {
            self::SupportPlanSchedule => true,
            default => false,
        };
    }

    /**
     * Tenant "new document" picker. Visual order is the onboarding flow, not RH-number order.
     * Enum case order stays RH-ascending for maintenance. Documents with no source file are omitted.
     *
     * @return list<array{type: 'divider'}|array{type: 'template', key: self, entry: string, label: string, description: string}>
     */
    public static function selectionCatalog(): array
    {
        $item = static function (self $key, string $label, string $entry, ?string $description = null): array {
            return [
                'type' => 'template',
                'key' => $key,
                'entry' => $entry,
                'label' => $label,
                'description' => $description ?? $key->description(),
            ];
        };

        return [
            $item(self::IdChecklist, 'RH22 - ID Documents', 'id_checklist'),
            $item(self::HousingBenefitAuthorisation, 'RH4 - Housing Benefit Info', 'housing_benefit_authorisation'),
            $item(self::InitialNeedsAssessment, 'RH1 - Resident Need Assessment', 'initial_needs_assessment'),
            $item(self::RiskAssessmentGuidance, 'RH8 - Risk Assessment (Guidance Chart)', 'risk_assessment_guidance'),
            $item(self::RiskAssessment, 'RH9 - Risk Assessment', 'risk_assessment'),
            $item(self::StaffRiskAssessment, 'RH10 - Risk Assessment (Override / Staff Assessment)', 'staff_risk_assessment'),
            $item(self::ExcludedLicenseAgreement, 'RH2 - License Agreement', 'excluded_license_agreement'),
            $item(self::ListOfInventory, 'RH21 - Inventory Form', 'list_of_inventory'),
            $item(self::FireSafetyInduction, 'RH3 - Fire Safety Induction', 'fire_safety_induction'),
            $item(self::ServiceChargeNotice, 'RH7 - Weekly Service Charge', 'service_charge_notice'),
            $item(self::NilIncomeForm, 'RH6 - Income Form', 'nil_income_form'),
            $item(self::MissingPersonForm, 'RH5 - Missing Person Form', 'missing_person_form'),
            $item(self::KnowingYourRights, 'RH19 - Know Your Rights Document', 'knowing_your_rights'),
            $item(self::SupportPlan, 'RH11 - Support Plan', 'support_plan'),
            ['type' => 'divider'],
            $item(self::SupportSessionRecord, 'RH13 - Weekly Support Session (2–3 hours/week)', 'support_session_record'),
            $item(self::SupportContactLog, 'RH14 - Contact Support Log (Welfare Checks) (2 times/week)', 'support_contact_log'),
            ['type' => 'divider'],
            $item(
                self::SupportPlan,
                'RH11 - Support Plan (3-Month Review)',
                'support_plan_3_month_review',
                'Same RH11 support plan, completed again at the 3-month review.'
            ),
            $item(
                self::RiskAssessment,
                'RH9 - Risk Assessment (3-Month Review)',
                'risk_assessment_3_month_review',
                'Same RH9 risk assessment, completed again at the 3-month review.'
            ),
            $item(
                self::StaffRiskAssessment,
                'RH10 - Risk Assessment (3-Month Review)',
                'staff_risk_assessment_3_month_review',
                'Same RH10 staff assessment, completed again at the 3-month review.'
            ),
            $item(
                self::ResidentReviewForm,
                'RH12 - Resident Review Form (3-Month Review)',
                'resident_review_form',
                'Resident review completed every 3 months with the support plan and risk assessment reviews.'
            ),
            ['type' => 'divider'],
            $item(self::MissedMeetingLetter, 'RH16 - Missed Meeting', 'missed_meeting_letter'),
            $item(self::IncidentReport, 'RH15 - Incident Reporting Form', 'incident_report'),
            $item(
                self::ReferralForm,
                'Referral Form',
                'referral_form',
                'Uploaded when referred by a third-party agency; not required for self-referrals.'
            ),
            $item(self::ResidentExitForm, 'RH20 - Resident Exit Form', 'resident_exit_form'),
            $item(self::WarningLetter, 'RH17 - Warning Letter', 'warning_letter'),
            $item(self::FinalWarning, 'RH18 - Final Warning Letter', 'final_warning'),
            ['type' => 'divider'],
            $item(self::MoveOnPlan, 'Resident Move-On Plan', 'move_on_plan'),
            $item(self::SupportPlanSchedule, 'Support Plan Schedule', 'support_plan_schedule'),
        ];
    }

    /**
     * Staff-only documents are never signed by the tenant unless staff choose to.
     */
    public function carriesTenantSignature(): bool
    {
        return $this !== self::StaffRiskAssessment;
    }

    public function rhCode(): ?string
    {
        return match ($this) {
            self::InitialNeedsAssessment => 'RH1',
            self::ExcludedLicenseAgreement => 'RH2',
            self::FireSafetyInduction => 'RH3',
            self::HousingBenefitAuthorisation => 'RH4',
            self::MissingPersonForm => 'RH5',
            self::NilIncomeForm => 'RH6',
            self::ServiceChargeNotice => 'RH7',
            self::RiskAssessmentGuidance => 'RH8',
            self::RiskAssessment => 'RH9',
            self::StaffRiskAssessment => 'RH10',
            self::SupportPlan => 'RH11',
            self::ResidentReviewForm => 'RH12',
            self::SupportSessionRecord => 'RH13',
            self::SupportContactLog => 'RH14',
            self::IncidentReport => 'RH15',
            self::MissedMeetingLetter => 'RH16',
            self::WarningLetter => 'RH17',
            self::FinalWarning => 'RH18',
            self::KnowingYourRights => 'RH19',
            self::ResidentExitForm => 'RH20',
            self::ListOfInventory => 'RH21',
            self::IdChecklist => 'RH22',
            self::SupportPlanSchedule, self::ReferralForm, self::MoveOnPlan => null,
        };
    }

    public function rhFolderLabel(): string
    {
        $code = $this->rhCode();

        return $code ? $code.' · '.$this->shortFolderName() : $this->label();
    }

    public function shortFolderName(): string
    {
        return match ($this) {
            self::InitialNeedsAssessment => 'Resident Need Assessment',
            self::ExcludedLicenseAgreement => 'License Agreement',
            self::FireSafetyInduction => 'Fire Safety Induction',
            self::HousingBenefitAuthorisation => 'Housing Benefit Information',
            self::MissingPersonForm => 'Missing Person Form',
            self::NilIncomeForm => 'Income Form',
            self::ServiceChargeNotice => 'Weekly Service Charge',
            self::RiskAssessmentGuidance => 'Risk Assessment Guidance',
            self::RiskAssessment => 'Risk Assessment',
            self::StaffRiskAssessment => 'Risk Assessment for Staff Eyes Only',
            self::SupportPlan => 'Support Plan',
            self::SupportPlanSchedule => 'Support Plan Schedule',
            self::ResidentReviewForm => 'Resident Review Form',
            self::SupportSessionRecord => 'Weekly Support Session',
            self::SupportContactLog => 'Contact Support Log',
            self::IncidentReport => 'Incident Reporting Form',
            self::MissedMeetingLetter => 'Missed Meeting',
            self::WarningLetter => 'Warning Letter',
            self::FinalWarning => 'Final Warning Letter',
            self::KnowingYourRights => 'Know Your Rights',
            self::ResidentExitForm => 'Resident Exit Form',
            self::ListOfInventory => 'Inventory Form',
            self::IdChecklist => 'ID Documents',
            self::ReferralForm => 'Referral Form',
            self::MoveOnPlan => 'Resident Move-On Plan',
        };
    }

    public static function fromRhCode(?string $code): ?self
    {
        $normalized = self::normalizeRhCode($code);

        if ($normalized === null) {
            return null;
        }

        foreach (self::cases() as $case) {
            if ($case->rhCode() === $normalized) {
                return $case;
            }
        }

        return null;
    }

    public static function normalizeRhCode(?string $code): ?string
    {
        if (! is_string($code) || trim($code) === '') {
            return null;
        }

        if (! preg_match('/^RH[\s\-]?(\d{1,2})$/i', trim($code), $matches)) {
            return null;
        }

        $number = (int) $matches[1];

        if ($number < 1 || $number > 22) {
            return null;
        }

        return 'RH'.$number;
    }

    public function filenamePrefix(): string
    {
        return match ($this) {
            self::InitialNeedsAssessment => 'Initial-Needs-Assessment-RH-1',
            self::ExcludedLicenseAgreement => 'Excluded-License-Agreement-RH-2',
            self::FireSafetyInduction => 'Fire-Safety-Induction-RH-3',
            self::HousingBenefitAuthorisation => 'Housing-Benefit-Authorisation-RH-4',
            self::MissingPersonForm => 'Missing-Person-Form-RH-5',
            self::NilIncomeForm => 'Nil-Income-Form-RH-6',
            self::ServiceChargeNotice => 'Weekly-Service-Charge-Notice-RH-7',
            self::RiskAssessmentGuidance => 'Risk-Assessment-Guidance-RH-8',
            self::RiskAssessment => 'Risk-Assessment-RH-9',
            self::StaffRiskAssessment => 'Staff-Risk-Assessment-RH-10',
            self::SupportPlan => 'Support-Plan-RH-11',
            self::SupportPlanSchedule => 'Support-Plan-Schedule',
            self::ResidentReviewForm => 'Resident-Review-Form-RH-12',
            self::SupportSessionRecord => 'Support-Session-Record-RH-13',
            self::SupportContactLog => 'Support-Contact-Log-RH-14',
            self::IncidentReport => 'Incident-Report-RH-15',
            self::MissedMeetingLetter => 'Missed-Meeting-Letter-RH-16',
            self::WarningLetter => 'Warning-Letter-RH-17',
            self::FinalWarning => 'Final-Warning-RH-18',
            self::KnowingYourRights => 'Knowing-Your-Rights-RH-19',
            self::ResidentExitForm => 'Resident-Exit-Form-RH-20',
            self::ListOfInventory => 'List-of-Inventory-RH-21',
            self::IdChecklist => 'ID-Checklist-RH-22',
            self::ReferralForm => 'Referral-Support-Assessment',
            self::MoveOnPlan => 'Move-On-Plan',
        };
    }
}
