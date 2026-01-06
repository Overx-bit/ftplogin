<?php
// إعدادات FTP
$ftp_config = [
    'host' => '038016c.netsolhost.com',
    'port' => 21,
    'username' => 'ftp2002938',
    'password' => 'Macarate2020',
    'directory' => '/htdocs'
];

// تعيين الرأس للرد بصيغة JSON
header('Content-Type: application/json; charset=utf-8');

// استقبال البيانات من الجافاسكريبت
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// التحقق من البيانات
if (!$data || empty($data['name']) || empty($data['email'])) {
    echo json_encode([
        'success' => false,
        'message' => 'البيانات غير مكتملة'
    ]);
    exit;
}

// إنشاء محتوى الملف
$content = "═══════════════════════════════════════════════════════\n";
$content .= "           نموذج معلومات جديد\n";
$content .= "═══════════════════════════════════════════════════════\n\n";
$content .= "📅 التاريخ والوقت: " . $data['timestamp'] . "\n\n";
$content .= "👤 الاسم الكامل: " . $data['name'] . "\n";
$content .= "📧 البريد الإلكتروني: " . $data['email'] . "\n";
$content .= "📱 رقم الهاتف: " . $data['phone'] . "\n";
$content .= "📌 الموضوع: " . $data['subject'] . "\n";
$content .= "💬 الرسالة:\n";
$content .= "───────────────────────────────────────────────────────\n";
$content .= $data['message'] . "\n";
$content .= "───────────────────────────────────────────────────────\n\n";
$content .= "═══════════════════════════════════════════════════════\n";

// إنشاء اسم ملف فريد
$timestamp = date('Ymd_His');
$filename = "submission_{$timestamp}.txt";

// حفظ الملف مؤقتاً
$temp_file = sys_get_temp_dir() . '/' . $filename;
file_put_contents($temp_file, $content);

// الاتصال بخادم FTP
$ftp_conn = ftp_connect($ftp_config['host'], $ftp_config['port'], 30);

if (!$ftp_conn) {
    echo json_encode([
        'success' => false,
        'message' => 'فشل الاتصال بخادم FTP'
    ]);
    unlink($temp_file);
    exit;
}

// تسجيل الدخول
$login = ftp_login($ftp_conn, $ftp_config['username'], $ftp_config['password']);

if (!$login) {
    echo json_encode([
        'success' => false,
        'message' => 'فشل تسجيل الدخول إلى FTP - تحقق من اسم المستخدم وكلمة المرور'
    ]);
    ftp_close($ftp_conn);
    unlink($temp_file);
    exit;
}

// تفعيل الوضع السلبي (Passive Mode) - مهم لبعض الخوادم
ftp_pasv($ftp_conn, true);

// تغيير المجلد
if (!empty($ftp_config['directory'])) {
    ftp_chdir($ftp_conn, $ftp_config['directory']);
}

// رفع الملف
$upload = ftp_put($ftp_conn, $filename, $temp_file, FTP_ASCII);

// إغلاق الاتصال
ftp_close($ftp_conn);

// حذف الملف المؤقت
unlink($temp_file);

if ($upload) {
    echo json_encode([
        'success' => true,
        'message' => 'تم رفع الملف بنجاح',
        'filename' => $filename
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'فشل رفع الملف - قد تكون هناك مشكلة في الصلاحيات'
    ]);
}
?>