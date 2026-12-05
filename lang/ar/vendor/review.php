<?php

return [
    'status' => [
        'PENDING' => 'قيد المراجعة',
        'APPROVED' => 'معتمد ومنشور',
        'REJECTED' => 'مرفوض ومحجوب',
        'HIDDEN' => 'مخفي',
    ],
    'reply_status' => [
        'replied' => 'تم الرد',
        'pending' => 'بانتظار الرد',
    ],
    'messages' => [
        'created' => 'تم إضافة تقييمك بنجاح وهو قيد المراجعة.',
        'replied' => 'تم إضافة الرد على التقييم بنجاح.',
        'reply_updated' => 'تم تحديث الرد بنجاح.',
        'reply_deleted' => 'تم حذف الرد بنجاح.',
        'updated' => 'تم تحديث التقييم بنجاح.',
        'deleted' => 'تم حذف التقييم بنجاح.',
    ],
    'attributes' => [
        'rating' => 'التقييم',
        'comment' => 'التعليق',
        'reply' => 'رد المعرض',
        'status' => 'حالة التقييم',
        'reject_reason' => 'سبب الرفض',
    ],
    'errors' => [
        'not_found' => 'التقييم غير موجود أو لا يتبع لمعرضك.',
        'reply_not_found' => 'الرد غير موجود.',
        'already_reviewed' => 'لقد قمت بتقييم هذا العنصر مسبقاً.',
        'already_replied' => 'تم الرد على هذا التقييم مسبقاً.',
        'cannot_reply' => 'لا يمكن الرد على تقييم غير معتمد.',
    ],
];
