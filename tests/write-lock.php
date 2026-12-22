<?php
/** Connection-lock failure cases; pure in-memory MySQL interface, no database writes. */
define('ABSPATH',__DIR__);define('DB_NAME','audit-fixture');
class WP_Error{function __construct(public $code,public $message,public $data=[]){} }
class DDW_TWC_Settings{const OPTION='settings';}class DDW_TWC_Email_Designer{const OPTION='email';}
function __($s,$d){return$s;}function wp_cache_delete($k,$g){}
$wpdb=new class{public $options='fixture_options';public $acquire='1';public $release='1';public $calls=[];function prepare($sql,...$a){return$sql;}function get_var($sql){$this->calls[]=$sql;return str_contains($sql,'RELEASE_LOCK')?$this->release:$this->acquire;}};
require __DIR__.'/../includes/write-lock.php';$n=0;function ck($v,$m){global$n;if(!$v)throw new Exception($m);echo 'PASS '.++$n.' '.$m."\n";}
ck(DDW_TWC_Write_Lock::run(static fn()=>42)===42,'Callback result retained');
$wpdb->acquire='0';$called=false;$v=DDW_TWC_Write_Lock::run(function()use(&$called){$called=true;});ck($v->code==='ddw_twc_busy'&&!$called,'Active connection prevents competing callback');
$wpdb->acquire=null;$v=DDW_TWC_Write_Lock::run(static fn()=>true);ck($v->code==='ddw_twc_lock_unavailable','Unavailable lock fails closed');
$wpdb->acquire='1';$v=DDW_TWC_Write_Lock::run(static fn()=>DDW_TWC_Write_Lock::run(static fn()=>true));ck($v->code==='ddw_twc_busy','Reentrant GET_LOCK cannot bypass exclusive writer');
$wpdb->release='0';$v=DDW_TWC_Write_Lock::run(static fn()=>true);ck($v->code==='ddw_twc_lock_release','Release failure is not reported as full success');
$v=DDW_TWC_Write_Lock::run(static fn()=>true);ck($v->code==='ddw_twc_busy','Failed release retains in-process ownership until shutdown retry');$wpdb->release='1';
echo "$n MySQL mutex model checks passed; no actual server assertion.\n";
