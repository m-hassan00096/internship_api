<?php

return [
    'anonymous_user' => 'Anonymous User',
    'status_labels' => [
        'active' => 'Active and Accessible',
        'blocked' => 'Administratively Blocked',
        'inactive' => 'Inactive',
    ],
    'status_descriptions' => [
        'active' => 'The account is operating normally and has full access to the BaytFolio app and website.',
        'blocked' => 'This account has been administratively blocked for violating terms of service.',
        'inactive' => 'The account is currently inactive awaiting activation.',
    ],
    'messages' => [
        'status_updated' => 'User status updated successfully.',
        'client_deleted' => 'Client user account deleted successfully.',
        'created' => 'Admin staff member created successfully.',
        'updated' => 'Admin staff member updated successfully.',
        'deleted' => 'Admin staff member deleted successfully.',
    ],
    'errors' => [
        'user_not_found' => 'User not found or is not an application client.',
        'cannot_block_self' => 'You cannot block your own account.',
        'cannot_delete_self' => 'You cannot delete your own account.',
        'cannot_change_last_super_admin' => 'Cannot change role of the only Super Admin.',
        'cannot_delete_last_super_admin' => 'Cannot delete the only Super Admin.',
    ],
];
