<?php

namespace App\Enums;

enum SupportDutyType: string
{
    case SupportSession = 'support_session';
    case HousingCheck = 'housing_check';
    case SupportPlanReview = 'support_plan_review';
    case RiskAssessmentReview = 'risk_assessment_review';
    case ResidentReview = 'resident_review';

    public function label(): string
    {
        return match ($this) {
            self::SupportSession => 'Support session (RH13)',
            self::HousingCheck => 'Housing management check (RH14)',
            self::SupportPlanReview => 'Support plan review (RH11)',
            self::RiskAssessmentReview => 'Risk assessment review (RH9 and RH10)',
            self::ResidentReview => 'Resident review (RH12)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::SupportSession => 'Support sessions',
            self::HousingCheck => 'Housing management checks',
            self::SupportPlanReview => 'Support plan reviews',
            self::RiskAssessmentReview => 'Risk assessment reviews',
            self::ResidentReview => 'Resident reviews',
        };
    }

    public function isWeekly(): bool
    {
        return $this === self::SupportSession || $this === self::HousingCheck;
    }

    /**
     * @return list<string>
     */
    public function rhCodes(): array
    {
        return match ($this) {
            self::SupportSession => ['RH13'],
            self::HousingCheck => ['RH14'],
            self::SupportPlanReview => ['RH11'],
            self::RiskAssessmentReview => ['RH9', 'RH10'],
            self::ResidentReview => ['RH12'],
        };
    }

    public function templateKey(): string
    {
        return match ($this) {
            self::SupportSession => DocumentTemplateKey::SupportSessionRecord->value,
            self::HousingCheck => DocumentTemplateKey::SupportContactLog->value,
            self::SupportPlanReview => DocumentTemplateKey::SupportPlan->value,
            self::RiskAssessmentReview => DocumentTemplateKey::RiskAssessment->value,
            self::ResidentReview => DocumentTemplateKey::ResidentReviewForm->value,
        };
    }

    public function referenceCode(): string
    {
        return $this->rhCodes()[0];
    }
}
