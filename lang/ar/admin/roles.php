<?php

return [
    'modules' => [
        'vendor_registrations' => [
            'title' => 'طلبات انضمام المعارض',
            'permissions' => [
                'view vendor registrations' => [
                    'title' => 'عرض الطلبات',
                    'description' => 'قراءة واستعراض طلبات الانضمام الواردة من المعارض.',
                ],
                'manage vendor registrations' => [
                    'title' => 'إدارة حالة الطلب',
                    'description' => 'تأهيل، مراجعة، اعتماد، رفض، أو إغلاق ملفات الطلبات.',
                ],
            ],
        ],
        'showrooms' => [
            'title' => 'المعارض والمصانع',
            'permissions' => [
                'view showrooms' => [
                    'title' => 'عرض المعارض والمصانع',
                    'description' => 'استعراض القائمة، السجلات، وتفاصيل الحسابات الشريكة.',
                ],
                'update showrooms' => [
                    'title' => 'تعديل بيانات المعرض',
                    'description' => 'تحديث بيانات السجل التجاري، اسم المالك، وأرقام التواصل.',
                ],
                'manage showroom contracts' => [
                    'title' => 'إدارة العقود والتوثيق',
                    'description' => 'إنشاء وتجديد العقود التجارية ومتابعة مراحل التوثيق القانوني.',
                ],
                'toggle showroom status' => [
                    'title' => 'إيقاف / إعادة تفعيل المعرض',
                    'description' => 'صلاحية تجميد الحساب التجاري مؤقتاً ومنع ظهوره بالتطبيق.',
                ],
            ],
        ],
        'app_users' => [
            'title' => 'مستخدمو التطبيق',
            'permissions' => [
                'view app users' => [
                    'title' => 'عرض المستخدمين',
                    'description' => 'سجل عملاء التطبيق ومتابعة الحسابات المسجلة.',
                ],
                'manage app users' => [
                    'title' => 'حظر / إلغاء حظر المستخدم',
                    'description' => 'تقييد دخول العميل أو رفع الحظر الإداري عن حسابه.',
                ],
            ],
        ],
        'categories_and_tags' => [
            'title' => 'التصنيفات والتاجات',
            'permissions' => [
                'view categories and tags' => [
                    'title' => 'عرض التصنيفات والتاجات',
                    'description' => 'استعراض شجرة التصنيفات والوسوم المعتمدة.',
                ],
                'manage categories and tags' => [
                    'title' => 'إدارة التصنيفات والتاجات',
                    'description' => 'إضافة، تعديل، وترتيب الخصائص وفئات الأثاث.',
                ],
            ],
        ],
        'reviews' => [
            'title' => 'التقييمات',
            'permissions' => [
                'view reviews' => [
                    'title' => 'عرض التقييمات',
                    'description' => 'الاطلاع على تقييمات العملاء وآرائهم حول المعارض.',
                ],
                'manage reviews' => [
                    'title' => 'نشر / رفض / إخفاء التقييمات',
                    'description' => 'اتخاذ إجراء على المراجعات والتحكم في إظهارها للعلَن.',
                ],
            ],
        ],
        'promotions' => [
            'title' => 'الترويجات والحملات',
            'permissions' => [
                'view promotions' => [
                    'title' => 'عرض الترويجات',
                    'description' => 'استعراض طلبات الرعاية والإعلانات.',
                ],
                'approve promotions' => [
                    'title' => 'اعتماد عروض الحملات',
                    'description' => 'فحص بنرات الترويج والموافقة عليها.',
                ],
                'manage promotion pricing' => [
                    'title' => 'إدارة أسعار الترويج',
                    'description' => 'تحديث تسعير الباقات ومساحات الظهور.',
                ],
            ],
        ],
        'cms' => [
            'title' => 'إدارة المحتوى CMS',
            'permissions' => [
                'view cms' => [
                    'title' => 'عرض محتوى CMS',
                    'description' => 'الاطلاع على صفحات الهبوط والسياسات وصندوق المساعدة.',
                ],
                'manage cms' => [
                    'title' => 'تعديل المحتوى',
                    'description' => 'تغيير الشروط، السياسة، الأسئلة الشائعة، وتواصل معنا.',
                ],
            ],
        ],
        'reports' => [
            'title' => 'التحليلات والتقارير',
            'permissions' => [
                'view reports' => [
                    'title' => 'عرض التقارير والمؤشرات الفورية',
                    'description' => 'استخراج تقارير الأداء التجاري، أعداد الغرف، وتحليلات الزيارات للمعارض.',
                ],
            ],
        ],
        'admin_users' => [
            'title' => 'المستخدمون والصلاحيات',
            'permissions' => [
                'view admin users' => [
                    'title' => 'عرض المستخدمين الإداريين',
                    'description' => 'الاطلاع على قائمة الإداريين وحالات دخولهم.',
                ],
                'manage admin users' => [
                    'title' => 'إدارة المستخدمين والصلاحيات',
                    'description' => 'صلاحية مقصورة حصرياً على Super Admin.',
                ],
            ],
        ],
        'settings' => [
            'title' => 'الإعدادات العامة',
            'permissions' => [
                'view settings' => [
                    'title' => 'عرض الإعدادات',
                    'description' => 'الاطلاع على المتغيرات التشغيلية للمنصة ومحددات النظام.',
                ],
                'manage settings' => [
                    'title' => 'إدارة الإعدادات التشغيلية',
                    'description' => 'تحديث معاملات الربط وبوابات الإشعارات والتحكم بالنظام.',
                ],
            ],
        ],
        'audit_logs' => [
            'title' => 'سجل العمليات',
            'permissions' => [
                'view audit logs' => [
                    'title' => 'عرض سجل العمليات والتدقيق',
                    'description' => 'مراجعة سجلات الأحداث وتدقيق الحركات المنفذة بواسطة أعضاء الفريق.',
                ],
            ],
        ],
    ],
    'messages' => [
        'updated' => 'تم تحديث صلاحيات الدور بنجاح.',
    ],
    'errors' => [
        'not_found' => 'الدور المطلوب غير موجود.',
        'cannot_modify_super_admin' => 'لا يمكن تعديل صلاحيات المدير العام، لديه كافة الصلاحيات دائماً.',
    ],
];
