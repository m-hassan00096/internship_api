<?php

return [
    'defaults' => [
        'plan_name' => 'بيتي الجديد',
    ],
    'attributes' => [
        'plan_name' => 'اسم الخطة',
        'budget' => 'ميزانية البيت التقديرية',
        'space_name' => 'اسم المساحة',
        'category_id' => 'نوع المساحة',
        'room_id' => 'الغرفة المختارة',
    ],
    'messages' => [
        'plan_updated' => 'تم تحديث بيانات الخطة والميزانية بنجاح.',
        'space_created' => 'تمت إضافة المساحة الجديدة بنجاح.',
        'space_updated' => 'تم تحديث المساحة بنجاح.',
        'space_room_removed' => 'تمت إزالة الغرفة من المساحة بنجاح.',
        'space_deleted' => 'تم حذف المساحة بنجاح.',
    ],
    'errors' => [
        'space_not_found' => 'المساحة المطلوبة غير موجودة في خطتك.',
        'room_not_found' => 'الغرفة المطلوبة غير متاحة أو غير موجودة.',
    ],
];
