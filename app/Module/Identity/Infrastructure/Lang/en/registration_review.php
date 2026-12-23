<?php

// Registration review: approve / reject (#100). Usage: __('identity::registration_review.<key>').
return [
    'account_types' => [
        'youth' => 'Youth',
        'mentor' => 'Mentor (ACHD)',
    ],

    'account_statuses' => [
        'pending' => 'pending',
        'active' => 'active',
        'rejected' => 'rejected',
        'locked' => 'locked',
    ],

    'greeting' => 'Hello :name,',

    'approved' => [
        'subject' => 'Your account has been approved - :app',
        'intro' => 'Your :app account registration has been approved.',
        'account_type' => 'Account type: :type.',
        'sign_in' => 'You can now sign in with the email and password you registered.',
    ],

    'rejected' => [
        'subject' => 'Your registration was not approved - :app',
        'intro' => 'We are sorry, your :app account registration was not approved.',
        'reason' => 'Reason: :reason',
    ],

    'errors' => [
        'not_pending' => 'Only pending registrations can be approved or rejected',
        'not_pending_status' => 'The account is already :status.',
        'reason_required' => 'A reason is required to reject a registration',
        'reason_field_required' => 'The reason field is required.',
        'email_conflict' => 'A :type account with this email already exists',
        'email_conflict_field' => 'This email is already used by a :type account.',
        'parental_consent_required' => 'Youth members under :age need confirmed parental consent before approval',
        'parental_consent_field_required' => 'Confirm that the parent / guardian has given consent.',
    ],
];
