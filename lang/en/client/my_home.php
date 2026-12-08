<?php

return [
    'defaults' => [
        'plan_name' => 'My New Home',
    ],
    'attributes' => [
        'plan_name' => 'plan name',
        'budget' => 'estimated home budget',
        'space_name' => 'space name',
        'category_id' => 'space category',
        'room_id' => 'selected room',
    ],
    'messages' => [
        'plan_updated' => 'Home plan details and budget updated successfully.',
        'space_created' => 'New home space added successfully.',
        'space_updated' => 'Home space updated successfully.',
        'space_room_removed' => 'Room removed from space successfully.',
        'space_deleted' => 'Home space deleted successfully.',
    ],
    'errors' => [
        'space_not_found' => 'The requested space was not found in your plan.',
        'room_not_found' => 'The requested room was not found or is currently unavailable.',
        'incompatible_category' => 'The selected room does not match the space architectural category.',
    ],
];
