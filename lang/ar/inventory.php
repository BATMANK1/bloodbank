<?php

return [
    'title' => 'المخزون',
    'stock_title' => 'ملخص المخزون',
    'list_caption' => 'وحدات الدم، الأقرب انتهاءً أولًا',
    'empty' => 'لا توجد وحدات تطابق عوامل التصفية هذه.',
    'search_placeholder' => 'رقم الوحدة',
    'any_blood_type' => 'أي فصيلة',
    'any_component' => 'أي مكوّن',
    'any_status' => 'أي حالة',
    'expiring' => 'تنتهي صلاحيتها',
    'any_time' => 'أي وقت',
    'within_days' => 'خلال :days يومًا',
    'expiring_soon' => 'تنتهي قريبًا',

    'fields' => [
        'unit_number' => 'رقم الوحدة',
        'blood_type' => 'فصيلة الدم',
        'component' => 'المكوّن',
        'volume_ml' => 'الحجم',
        'collected_at' => 'تاريخ الجمع',
        'expires_at' => 'تاريخ الانتهاء',
        'status' => 'الحالة',
        'storage_location' => 'مكان التخزين',
        'donation' => 'التبرع',
        'donor_code' => 'رمز المتبرع',
        'request' => 'صُرفت للطلب',
        'discard_reason' => 'سبب الإتلاف',
    ],

    'details' => 'تفاصيل الوحدة',
    'history_title' => 'سجل الحالة',
    'history' => [
        'collected' => 'تم جمع الدم',
        'available' => 'اجتاز الفحص وأُضيفت الوحدة إلى المخزون',
        'issued' => 'صُرفت للطلب :request',
        'discarded' => 'أُتلفت: :reason',
        'expired' => 'انتهت صلاحيتها',
    ],
    'discard' => 'إتلاف الوحدة',
    'discard_confirm' => 'إتلاف الوحدة :number؟ لا يمكن التراجع عن ذلك.',
    'save_storage' => 'حفظ المكان',

    'stock_caption' => 'الوحدات المتاحة حسب فصيلة الدم والمكوّن',
    'stock_intro' => 'يُحتسب فقط ما هو متاح ولم تنتهِ صلاحيته. أقل من :threshold وحدات يُعد مخزونًا منخفضًا.',
    'low' => 'مخزون منخفض',
    'low_count' => ':count (منخفض)',
    'view_units' => 'عرض الوحدات',

    'discarded' => 'تم إتلاف الوحدة :number.',
    'storage_updated' => 'تم حفظ مكان التخزين.',
    'expired_count' => 'تم تعليم :count من الوحدات كمنتهية الصلاحية.',

    'errors' => [
        'final' => 'هذه الوحدة مصروفة أو منتهية الصلاحية أو متلفة بالفعل.',
    ],
];
