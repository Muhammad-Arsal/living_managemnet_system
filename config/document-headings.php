<?php

use App\Enums\DocumentTemplateKey;

/**
 * Subheadings shown above fields on the document forms, worded as in the source Word files.
 *
 * fields:  first field of the section => heading, or ['heading' => ..., 'subheading' => ...]
 * options: checkbox field => [first option of the group => heading]
 *
 * RH-8 is not listed because its headings come from each field's 'section'.
 */
return [

    DocumentTemplateKey::InitialNeedsAssessment->value => [
        'fields' => [
            'preferred_title' => '1. Applicants Details',
            'has_next_of_kin' => '2. Next of Kin Details',
            'uses_substances' => '3. Substance Use',
            'physical_health' => '4. Physical and Mental Health',
            'criminal_convictions' => '5. Legal Status/Behaviour',
            'claims_benefits' => '6. Finances/Income',
            'currently_working' => '7. Enjoy & Achieve',
            'want_leisure_help' => '8. Leisure, Faith & Culture',
            'own_accommodation_before' => '9. Move On',
            'skill_budget' => '10. Independent Living Skills',
            'risk_violence' => '11. Risk Assessment',
            'ethnic_origin' => '12. Ethnic Origin',
            'religion' => '13. Religion',
            'sexual_orientation' => '14. Sexual Orientation',
        ],
    ],

    DocumentTemplateKey::ExcludedLicenseAgreement->value => [
        'fields' => [
            'names' => '"You"',
            'total_core_rent' => [
                'heading' => 'What it Costs to Stay at the Property',
                'subheading' => 'License Charge payments',
            ],
            'electric_meter' => '13. Utilities',
            'licensee_print_name' => 'Schedule 1   Property Rules',
        ],
    ],

    DocumentTemplateKey::FireSafetyInduction->value => [
        'fields' => [
            'nearest_exit_signature' => 'Statement of understanding',
        ],
    ],

    DocumentTemplateKey::NilIncomeForm->value => [
        'fields' => [
            'support_methods' => 'I manage to support myself by:',
        ],
    ],

    DocumentTemplateKey::ServiceChargeNotice->value => [
        'fields' => [
            'service_charge_amount' => 'Weekly Service Charge',
            'payment_day' => 'Payment Due Date',
            'account_name' => 'Payment Details',
        ],
    ],

    DocumentTemplateKey::RiskAssessment->value => [
        'fields' => [
            'review_3_month' => 'Key Review Dates',
            'risk_violence' => 'Identifying risk related behaviour and situations.',
            'detail_1_risk' => 'Understanding risk factors, triggers and how to reduce the risk.',
        ],
    ],

    DocumentTemplateKey::SupportPlan->value => [
        'fields' => [
            'review_3_month' => 'Key Review Dates',
            'what_achieve' => 'Welcome to your Support Plan',
            'short_1_goal' => 'SHORT TERM GOALS',
            'medium_1_goal' => 'MEDIUM TERM GOALS',
            'long_1_goal' => 'LONG TERM GOALS',
            'lived_supported_before' => 'Now we know what your goals are and how we will work together to achieve them.',
        ],
        'options' => [
            'goal_bank' => [
                'st_access_healthcare' => 'SHORT TERM',
                'mt_reduce_debt' => 'MEDIUM TERM',
                'lt_independent_accommodation' => 'LONG TERM',
                'skill_budget' => 'Developing independent living skills can include any of the support needs listed below:',
            ],
        ],
    ],

    DocumentTemplateKey::MissingPersonForm->value => [
        'intro' => [
            'As a service provider we have a duty to act if we have not been able to establish contact with you for a period of time. This generally involves contacting your next of kin, or occasionally filing a missing person’s report to the police. This is always done with your best interests in mind. In order for us to do this effectively we need to store some personal details about you on your file. The details you give will only be used in the circumstances outlined above.',
            'Please provide us with the following details as accurately as possible, to the best of your knowledge. Please advise us if any of the below details change.',
        ],
    ],

    DocumentTemplateKey::ResidentReviewForm->value => [
        'fields' => [
            'happy_with_support' => 'Support Questions',
        ],
    ],

    DocumentTemplateKey::IncidentReport->value => [
        'fields' => [
            'incident_details' => 'Incident details',
            'persons_involved' => 'Name of person/people involved or witness to the incident',
            'emergency_services' => 'Was there emergency service involvement? (Check if relevant)',
        ],
    ],

    DocumentTemplateKey::ReferralForm->value => [
        'fields' => [
            'full_name' => '1. Client Details',
            'current_accommodation' => '2. Current Accommodation',
            'current_circumstances' => '3. Current Circumstances',
            'support_needs' => '4. Support Needs',
            'translation_language' => '5. Health & Risk',
            'referring_agency' => '6. Referrer Details',
            'safeguarding' => '7. Safeguarding',
            'emergency_name' => '8. Emergency Contact',
            'ethnicity' => '9. Equality & Diversity (Optional)',
            'consent' => '10. Consent & Declaration',
            'office_assessment_date' => 'Office Use Only',
        ],
    ],

    DocumentTemplateKey::MoveOnPlan->value => [
        'fields' => [
            'accommodation_type' => 'CURRENT HOUSING SITUATION',
            'housing_goal_type' => 'LONG-TERM HOUSING GOAL',
            'goal_tenancy' => [
                'heading' => 'MOVE-ON OBJECTIVES',
                'subheading' => '1. TENANCY SUSTAINMENT',
            ],
            'goal_living' => ['subheading' => '2. INDEPENDENT LIVING SKILLS'],
            'goal_health' => ['subheading' => '3. HEALTH AND WELLBEING'],
            'goal_employment' => ['subheading' => '4. EMPLOYMENT, EDUCATION OR TRAINING'],
            'goal_financial' => ['subheading' => '5. FINANCIAL STABILITY'],
            'goal_community' => ['subheading' => '6. COMMUNITY ENGAGEMENT'],
            'homefinder_registered' => [
                'heading' => 'HOUSING APPLICATIONS',
                'subheading' => 'Housing Register',
            ],
            'prs_actions' => ['subheading' => 'Private Rented Sector'],
            'barriers' => 'BARRIERS TO MOVE-ON',
            'support_provided' => 'SUPPORT PROVIDED',
            'review_1_date' => 'REVIEW RECORD',
            'moved_out_on' => 'FINAL MOVE-ON OUTCOME',
            'manager_signature' => 'DECLARATION',
        ],
    ],

];
