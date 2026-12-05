<?php

return [
    'attributes' => [
        'name' => 'الاسم الكامل',
        'email' => 'البريد الإلكتروني',
        'avatar' => 'الصورة الشخصية',
        'current_password' => 'كلمة المرور الحالية',
        'new_password' => 'كلمة المرور الجديدة',
    ],
    'messages' => [
        'updated' => 'تم حفظ التغييرات — تم تحديث بيانات ملفك الشخصي بنجاح.',
        'avatar_deleted' => 'تم حذف الصورة الشخصية بنجاح.',
        'password_updated' => 'تم تحديث كلمة المرور بنجاح.',
        'account_deleted' => 'تم حذف حسابك بنجاح.',
    ],
    'errors' => [
        'invalid_action' => 'تعذر تنفيذ العملية المطلوبة على الحساب.',
        'password_change_not_allowed' => 'لا يمكن تغيير كلمة المرور لحسابات الدخول السريع بدون كلمة مرور.',
        'invalid_current_password' => 'كلمة المرور الحالية غير صحيحة.',
    ],
];
