<?php

// "Pending registrations" screen in the Admin panel (#101). Usage: __('identity::pending_registrations.<key>').
return [
    'navigation_label' => 'Pending registrations',
    'title' => 'Pending registrations',
    'empty' => 'No registrations are waiting for review',

    'columns' => [
        'full_name' => 'Full name',
        'email' => 'Email',
        'account_type' => 'Account type',
        'church' => 'Church',
        'church_id' => 'Church #:id',
        'birth_date' => 'Date of birth',
        'email_verified' => 'Email verified',
        'created_at' => 'Registered at',
    ],

    'filters' => [
        'account_type' => 'Account type',
        'church' => 'Church',
        'church_placeholder' => 'Church name or id',
        'created_from' => 'Registered from',
        'created_until' => 'Until',
    ],

    'actions' => [
        'approve' => [
            'label' => 'Approve',
            'heading' => 'Approve the registration of :name',
            'approve_as' => 'Approve as account type',
            'approve_as_help' => 'Changing the type moves the account to the list of the new type.',
            'parental_consent' => 'Parent / guardian consent is on file (paper kept at the church)',
            'parental_consent_help' => 'Required for Youth members under :age. Your account and the time are recorded as evidence.',
            'submit' => 'Approve',
            'success' => 'Approved :name (:type)',
        ],
        'reject' => [
            'label' => 'Reject',
            'heading' => 'Reject the registration of :name',
            'reason' => 'Reason',
            'reason_help' => 'The reason is emailed to the applicant.',
            'submit' => 'Reject',
            'success' => 'Rejected the registration of :name',
        ],
        'failed' => 'Could not complete the action',
    ],
];
