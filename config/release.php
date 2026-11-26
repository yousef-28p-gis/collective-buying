<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Manual release approvals
    |--------------------------------------------------------------------------
    |
    | These values must remain false until the responsible people complete
    | and approve each external audit.
    |
    */

    'gates' => [
        'security_audit_approved' => false,
        'legal_compliance_approved' => false,
        'financial_audit_approved' => false,
        'backup_restore_drill_approved' => false,
        'payment_provider_approved' => false,
        'privacy_policy_approved' => false,
        'terms_and_conditions_approved' => false,
        'incident_response_approved' => false,
        'production_monitoring_approved' => false,
        'management_signoff' => false,
    ],
];
