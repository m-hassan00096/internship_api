<?php

return [
    'labels' => [
        'NEW' => 'New',
        'UNDER_REVIEW' => 'Under Review',
        'APPROVED' => 'Approved',
        'REJECTED' => 'Rejected',
        'CONTACTED' => 'Contacted',
        'QUALIFIED' => 'Qualified',
        'AWAITING_AGREEMENT' => 'Awaiting Agreement',
        'CLOSED' => 'Closed',
        'UNKNOWN' => 'Unknown',
    ],

    'messages' => [
        'NEW' => 'Your registration request has been received and is awaiting review.',
        'UNDER_REVIEW' => 'Your showroom registration is currently under review.',
        'APPROVED' => 'Your registration request has been approved successfully.',
        'REJECTED' => 'We regret to inform you that your registration request was rejected.',
        'CONTACTED' => 'Our team has contacted the showroom representative to complete commercial details.',
        'QUALIFIED' => 'The application has been qualified and meets onboarding requirements.',
        'AWAITING_AGREEMENT' => 'The application is awaiting contract agreement confirmation.',
        'CLOSED' => 'The registration request file has been closed.',
        'UNKNOWN' => 'Unknown registration status.',
    ],

    // API responses only
    'success_submission' => 'Your application has been received successfully and is under review by our team.',
    'setup_password_success' => 'Password created and account activated successfully, welcome to your dashboard.',

    'admin' => [
        'status_updated' => 'Registration status updated successfully.',
        'approved_success' => 'Registration approved, vendor account created, and activation link sent.',
        'rejected_success' => 'Registration rejected and applicant notified with the reason.',
        'setup_success' => 'Showroom, contract, and vendor account setup completed successfully.',
    ],

    'errors' => [
        'already_finalized' => 'Cannot modify a registration that has already been finalized.',
        'user_already_exists' => 'A user account already exists with this email or phone number.',
    ],

    'validation' => [
        'business_type_invalid' => 'The selected business type is invalid or inactive.',
        'email_unique' => 'The email is already registered or has a pending application.',
        'phone_unique' => 'The phone number is already registered or has a pending application.',
        'password_confirmed' => 'The password confirmation does not match.',
        'invalid_token' => 'The activation link is invalid or has expired.',
    ],

    'attributes' => [
        'vendorName' => 'Showroom Name',
        'vendor_name' => 'Showroom Name',
        'businessTypeId' => 'Business Type',
        'business_type_id' => 'Business Type',
        'contactName' => 'Contact Name',
        'contact_name' => 'Contact Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'hasWhatsapp' => 'WhatsApp',
        'has_whatsapp' => 'WhatsApp',
    ],

    'emails' => [
        'approved_subject' => 'Your application to BaytFolio has been approved 🎉',
        'rejected_subject' => 'Update regarding your BaytFolio registration application',
    ],
];
