<?php
// ================================================================
//  School Management System — App Configuration
//  BUGpairoj / AI Pairoj
// ================================================================

define('APP_NAME',    'ระบบบริหารงานโรงเรียน');
define('APP_SHORT',   'SMS');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/school-sms');

// Session timeout (minutes)
define('SESSION_TIMEOUT', 480);

// Upload paths
define('UPLOAD_PATH',   __DIR__ . '/../uploads/');
define('UPLOAD_URL',    APP_URL . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Thai month names
define('THAI_MONTHS', [
    1  => 'มกราคม',   2  => 'กุมภาพันธ์', 3  => 'มีนาคม',
    4  => 'เมษายน',   5  => 'พฤษภาคม',   6  => 'มิถุนายน',
    7  => 'กรกฎาคม',  8  => 'สิงหาคม',    9  => 'กันยายน',
    10 => 'ตุลาคม',   11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
]);
define('THAI_MONTHS_SHORT', [
    1  => 'ม.ค.',  2  => 'ก.พ.',  3  => 'มี.ค.',
    4  => 'เม.ย.', 5  => 'พ.ค.', 6  => 'มิ.ย.',
    7  => 'ก.ค.',  8  => 'ส.ค.', 9  => 'ก.ย.',
    10 => 'ต.ค.',  11 => 'พ.ย.', 12 => 'ธ.ค.',
]);

// Grade mapping
define('GRADE_MAP', [
    '4'   => ['min' => 80, 'label' => '4',   'color' => '#10b981'],
    '3.5' => ['min' => 75, 'label' => '3.5', 'color' => '#3b82f6'],
    '3'   => ['min' => 70, 'label' => '3',   'color' => '#6366f1'],
    '2.5' => ['min' => 65, 'label' => '2.5', 'color' => '#8b5cf6'],
    '2'   => ['min' => 60, 'label' => '2',   'color' => '#f59e0b'],
    '1.5' => ['min' => 55, 'label' => '1.5', 'color' => '#f97316'],
    '1'   => ['min' => 50, 'label' => '1',   'color' => '#ef4444'],
    '0'   => ['min' => 0,  'label' => '0',   'color' => '#94a3b8'],
]);

// RBAC roles
define('ROLES', [
    'admin'    => 'ผู้ดูแลระบบ',
    'director' => 'ผู้อำนวยการ',
    'teacher'  => 'ครู',
]);
