<?php

return [
    'attributes' => [
        'name' => 'full name',
        'email' => 'email address',
        'avatar' => 'profile picture',
        'current_password' => 'current password',
        'new_password' => 'new password',
    ],
    'messages' => [
        'updated' => 'Changes saved — your profile details have been updated successfully.',
        'avatar_deleted' => 'Profile picture removed successfully.',
        'password_updated' => 'Password updated successfully.',
        'account_deleted' => 'Your account has been deleted successfully.',
    ],
    'errors' => [
        'invalid_action' => 'Unable to complete the requested profile action.',
        'password_change_not_allowed' => 'Password change is not available for OAuth-only accounts without a password.',
        'invalid_current_password' => 'The current password is incorrect.',
    ],
];
