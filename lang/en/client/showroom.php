<?php

return [
    'attributes' => [
        'search' => 'search query',
        'city' => 'city',
        'area' => 'area',
        'min_rating' => 'minimum rating',
        'verified_only' => 'verified only',
        'category_id' => 'category',
        'sort' => 'sort order',
        'per_page' => 'items per page',
        'page' => 'page number',
        'rating' => 'rating',
        'comment' => 'comment',
    ],
    'messages' => [
        'review_submitted' => 'Your review has been submitted and is pending moderation.',
    ],
    'errors' => [
        'invalid_action' => 'Unable to complete the requested showroom action.',
        'not_found' => 'The requested showroom was not found or is currently unavailable.',
        'already_reviewed' => 'You have already submitted a review for this showroom.',
    ],
];
