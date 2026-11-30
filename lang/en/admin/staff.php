<?php

return [
    'roles' => [
        'Super Admin' => [
            'label' => 'Super Admin',
            'description' => 'Full access permissions to all dashboard sections and administrators management',
        ],
        'Commercial Admin' => [
            'label' => 'Commercial Admin',
            'description' => 'Responsible for showrooms monitoring, accounts settings, vendor verification and contracts renewal',
        ],
        'Operations Admin' => [
            'label' => 'Operations Admin',
            'description' => 'Managing and monitoring registration requests, reviewing showrooms, rooms, and packages',
        ],
        'CMS Admin' => [
            'label' => 'CMS Admin',
            'description' => 'Managing and updating content, static pages, FAQs, and contact info',
        ],
        'Moderator' => [
            'label' => 'Moderator',
            'description' => 'Reviewing reviews, approving or rejecting replies and managing public content',
        ],
        'Advertiser' => [
            'label' => 'Advertiser',
            'description' => 'Managing advertising campaigns, ad inspections, and financial promotion packages',
        ],
        'Admin Support' => [
            'label' => 'Admin Support',
            'description' => 'Basic administrative operations and platform technical support',
        ],
    ],
    'status' => [
        'active' => 'Active',
        'blocked' => 'Blocked',
        'inactive' => 'Inactive',
    ],
    'messages' => [
        'created' => 'Admin staff member created successfully.',
        'updated' => 'Admin staff member updated successfully.',
        'deleted' => 'Admin staff member deleted successfully.',
    ],
    'errors' => [
        'not_found' => 'Admin staff member not found.',
        'cannot_block_self' => 'You cannot block your own account.',
        'cannot_delete_self' => 'You cannot delete your own account.',
        'cannot_change_last_super_admin' => 'Cannot change role of the only Super Admin in the system.',
        'cannot_delete_last_super_admin' => 'Cannot delete the only Super Admin in the system.',
    ],
];
