<?php

return [
    'attributes' => [
        'search' => 'search query',
        'category_id' => 'room category',
        'price_range' => 'price range',
        'price_min' => 'minimum price',
        'price_max' => 'maximum price',
        'city' => 'city',
        'area' => 'area',
        'showroom_ids' => 'showrooms',
        'tag_ids' => 'style tags',
        'material' => 'material',
        'availability_status' => 'availability status',
        'sort' => 'sort order',
        'per_page' => 'items per page',
        'page' => 'page number',
        'rating' => 'rating',
        'comment' => 'comment',
    ],
    'messages' => [
        'review_submitted' => 'Your room review has been submitted and is pending moderation.',
        'review_updated' => 'Your review has been updated and is pending moderation.',
        'review_deleted' => 'Your review has been deleted successfully.',
    ],
    'errors' => [
        'invalid_action' => 'Unable to complete the requested room action.',
        'not_found' => 'The requested room was not found or is currently unavailable.',
        'already_reviewed' => 'You have already submitted a review for this room.',
        'review_not_found' => 'The requested review was not found.',
    ],
];
