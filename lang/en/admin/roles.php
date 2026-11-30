<?php

return [
    'modules' => [
        'vendor_registrations' => [
            'title' => 'Vendor Join Requests',
            'permissions' => [
                'view vendor registrations' => [
                    'title' => 'View Requests',
                    'description' => 'Read and browse join requests incoming from showrooms.',
                ],
                'manage vendor registrations' => [
                    'title' => 'Manage Request Status',
                    'description' => 'Qualify, review, approve, reject, or close request files.',
                ],
            ],
        ],
        'showrooms' => [
            'title' => 'Showrooms and Factories',
            'permissions' => [
                'view showrooms' => [
                    'title' => 'View Showrooms and Factories',
                    'description' => 'Browse list, records, and partner account details.',
                ],
                'update showrooms' => [
                    'title' => 'Edit Showroom Data',
                    'description' => 'Update commercial register, owner name, and contact numbers.',
                ],
                'manage showroom contracts' => [
                    'title' => 'Manage Contracts and Verification',
                    'description' => 'Create and renew commercial contracts and follow legal verification.',
                ],
                'toggle showroom status' => [
                    'title' => 'Suspend / Reactivate Showroom',
                    'description' => 'Temporarily freeze commercial account and hide it from the app.',
                ],
            ],
        ],
        'app_users' => [
            'title' => 'App Users',
            'permissions' => [
                'view app users' => [
                    'title' => 'View Users',
                    'description' => 'App clients log and monitoring registered accounts.',
                ],
                'manage app users' => [
                    'title' => 'Block / Unblock User',
                    'description' => 'Restrict client login or lift administrative ban on account.',
                ],
            ],
        ],
        'categories_and_tags' => [
            'title' => 'Categories and Tags',
            'permissions' => [
                'view categories and tags' => [
                    'title' => 'View Categories and Tags',
                    'description' => 'Browse approved categories tree and tags.',
                ],
                'manage categories and tags' => [
                    'title' => 'Manage Categories and Tags',
                    'description' => 'Add, edit, and organize attributes and furniture categories.',
                ],
            ],
        ],
        'reviews' => [
            'title' => 'Reviews',
            'permissions' => [
                'view reviews' => [
                    'title' => 'View Reviews',
                    'description' => 'Inspect customer reviews and feedback about showrooms.',
                ],
                'manage reviews' => [
                    'title' => 'Publish / Reject / Hide Reviews',
                    'description' => 'Take action on reviews and control public visibility.',
                ],
            ],
        ],
        'promotions' => [
            'title' => 'Promotions and Campaigns',
            'permissions' => [
                'view promotions' => [
                    'title' => 'View Promotions',
                    'description' => 'Browse sponsorship and advertisement requests.',
                ],
                'approve promotions' => [
                    'title' => 'Approve Campaign Offers',
                    'description' => 'Inspect promotional banners and approve them.',
                ],
                'manage promotion pricing' => [
                    'title' => 'Manage Promotion Pricing',
                    'description' => 'Update package pricing and display spaces.',
                ],
            ],
        ],
        'cms' => [
            'title' => 'CMS Content Management',
            'permissions' => [
                'view cms' => [
                    'title' => 'View CMS Content',
                    'description' => 'View landing pages, policies, and help center.',
                ],
                'manage cms' => [
                    'title' => 'Edit Content',
                    'description' => 'Change terms, policies, FAQs, and contact us.',
                ],
            ],
        ],
        'reports' => [
            'title' => 'Analytics and Reports',
            'permissions' => [
                'view reports' => [
                    'title' => 'View Instant Reports and Indicators',
                    'description' => 'Extract commercial performance reports, room counts, and visits analytics.',
                ],
            ],
        ],
        'admin_users' => [
            'title' => 'Users and Permissions',
            'permissions' => [
                'view admin users' => [
                    'title' => 'View Administrative Users',
                    'description' => 'Inspect administrators list and their login status.',
                ],
                'manage admin users' => [
                    'title' => 'Manage Users and Permissions',
                    'description' => 'Permission strictly restricted to Super Admin.',
                ],
            ],
        ],
        'settings' => [
            'title' => 'General Settings',
            'permissions' => [
                'view settings' => [
                    'title' => 'View Settings',
                    'description' => 'Inspect platform operational variables and system limits.',
                ],
                'manage settings' => [
                    'title' => 'Manage Operational Settings',
                    'description' => 'Update integration parameters, notification gateways, and system controls.',
                ],
            ],
        ],
        'audit_logs' => [
            'title' => 'Audit Logs',
            'permissions' => [
                'view audit logs' => [
                    'title' => 'View Audit and Operations Log',
                    'description' => 'Review event logs and audit actions executed by team members.',
                ],
            ],
        ],
    ],
    'messages' => [
        'updated' => 'Role permissions updated successfully.',
    ],
    'errors' => [
        'not_found' => 'Role not found.',
        'cannot_modify_super_admin' => 'Super Admin permissions cannot be modified; it always has full permissions.',
    ],
];
