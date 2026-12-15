<?php
require_once __DIR__ . '/../config/autoload.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function settingsReply(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success'=>$status===200,'message'=>$message], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') settingsReply(405,'Method not allowed.');
$user = getAuthenticatedUser();
if (!$user || empty($user['id'])) settingsReply(401,'Session expired. Please sign in again.');
if (!canAccessPage('settings')) settingsReply(403,'Access denied.');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!is_string($_POST['csrf'] ?? null) || empty($_SESSION['settings_csrf']) || !hash_equals($_SESSION['settings_csrf'], $_POST['csrf'])) settingsReply(403,'Invalid session token. Refresh the page.');
function settingsText(string $key, int $max, string $default=''): string {
    $v = $_POST[$key] ?? $default;
    if (!is_string($v) || strlen($v)>$max*4 || !preg_match('//u',$v)) throw new InvalidArgumentException('Invalid '.$key.'.');
    $v=trim($v);
    if (preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u',$v) || preg_match_all('/./us',$v)>$max) throw new InvalidArgumentException('Invalid text or length for '.$key.'.');
    return $v;
}
function settingsSocialUrl(string $key, array $hosts): ?string {
    $url=settingsText($key,500);
    if ($url==='') return null;
    $parts=parse_url($url);
    if (!filter_var($url,FILTER_VALIDATE_URL) || preg_match('/\s/u',$url) || str_contains($url,'\\') || !$parts || strtolower($parts['scheme']??'')!=='https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) throw new InvalidArgumentException('Invalid HTTPS link for '.$key.'.');
    $host=strtolower($parts['host']??'');
    foreach ($hosts as $allowed) if ($host===$allowed || str_ends_with($host,'.'.$allowed)) return $url;
    throw new InvalidArgumentException('Invalid platform link for '.$key.'.');
}
$new=[]; $old=[]; $root=realpath(__DIR__.'/..');
function settingsDelete(?string $path, string $root): void {
    if (!$path || !preg_match('~^uploads/settings/\d{2}-\d{2}-\d{4}/\d{6}/[a-zA-Z0-9_-]+\.[a-zA-Z0-9]+$~D',$path)) return;
    $base=realpath($root.'/uploads/settings'); $file=realpath($root.'/'.$path);
    if ($base && $file && str_starts_with($file,$base.DIRECTORY_SEPARATOR) && is_file($file)) @unlink($file);
}
try {
    $data=[];
    foreach (['site_name'=>150,'mobile_number'=>30,'email_address'=>190,'address'=>16000,'currency'=>10,'currency_code'=>10,'razorpay_key_id'=>255,'razorpay_key_secret'=>255,'upi_id'=>255,'gst_number'=>15,'meta_title'=>255,'meta_description'=>500,'meta_keywords'=>1000] as $k=>$max) {
        $data[$k]=settingsText($k,$max, $k==='currency'?'₹':($k==='currency_code'?'INR':''));
    }
    $social=['instagram_url'=>['instagram.com'],'facebook_url'=>['facebook.com','fb.com'],'youtube_url'=>['youtube.com','youtu.be'],'twitter_url'=>['x.com','twitter.com']];
    foreach (array_merge(['meta_title','meta_description','meta_keywords','whatsapp_number'],array_keys($social)) as $k) if (!array_key_exists($k,$_POST)) throw new InvalidArgumentException('Refresh settings before saving.');
    $whatsapp=settingsText('whatsapp_number',30);
    $whatsapp=str_replace([' ','(',')','-'],'',$whatsapp);
    if ($whatsapp!=='' && !preg_match('/^\+[1-9][0-9]{7,14}$/D',$whatsapp)) throw new InvalidArgumentException('Enter a valid WhatsApp number with country code.');
    $data['whatsapp_number']=$whatsapp===''?null:$whatsapp;
    foreach ($social as $key=>$hosts) $data[$key]=settingsSocialUrl($key,$hosts);
    $data['currency']=$data['currency']?:'₹'; $data['currency_code']=strtoupper($data['currency_code']?:'INR'); $data['gst_number']=strtoupper($data['gst_number']);
    if (!$data['site_name']) throw new InvalidArgumentException('Site name is required.');
    if ($data['email_address'] && !filter_var($data['email_address'],FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Invalid email address.');
    if ($data['mobile_number'] && !preg_match('/^[0-9+\-\s()]{6,30}$/D',$data['mobile_number'])) throw new InvalidArgumentException('Invalid mobile number.');
    if (!preg_match('/^rzp_[A-Za-z0-9_]+$/D',$data['razorpay_key_id']) || strlen($data['razorpay_key_secret'])<10) throw new InvalidArgumentException('Valid Razorpay credentials are required.');
    if ($data['upi_id'] && !preg_match('/^[a-zA-Z0-9._-]{2,}@[a-zA-Z]{2,}$/D',$data['upi_id'])) throw new InvalidArgumentException('Invalid UPI ID.');
    $data['tax_status']=($_POST['tax_status']??'')==='1'?1:0;
    $data['tax_type']=$data['tax_status']?settingsText('tax_type',20):'exclusive';
    $rate=$data['tax_status']?settingsText('tax_rate',10):'0';
    if (!in_array($data['tax_type'],['inclusive','exclusive'],true) || !preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',$rate) || (float)$rate>100) throw new InvalidArgumentException('Invalid tax settings.');
    $data['tax_rate']=$rate;
    if (($data['tax_status'] && !$data['gst_number']) || ($data['gst_number'] && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/D',$data['gst_number']))) throw new InvalidArgumentException('Invalid or missing GSTIN.');
    foreach (['mobile_number','email_address','address','upi_id','gst_number','meta_title','meta_description','meta_keywords'] as $k) if ($data[$k]==='') $data[$k]=null;
    $db->beginTransaction();
    $current=$db->query('SELECT favicon_image, logo_image FROM admin_settings WHERE id=1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
    if (!$current || !$root) throw new RuntimeException('Settings unavailable.');
    foreach (['favicon_image'=>'remove_favicon','logo_image'=>'remove_logo'] as $field=>$flag) {
        $data[$field]=($_POST[$flag]??'')==='1'?null:$current[$field];
        $f=$_FILES[$field]??null;
        if ($f && ($f['error']??null)!==UPLOAD_ERR_NO_FILE) {
            if (($f['error']??null)!==UPLOAD_ERR_OK || !is_string($f['tmp_name']??null) || !is_uploaded_file($f['tmp_name']) || filesize($f['tmp_name'])>3145728) throw new InvalidArgumentException('Invalid image upload (maximum 3 MB).');
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $types=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
            if ($field==='favicon_image') $types+=['image/x-icon'=>'ico','image/vnd.microsoft.icon'=>'ico'];
            $info=@getimagesize($f['tmp_name']);
            if (!isset($types[$mime]) || !$info || $info[0]*$info[1]>20000000) throw new InvalidArgumentException('Unsupported image. Use PNG, JPG, WEBP or favicon ICO.');
            $dir='uploads/settings/'.date('d-m-Y').'/'.random_int(100000,999999);
            if (!mkdir($root.'/'.$dir,0755,true)) throw new RuntimeException('Upload directory unavailable.');
            $path=$dir.'/'.bin2hex(random_bytes(16)).'.'.$types[$mime];
            if (!move_uploaded_file($f['tmp_name'],$root.'/'.$path)) throw new RuntimeException('Upload failed.');
            $new[]=$path; $data[$field]=$path;
        }
        if ($data[$field]!==$current[$field]) $old[]=$current[$field];
    }
    $sets=[]; foreach (array_keys($data) as $k) $sets[]='`'.$k.'` = :'.$k;
    $stmt=$db->prepare('UPDATE admin_settings SET '.implode(', ',$sets).' WHERE id=1');
    if (!$stmt->execute($data)) throw new RuntimeException('Update failed.');
    $db->commit();
    foreach ($old as $path) if (!in_array($path,[$data['logo_image'],$data['favicon_image']],true)) settingsDelete($path,$root);
    settingsReply(200,'AARADHANAI settings saved successfully.');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    foreach ($new as $path) settingsDelete($path,$root);
    if ($e instanceof InvalidArgumentException) settingsReply(400,$e->getMessage());
    error_log('Settings save failed: '.get_class($e));
    settingsReply(500,'Unable to save settings. Please try again.');
}
