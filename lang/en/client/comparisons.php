<?php

return [
    'attributes' => [
        'roomIds' => 'rooms to compare',
    ],
    'messages' => [
        'added' => 'Room added to comparison successfully.',
        'synced' => 'Comparison list saved successfully.',
        'removed' => 'Room removed from comparison.',
        'cleared' => 'Comparison list cleared successfully.',
    ],
    'errors' => [
        'invalid_action' => 'Unable to perform this action on the comparison list.',
        'room_not_found' => 'The requested room was not found or is currently unavailable.',
        'different_categories' => 'Cannot compare rooms from different categories; all rooms must belong to the same category.',
        'max_rooms_reached' => 'You can compare up to :max rooms at most.',
    ],
];
