<?php
// Use the original local disk by default, or private S3-compatible storage.
foreach (['app/Http/Controllers/UploadController.php','app/Admin/Controllers/UploadController.php','app/Models/Upload.php','database/seeders/DatabaseSeeder.php'] as $file) {
    $s = file_get_contents($file);
    $s = str_replace("Storage::disk('local')", 'Storage::disk(config(\'filesystems.default\'))', $s);
    $s = str_replace("->store('uploads', 'local')", "->store('uploads', config('filesystems.default'))", $s);
    file_put_contents($file, $s);
}
$file = 'app/Http/Middleware/TrustProxies.php';
$s = file_get_contents($file);
$s = str_replace('protected $proxies;', "protected \$proxies = '*';", $s);
file_put_contents($file, $s);
$file = 'config/admin.php';
$s = file_get_contents($file);
// Admin assets and links must use HTTPS behind Render's proxy.
$s = str_replace("'https' => false", "'https' => env('ADMIN_HTTPS', true)", $s);
file_put_contents($file, $s);
