<?php

/*
| Module names and the meaning of each permission (SPEC §3), shown on the
| role edit page. "donors.view" is found at descriptions.donors.view.
*/

return [
    'modules' => [
        'dashboard' => 'لوحة التحكم',
        'users' => 'المستخدمون',
        'roles' => 'الأدوار',
        'hospitals' => 'المستشفيات',
        'drives' => 'حملات التبرع',
        'donors' => 'المتبرعون',
        'appointments' => 'المواعيد',
        'donations' => 'التبرعات',
        'screenings' => 'الفحص المخبري',
        'inventory' => 'المخزون',
        'requests' => 'طلبات المستشفيات',
        'reports' => 'التقارير',
        'webservices' => 'خدمات الويب',
        'profile' => 'الملف الشخصي',
    ],

    'descriptions' => [
        'dashboard' => ['view' => 'عرض لوحة التحكم الخاصة بالدور'],
        'users' => ['manage' => 'إنشاء حسابات الموظفين والمتبرعين وتعديلها وإيقافها'],
        'roles' => ['manage' => 'إنشاء الأدوار وتعديل صلاحياتها'],
        'hospitals' => [
            'view' => 'عرض قائمة المستشفيات',
            'manage' => 'إنشاء المستشفيات وتعديلها وحذفها',
        ],
        'drives' => [
            'view' => 'عرض حملات التبرع',
            'manage' => 'إنشاء حملات التبرع وتعديلها وإلغاؤها',
        ],
        'donors' => [
            'view' => 'عرض أي متبرع',
            'create' => 'تسجيل متبرع حاضر بدون موعد',
            'update' => 'تعديل ملف المتبرع وتحديد التأجيل',
            'delete' => 'حذف متبرع (حذف مؤقت)',
        ],
        'appointments' => [
            'view-all' => 'عرض جميع المواعيد',
            'manage' => 'تأكيد المواعيد وإلغاؤها وتسجيل عدم الحضور',
            'book-own' => 'حجز المواعيد الخاصة وإلغاؤها',
        ],
        'donations' => [
            'view-all' => 'عرض جميع التبرعات',
            'record' => 'تسجيل تبرع',
            'view-own' => 'عرض سجل التبرعات الخاص',
        ],
        'screenings' => ['record' => 'إدخال نتائج الفحص المخبري'],
        'inventory' => [
            'view' => 'عرض وحدات الدم والمخزون',
            'manage' => 'إتلاف الوحدات وتعديل مكان التخزين',
        ],
        'requests' => [
            'view' => 'عرض طلبات الدم من المستشفيات',
            'create' => 'إنشاء طلب مستشفى',
            'approve' => 'اعتماد طلب أو رفضه',
            'fulfil' => 'صرف وحدات لطلب',
        ],
        'reports' => [
            'view' => 'صفحة التقارير',
            'export' => 'تصدير التقارير بصيغة CSV',
        ],
        'webservices' => ['demo' => 'صفحة عرض REST مقابل SOAP'],
        'profile' => ['manage-own' => 'تعديل الملف الشخصي وكلمة المرور ورموز الواجهة البرمجية وربط تيليجرام'],
    ],
];
