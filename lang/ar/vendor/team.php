<?php

return [
    'default_roles' => [
        'Owner' => [
            'label' => 'المالك',
            'description' => 'يمتلك صلاحيات إدارة المعرض ومحتواه وفريقه، مع إمكانية الاطلاع على بيانات العقد والاستخدام المسموح.',
        ],
        'Manager' => [
            'label' => 'المدير',
            'description' => 'إدارة العمليات اليومية للمعرض، الغرف، باقات التجهيز، التقييمات، وطلبات الترويج.',
        ],
        'Content Editor' => [
            'label' => 'محرر المحتوى',
            'description' => 'إدارة وتحديث ملف المعرض، الغرف، الصور والمكونات، وباقات التجهيز.',
        ],
        'Review Moderator' => [
            'label' => 'مسؤول التقييمات',
            'description' => 'متابعة تقييمات العملاء والرد عليها وتحديث ردود المعرض.',
        ],
    ],

    'modules' => [
        'showroom_profile' => [
            'title' => 'ملف المعرض',
            'permissions' => [
                'vendor.showroom.view' => 'عرض ملف المعرض',
                'vendor.showroom.update' => 'تعديل البيانات العامة ومعلومات التواصل',
            ],
        ],
        'rooms' => [
            'title' => 'الغرف',
            'permissions' => [
                'vendor.rooms.view' => 'عرض الغرف',
                'vendor.rooms.create' => 'إضافة الغرف',
                'vendor.rooms.update' => 'تعديل الغرف',
                'vendor.rooms.media' => 'إدارة صور ووسائط الغرف',
                'vendor.rooms.delete' => 'حذف الغرف',
            ],
        ],
        'packages' => [
            'title' => 'باقات التجهيز',
            'permissions' => [
                'vendor.packages.view' => 'عرض الباقات',
                'vendor.packages.create' => 'إنشاء باقة تجهيز',
                'vendor.packages.update' => 'تعديل باقات التجهيز',
                'vendor.packages.media' => 'إدارة صور ومحتوى الباقات',
                'vendor.packages.delete' => 'حذف الباقات',
            ],
        ],
        'reviews' => [
            'title' => 'التقييمات',
            'permissions' => [
                'vendor.reviews.view' => 'عرض التقييمات',
                'vendor.reviews.reply' => 'الرد على التقييمات',
                'vendor.reviews.update_reply' => 'تعديل ردود المعرض',
            ],
        ],
        'promotions' => [
            'title' => 'الترويج',
            'permissions' => [
                'vendor.promotions.create' => 'إنشاء طلبات الترويج',
                'vendor.promotions.view' => 'عرض تفاصيل طلبات الترويج وحالتها',
            ],
        ],
        'team_and_roles' => [
            'title' => 'الفريق والصلاحيات',
            'permissions' => [
                'vendor.team.view' => 'عرض أعضاء الفريق وإدارة الأدوار',
                'vendor.team.invite' => 'دعوة وإضافة أعضاء جدد',
                'vendor.team.manage' => 'تعديل وإزالة أعضاء الفريق',
            ],
        ],
        'contract' => [
            'title' => 'العقد والاستخدام',
            'permissions' => [
                'vendor.contract.view' => 'عرض تفاصيل العقد وحدود الاستخدام المتاحة للمعرض',
            ],
        ],
    ],

    'status' => [
        'active' => 'نشط',
        'pending' => 'دعوة معلقة',
        'blocked' => 'غير نشط',
    ],

    'messages' => [
        'member_created' => 'تم إضافة عضو الفريق بنجاح.',
        'member_updated' => 'تم تحديث بيانات عضو الفريق بنجاح.',
        'member_deleted' => 'تم إزالة عضو الفريق بنجاح.',
        'role_created' => 'تم إنشاء الدور بنجاح.',
        'role_updated' => 'تم تحديث الدور والصلاحيات بنجاح.',
        'role_deleted' => 'تم حذف الدور بنجاح.',
    ],

    'errors' => [
        'member_not_found' => 'عضو الفريق غير موجود أو لا ينتمي لمعرضك.',
        'role_not_found' => 'الدور غير موجود.',
        'role_already_exists' => 'يوجد دور بهذا الاسم بالفعل في فريق المعرض.',
        'cannot_assign_owner_role' => 'لا يمكن تعيين دور المالك لعضو جديد.',
        'cannot_modify_owner_role' => 'دور المالك محمي ولا يمكن تعديل صلاحياته أو اسمه.',
        'cannot_delete_owner_role' => 'دور المالك محمي ولا يمكن حذفه.',
        'cannot_change_owner' => 'لا يمكن تعديل دور أو حالة مالك المعرض.',
        'cannot_delete_owner' => 'لا يمكن حذف حساب مالك المعرض.',
        'cannot_delete_self' => 'لا يمكنك حذف حسابك الشخصي.',
        'cannot_block_self' => 'لا يمكنك تعطيل حسابك الشخصي.',
        'role_has_members' => 'لا يمكن حذف هذا الدور لأنه مرتبط بأعضاء حاليين في الفريق.',
        'team_limit_reached' => 'لقد وصلت إلى الحد الأقصى لعدد أعضاء الفريق المسموح به.',
    ],

    'attributes' => [
        'name' => 'الاسم الكامل',
        'email' => 'البريد الإلكتروني',
        'phone' => 'رقم الهاتف',
        'password' => 'كلمة المرور',
        'avatar' => 'الصورة الشخصية',
        'role' => 'الدور',
        'status' => 'الحالة',
        'role_name' => 'اسم الدور',
        'description' => 'وصف الدور',
        'permissions' => 'الصلاحيات',
    ],
];
