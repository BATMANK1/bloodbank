<?php

return [
    'title' => 'المستشفيات',
    'create_title' => 'إضافة مستشفى',
    'edit_title' => 'تعديل المستشفى',
    'list_caption' => 'المستشفيات التي تطلب الدم',
    'new' => 'إضافة مستشفى',
    'search_placeholder' => 'الاسم أو الرمز أو الهاتف',
    'empty' => 'لا توجد مستشفيات تطابق بحثك.',
    'any_city' => 'أي مدينة',
    'any_status' => 'أي حالة',
    'requests_count' => 'الطلبات',
    'recent_requests' => 'أحدث الطلبات',
    'recent_requests_caption' => 'آخر 10 طلبات دم من هذا المستشفى',
    'no_requests' => 'لم يرسل هذا المستشفى أي طلبات بعد.',
    'code_help' => 'يُنشأ الرمز تلقائيًا.',

    'fields' => [
        'code' => 'الرمز',
        'name' => 'اسم المستشفى',
        'city' => 'المدينة',
        'phone' => 'الهاتف',
        'email' => 'البريد الإلكتروني',
        'address' => 'العنوان',
        'is_active' => 'نشط (يمكنه إرسال الطلبات)',
        'status' => 'الحالة',
    ],

    'request_fields' => [
        'code' => 'الطلب',
        'blood_type' => 'فصيلة الدم',
        'component' => 'المكوّن',
        'units' => 'الوحدات',
        'status' => 'الحالة',
        'date' => 'التاريخ',
    ],

    'delete_confirm' => 'حذف :name؟ ستبقى طلباته السابقة محفوظة.',
    'created' => 'تمت إضافة المستشفى :name.',
    'updated' => 'تم تحديث المستشفى :name.',
    'deleted' => 'تم حذف المستشفى :name.',
];
