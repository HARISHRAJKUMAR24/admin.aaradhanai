<?php
require_once __DIR__.'/config/autoload.php';
requireAdminLogin();
if (!isSuperAdmin() && !canAccessPage('customer-tracking')) { http_response_code(403); exit('Access Denied.'); }
$page='customer-tracking'; $title='Customer Tracking';
header('Cache-Control: no-store, private');
function ctH($v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function ctDate($v): string { $t=strtotime((string)$v); return $t===false?'—':date('d M Y, h:i:s A',$t); }
function ctAction(array $a): string {
 $labels=['mobile_login_click'=>'Mobile submitted','google_login_click'=>'Google sign-in selected','login_identity_sync'=>'Customer login','dob_continue_click'=>'Birth date confirmed','language_option_click'=>'Language selected','language_continue_click'=>'Language confirmed','generate_prediction_click'=>'Generate preview clicked','generate_click'=>'Generate prediction clicked','payment_click'=>'Payment clicked','service_click'=>'Service opened','upcoming_click'=>'Coming soon clicked'];
 $e=(string)($a['event']??''); return $labels[$e]??(ucfirst(str_replace('_',' ',$e)) ?: 'Activity');
}
function ctHistory($json): array {
 $d=json_decode((string)$json,true); $a=is_array($d['activities']??null)?array_values(array_filter($d['activities'],'is_array')):[];
 $a=array_reverse($a); usort($a,static fn($x,$y)=>strcmp((string)($y['time']??''),(string)($x['time']??''))); return $a;
}
$id=0;
$q=trim(mb_substr(is_string($_GET['q']??null)?$_GET['q']:'',0,150));
$p=max(1,(int)($_GET['p']??1)); $size=20; $rows=[]; $total=0; $error=false;
// Read only. Contact values are taken from tracking or its linked customer account.
$from=" FROM customer_utm_tracking t LEFT JOIN customers c ON c.id=t.customer_id WHERE (COALESCE(NULLIF(TRIM(c.mobile),''),NULLIF(TRIM(t.mobile),'')) IS NOT NULL OR COALESCE(NULLIF(TRIM(c.email),''),NULLIF(TRIM(t.email),'')) IS NOT NULL)";
$fields="SELECT t.id,t.customer_id,t.event_data,t.updated_at,COALESCE(NULLIF(TRIM(c.name),''),NULLIF(TRIM(t.customer_name),''),'Visitor') AS name,COALESCE(NULLIF(TRIM(c.mobile),''),NULLIF(TRIM(t.mobile),''),'') AS mobile,COALESCE(NULLIF(TRIM(c.email),''),NULLIF(TRIM(t.email),''),'') AS email";
try {
 $args=[];
 if($id){$from.=' AND t.id=?';$args[]=$id;}
 elseif($q!==''){$from.=" AND CONCAT_WS(' ',c.name,t.customer_name,c.mobile,t.mobile,c.email,t.email) LIKE ?";$args[]='%'.$q.'%';}
 $s=$db->prepare('SELECT COUNT(*)'.$from);$s->execute($args);$total=(int)$s->fetchColumn();
 $p=min($p,max(1,(int)ceil($total/$size)));$offset=($p-1)*$size;
 $s=$db->prepare($fields.$from.' ORDER BY t.updated_at DESC,t.id DESC LIMIT '.$size.' OFFSET '.$offset);$s->execute($args);$rows=$s->fetchAll(PDO::FETCH_ASSOC);
 if($id&&!$rows)http_response_code(404);
} catch(Throwable $e){$error=true;http_response_code(500);error_log('Customer tracking: '.get_class($e));}
$url=adminUrl('customer-tracking');
?>
<!doctype html><html lang="en"><head><?php include __DIR__.'/includes/header.php'; ?><title><?=ctH(getPageTitle($title))?></title>
<style>
.ct{max-width:1400px;margin:auto;color:#292524;font-size:13px}.ct *{box-sizing:border-box}.ct-head,.ct-tools,.ct-foot{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.ct-head{margin-bottom:18px}.ct h1{font-size:23px;font-weight:700;margin:0}.ct h2{font-size:17px;font-weight:700;margin:0}.ct-muted{color:#78716c;font-size:12px}.ct-panel{background:white;border:1px solid #e7e5e4;border-radius:14px;overflow:hidden;margin-bottom:14px}.ct-tools,.ct-foot{padding:15px;border-bottom:1px solid #eee}.ct-foot{border-bottom:0;border-top:1px solid #eee}.ct-btn{display:inline-flex;align-items:center;justify-content:center;padding:9px 13px;border:1px solid #ddd6cc;border-radius:8px;background:white;color:#292524;text-decoration:none;font-weight:600;cursor:pointer}.ct-primary{background:#92400e;color:white;border-color:#92400e}.ct input{padding:9px 12px;border:1px solid #d6d3d1;border-radius:8px;min-width:0;width:min(320px,100%)}.ct-scroll{overflow:auto}.ct table{width:100%;border-collapse:collapse;text-align:left}.ct th{background:#faf9f7;color:#78716c;text-transform:uppercase;font-size:11px;letter-spacing:.5px}.ct th,.ct td{padding:13px 15px;border-bottom:1px solid #f0eeeb;vertical-align:top;overflow-wrap:anywhere}.ct td strong{display:block}.ct-empty{padding:35px;text-align:center;color:#78716c}.ct-profile{padding:18px}.ct-timeline{padding:6px 20px 20px}.ct-event{display:grid;grid-template-columns:165px 1fr;gap:18px;padding:15px 0;border-bottom:1px solid #eee}.ct-event:last-child{border:0}.ct-event strong{font-size:14px}.ct-tag{color:#92400e;font-size:11px;font-weight:700}.ct a:focus-visible,.ct button:focus-visible,.ct input:focus-visible{outline:2px solid #d97706;outline-offset:2px}@media(max-width:640px){.ct table,.ct tbody,.ct tr,.ct td{display:block}.ct thead{display:none}.ct tr{padding:12px;border-bottom:1px solid #ddd}.ct td{padding:5px 0;border:0}.ct td:before{content:attr(data-label);display:block;color:#78716c;font-size:11px}.ct-event{grid-template-columns:1fr;gap:5px}.ct-btn{min-height:40px}}
</style></head><body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]"><div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div><?php include __DIR__.'/includes/sidebar.php'; ?><div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden"><?php include __DIR__.'/includes/topbar.php'; ?><main class="flex-1 overflow-y-auto p-3.5 sm:p-5"><section class="ct">
<header class="ct-head"><div><h1>Customer Tracking</h1><div class="ct-muted">Customer activity and website journey · IST</div></div><a class="ct-btn" href="<?=ctH($url)?>"><?=$id?'← Back to tracking':'Refresh'?></a></header>
<?php if($error):?><div class="ct-panel ct-empty">Unable to load tracking. Check the server error log.</div>
<?php else:?><div class="ct-panel"><form class="ct-tools" method="get" action="<?=ctH($url)?>"><input type="search" name="q" value="<?=ctH($q)?>" placeholder="Search name, mobile or email" aria-label="Search customers"><button class="ct-btn" type="submit">Search</button><span class="ct-muted"><?=number_format($total)?> tracking records</span></form><div class="ct-scroll"><table><thead><tr><th>Customer</th><th>Contact</th><th>Latest action</th><th>Last page / service</th><th>Activity time</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $r):$a=ctHistory($r['event_data']);$v=$a[0]??[];?><tr><td data-label="Customer"><strong><?=ctH($r['name'])?></strong><span class="ct-muted"><?=count($a)?> saved activities</span></td><td data-label="Contact"><?=ctH($r['mobile'])?><div class="ct-muted"><?=ctH($r['email'])?></div></td><td data-label="Latest action"><strong><?=ctH($v?ctAction($v):'No activity')?></strong><?=ctH($v['button']??'')?></td><td data-label="Last page / service"><?=ctH($v['page_name']??'—')?><div class="ct-muted"><?=ctH($v['domain_name']??'')?></div></td><td data-label="Activity time"><?=ctH(ctDate($v['time']??$r['updated_at']))?></td><td><a class="ct-btn ct-primary" href="<?=ctH(adminUrl('customer-tracking-view').'?id='.(int)$r['id'])?>">View Activity</a></td></tr><?php endforeach;?></tbody></table></div><?php if(!$rows):?><div class="ct-empty">No matching tracking records.</div><?php endif;?><div class="ct-foot"><span class="ct-muted">Page <?=$p?> of <?=max(1,(int)ceil($total/$size))?></span><div><?php if($p>1):?><a class="ct-btn" href="<?=ctH($url.'?'.http_build_query(['q'=>$q,'p'=>$p-1]))?>">Previous</a><?php endif;?> <?php if($p*$size<$total):?><a class="ct-btn" href="<?=ctH($url.'?'.http_build_query(['q'=>$q,'p'=>$p+1]))?>">Next</a><?php endif;?></div></div></div><?php endif;?>
</section></main></div></body></html>
