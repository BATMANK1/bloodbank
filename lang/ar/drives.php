<?php

return [
    'title' => 'حملات التبرع',
    'create_title' => 'تخطيط حملة تبرع',
    'edit_title' => 'تعديل حملة التبرع',
    'list_caption' => 'حملات التبرع مع الأماكن المحجوزة',
    'new' => 'تخطيط حملة تبرع',
    'search_placeholder' => 'العنوان أو الموقع أو المدينة',
    'empty' => 'لا توجد حملات تبرع تطابق بحثك.',
    'any_city' => 'أي مدينة',
    'any_status' => 'أي حالة',
    'when' => 'الموعد',
    'booked' => 'المحجوز',
    'booked_of' => 'تم حجز :booked من :capacity مكانًا',
    'full' => 'مكتملة',
    'active_now' => 'جارية الآن',
    'places_left' => 'المتبقي :count مكانًا',
    'created_by' => 'خطّط لها',
    'appointments' => 'المواعيد في هذه الحملة',
    'appointments_caption' => 'مواعيد المتبرعين المحجوزة في حملة التبرع هذه',
    'no_appointments' => 'لم تُحجز أي مواعيد في هذه الحملة بعد.',

    'fields' => [
        'title' => 'العنوان',
        'location' => 'الموقع',
        'city' => 'المدينة',
        'starts_at' => 'تبدأ في',
        'ends_at' => 'تنتهي في',
        'capacity' => 'السعة (عدد المتبرعين)',
        'description' => 'الوصف',
        'status' => 'الحالة',
    ],

    'appointment_fields' => [
        'donor' => 'المتبرع',
        'scheduled_at' => 'الوقت',
        'status' => 'الحالة',
    ],

    'capacity_help' => 'عدد المتبرعين الذين يمكنهم الحجز. لا يمكن أن يقل عن الأماكن المحجوزة بالفعل.',
    'cancel' => 'إلغاء الحملة',
    'cancel_confirm' => 'إلغاء :title؟ ستُلغى أيضًا مواعيدها المعلقة والمؤكدة.',
    'cancelled_note' => 'تم إلغاء حملة التبرع.',

    'created' => 'تم تخطيط حملة التبرع :title.',
    'updated' => 'تم تحديث حملة التبرع :title.',
    'cancelled' => 'تم إلغاء حملة التبرع :title (أُلغي :count من المواعيد).',
];
