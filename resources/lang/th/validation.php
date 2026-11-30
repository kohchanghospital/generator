<?php

// ข้อความ validation ภาษาไทย (เฉพาะกฎที่ระบบใช้ กฎอื่นจะ fallback เป็นภาษาอังกฤษ)
return [
    'required'        => 'กรุณากรอก:attribute',
    'string'          => ':attribute ต้องเป็นข้อความ',
    'integer'         => ':attribute ต้องเป็นตัวเลข',
    'array'           => ':attribute ไม่ถูกต้อง',
    'date'            => ':attribute ไม่ใช่วันที่ที่ถูกต้อง',
    'date_format'     => ':attribute ต้องอยู่ในรูปแบบ :format',
    'before_or_equal' => ':attribute ต้องไม่เกิน :date',
    'between'         => [
        'numeric' => ':attribute ต้องอยู่ระหว่าง :min ถึง :max',
    ],
    'max'             => [
        'string'  => ':attribute ต้องไม่เกิน :max ตัวอักษร',
        'numeric' => ':attribute ต้องไม่เกิน :max',
    ],
    'min'             => [
        'string'  => ':attribute ต้องมีอย่างน้อย :min ตัวอักษร',
    ],
    'in'              => ':attribute ไม่ถูกต้อง',
    'exists'          => ':attribute ที่เลือกไม่มีอยู่ในระบบ',
    'unique'          => ':attribute นี้ถูกใช้งานแล้ว',
    'email'           => ':attribute ต้องเป็นอีเมลที่ถูกต้อง',
    'lowercase'       => ':attribute ต้องเป็นตัวพิมพ์เล็ก',
    'confirmed'       => 'การยืนยัน:attribute ไม่ตรงกัน',
    'current_password' => 'รหัสผ่านไม่ถูกต้อง',

    'attributes' => [
        'name'     => 'ชื่อ',
        'username' => 'ชื่อผู้ใช้',
        'email'    => 'อีเมล',
        'password' => 'รหัสผ่าน',
        'login'    => 'ชื่อผู้ใช้หรืออีเมล',
        'month'    => 'เดือน',
        'year'     => 'ปี',
        'results.*.status' => 'สถานะผลตรวจ',
        'results.*.remark' => 'หมายเหตุผลตรวจ',
    ],
];
