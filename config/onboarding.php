<?php

use App\Enums\DocumentTemplateKey;

return [

    'template_version' => '1.0',

    /*
     | Exact onboarding sequence. Do not reorder by RH number.
     | RH8 is guidance-only and never counts toward progress.
     */
    'steps' => [
        [
            'number' => 1,
            'code' => 'RH22',
            'name' => 'ID Documents',
            'documents' => [
                [
                    'code' => 'RH22',
                    'key' => DocumentTemplateKey::IdChecklist->value,
                    'role' => 'form',
                    'name' => 'ID Documents',
                ],
            ],
        ],
        [
            'number' => 2,
            'code' => 'RH4',
            'name' => 'Housing Benefit Information',
            'documents' => [
                [
                    'code' => 'RH4',
                    'key' => DocumentTemplateKey::HousingBenefitAuthorisation->value,
                    'role' => 'form',
                    'name' => 'Housing Benefit Information',
                ],
            ],
        ],
        [
            'number' => 3,
            'code' => 'RH1',
            'name' => 'Resident Need Assessment',
            'documents' => [
                [
                    'code' => 'RH1',
                    'key' => DocumentTemplateKey::InitialNeedsAssessment->value,
                    'role' => 'form',
                    'name' => 'Resident Need Assessment',
                ],
            ],
        ],
        [
            'number' => 4,
            'code' => 'RH8, RH9, RH10',
            'name' => 'Risk Assessment',
            'decision' => 'rh10_concerns',
            'documents' => [
                [
                    'code' => 'RH8',
                    'key' => DocumentTemplateKey::RiskAssessmentGuidance->value,
                    'role' => 'guidance',
                    'name' => 'Risk Assessment Guidance',
                ],
                [
                    'code' => 'RH9',
                    'key' => DocumentTemplateKey::RiskAssessment->value,
                    'role' => 'form',
                    'name' => 'Risk Assessment',
                ],
                [
                    'code' => 'RH10',
                    'key' => DocumentTemplateKey::StaffRiskAssessment->value,
                    'role' => 'conditional',
                    'decision' => 'rh10_concerns',
                    'name' => 'Risk Assessment for Staff Eyes Only',
                ],
            ],
        ],
        [
            'number' => 5,
            'code' => 'RH2',
            'name' => 'License Agreement',
            'documents' => [
                [
                    'code' => 'RH2',
                    'key' => DocumentTemplateKey::ExcludedLicenseAgreement->value,
                    'role' => 'form',
                    'name' => 'License Agreement',
                ],
            ],
        ],
        [
            'number' => 6,
            'code' => 'RH21',
            'name' => 'Inventory Form',
            'documents' => [
                [
                    'code' => 'RH21',
                    'key' => DocumentTemplateKey::ListOfInventory->value,
                    'role' => 'form',
                    'name' => 'Inventory Form',
                ],
            ],
        ],
        [
            'number' => 7,
            'code' => 'RH3',
            'name' => 'Fire Safety Induction',
            'documents' => [
                [
                    'code' => 'RH3',
                    'key' => DocumentTemplateKey::FireSafetyInduction->value,
                    'role' => 'form',
                    'name' => 'Fire Safety Induction',
                ],
            ],
        ],
        [
            'number' => 8,
            'code' => 'RH7',
            'name' => 'Weekly Service Charge',
            'documents' => [
                [
                    'code' => 'RH7',
                    'key' => DocumentTemplateKey::ServiceChargeNotice->value,
                    'role' => 'form',
                    'name' => 'Weekly Service Charge',
                ],
            ],
        ],
        [
            'number' => 9,
            'code' => 'RH6',
            'name' => 'Income Form',
            'decision' => 'rh6_no_benefit_month',
            'documents' => [
                [
                    'code' => 'RH6',
                    'key' => DocumentTemplateKey::NilIncomeForm->value,
                    'role' => 'conditional',
                    'decision' => 'rh6_no_benefit_month',
                    'name' => 'Income Form',
                ],
            ],
        ],
        [
            'number' => 10,
            'code' => 'RH5',
            'name' => 'Missing Person Form',
            'documents' => [
                [
                    'code' => 'RH5',
                    'key' => DocumentTemplateKey::MissingPersonForm->value,
                    'role' => 'form',
                    'name' => 'Missing Person Form',
                ],
            ],
        ],
        [
            'number' => 11,
            'code' => 'RH19',
            'name' => 'Know Your Rights',
            'documents' => [
                [
                    'code' => 'RH19',
                    'key' => DocumentTemplateKey::KnowingYourRights->value,
                    'role' => 'form',
                    'name' => 'Know Your Rights',
                ],
            ],
        ],
        [
            'number' => 12,
            'code' => 'RH11',
            'name' => 'Support Plan',
            'documents' => [
                [
                    'code' => 'RH11',
                    'key' => DocumentTemplateKey::SupportPlan->value,
                    'role' => 'form',
                    'name' => 'Support Plan',
                ],
            ],
        ],
    ],

    'decisions' => [
        'rh10_concerns' => [
            'prompt' => 'Do you have concerns about the accuracy of the risk assessment information provided by the tenant?',
            'help' => 'If you select Yes, the staff-only RH10 assessment becomes mandatory before this step can be completed.',
        ],
        'rh6_no_benefit_month' => [
            'prompt' => 'Has the client had a month during which they received no benefit?',
            'help' => 'If you select Yes, the RH6 income form becomes mandatory. If you select No, RH6 is marked Not Applicable.',
        ],
    ],

    'id_document_items' => [
        'ID-1' => 'Proof of ID – Passport',
        'ID-2' => 'Proof of ID – Driving Licence',
        'ID-3' => 'Proof of Income',
        'ID-4' => 'UC Account Statement',
        'ID-5' => 'Proof of NI Number',
        'ID-6' => 'Photo of Tenant',
        'ID-7' => 'Utility Bill',
        'ID-8' => 'Birth Certificate',
        'ID-9' => 'Bank Card',
    ],

    'rh8_guidance_pdf' => resource_path('backend/admin/documents/originals/rh8-risk-assessment-guidance.pdf'),

    /*
     | Signature lines that exist on the original documents. Onboarding applies
     | the tenant's saved signature (uploaded or signed on screen) to tenant
     | lines, so it is given once and never repeated per form.
     */
    'signatures' => [
        'RH1' => [
            'resident_signature' => 'Resident Signature',
            'support_worker_signature' => 'Support Worker Signature',
        ],
        'RH4' => [
            'resident_signature' => 'Signature',
        ],
        'RH5' => [
            'resident_signature' => 'Resident Signature',
            'support_worker_signature' => 'Support Worker Signature',
        ],
        'RH9' => [
            'resident_signature' => 'Resident Signature',
        ],
        'RH11' => [
            'resident_signature' => 'Resident Signature',
            'support_worker_signature' => 'Support Worker Signature',
        ],
        'RH19' => [
            'resident_signature' => 'Resident Signature',
            'support_worker_signature' => 'Support Worker Signature',
        ],
    ],

    'rh9_required_initial_scores' => [
        'risk_violence',
        'risk_harm',
        'risk_self_neglect',
        'risk_mental',
        'risk_physical',
        'risk_substance',
        'risk_financial',
        'risk_offending',
        'risk_learning',
    ],
];
