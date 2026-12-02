<?php

return [
    'default_roles' => [
        'Owner' => [
            'label' => 'Owner',
            'description' => 'Full permissions to manage the showroom, its content and team, and view contract details and usage limits.',
        ],
        'Manager' => [
            'label' => 'Manager',
            'description' => 'Manage daily showroom operations, rooms, setup packages, reviews, and promotion requests.',
        ],
        'Content Editor' => [
            'label' => 'Content Editor',
            'description' => 'Manage and update showroom profile, rooms, media, and setup packages.',
        ],
        'Review Moderator' => [
            'label' => 'Review Moderator',
            'description' => 'Monitor customer reviews, reply to them, and edit showroom replies.',
        ],
    ],

    'modules' => [
        'showroom_profile' => [
            'title' => 'Showroom Profile',
            'permissions' => [
                'vendor.showroom.view' => 'View Showroom Profile',
                'vendor.showroom.update' => 'Edit General Info & Contact Details',
            ],
        ],
        'rooms' => [
            'title' => 'Rooms',
            'permissions' => [
                'vendor.rooms.view' => 'View Rooms',
                'vendor.rooms.create' => 'Create Rooms',
                'vendor.rooms.update' => 'Edit Rooms',
                'vendor.rooms.media' => 'Manage Room Images & Media',
                'vendor.rooms.delete' => 'Delete Rooms',
            ],
        ],
        'packages' => [
            'title' => 'Setup Packages',
            'permissions' => [
                'vendor.packages.view' => 'View Packages',
                'vendor.packages.create' => 'Create Setup Package',
                'vendor.packages.update' => 'Edit Setup Packages',
                'vendor.packages.media' => 'Manage Package Images & Content',
                'vendor.packages.delete' => 'Delete Packages',
            ],
        ],
        'reviews' => [
            'title' => 'Reviews',
            'permissions' => [
                'vendor.reviews.view' => 'View Reviews',
                'vendor.reviews.reply' => 'Reply to Reviews',
                'vendor.reviews.update_reply' => 'Edit Showroom Replies',
            ],
        ],
        'promotions' => [
            'title' => 'Promotions',
            'permissions' => [
                'vendor.promotions.create' => 'Create Promotion Requests',
                'vendor.promotions.view' => 'View Promotion Requests & Status',
            ],
        ],
        'team_and_roles' => [
            'title' => 'Team & Roles',
            'permissions' => [
                'vendor.team.view' => 'View Team Members & Roles',
                'vendor.team.invite' => 'Invite & Add New Members',
                'vendor.team.manage' => 'Edit & Remove Team Members',
            ],
        ],
        'contract' => [
            'title' => 'Contract & Usage',
            'permissions' => [
                'vendor.contract.view' => 'View Contract Details & Usage Limits',
            ],
        ],
    ],

    'status' => [
        'active' => 'Active',
        'pending' => 'Pending Invite',
        'blocked' => 'Inactive',
    ],

    'messages' => [
        'member_created' => 'Team member added successfully.',
        'member_updated' => 'Team member updated successfully.',
        'member_deleted' => 'Team member removed successfully.',
        'role_created' => 'Role created successfully.',
        'role_updated' => 'Role and permissions updated successfully.',
        'role_deleted' => 'Role deleted successfully.',
    ],

    'errors' => [
        'member_not_found' => 'Team member not found or does not belong to your showroom.',
        'role_not_found' => 'Role not found.',
        'role_already_exists' => 'A role with this name already exists in your showroom team.',
        'cannot_assign_owner_role' => 'Cannot assign the Owner role to a new team member.',
        'cannot_modify_owner_role' => 'The Owner role is protected and cannot be modified.',
        'cannot_delete_owner_role' => 'The Owner role is protected and cannot be deleted.',
        'cannot_change_owner' => 'Cannot modify the showroom owner role or status.',
        'cannot_delete_owner' => 'Cannot delete the showroom owner account.',
        'cannot_delete_self' => 'You cannot delete your own account.',
        'cannot_block_self' => 'You cannot deactivate your own account.',
        'role_has_members' => 'Cannot delete this role because it is currently assigned to team members.',
        'team_limit_reached' => 'You have reached the maximum team members limit allowed.',
    ],

    'attributes' => [
        'name' => 'Full Name',
        'email' => 'Email Address',
        'phone' => 'Phone Number',
        'password' => 'Password',
        'avatar' => 'Profile Photo',
        'role' => 'Role',
        'status' => 'Status',
        'role_name' => 'Role Name',
        'description' => 'Role Description',
        'permissions' => 'Permissions',
    ],
];
