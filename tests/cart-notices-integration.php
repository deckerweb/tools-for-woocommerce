<?php
/** Real WordPress REST/option/commerce integration for safe, conditional notices. */
require getenv('TFWC_TEST_WP_LOAD');wp_set_current_user(1);rest_get_server();
$old=get_option(DDW_TWC_Settings::OPTION);$n=0;
function cn_check($yes,$label){global$n;if(!$yes)throw new RuntimeException($label);echo 'PASS '.$label."\n";$n++;}
function cn_request($method,$path='',$data=[]){$r=new WP_REST_Request($method,'/tools-for-woocommerce/v1/cart-notices'.$path);$r->set_body_params($data);return rest_do_request($r);}
function cn_rule($changes=[]){return DDW_TWC_Cart_Notices::clean([array_replace(['id'=>'fixture-one','name'=>'Fixture','enabled'=>true,'message'=>'Add {remaining_amount}. {products}','places'=>['cart','checkout','manual'],'type'=>'amount','target'=>100],$changes)])[0];}
$c=['amount'=>60.0,'quantity'=>2.0,'now'=>current_datetime()->setTime(12,0)->getTimestamp(),'referrer'=>'example.com','lines'=>[['ids'=>[12,10],'name'=>'Example <script>','quantity'=>2.0,'categories'=>[5,3],'category_names'=>['Category']]]];
try{
 $r=cn_rule();$test=DDW_TWC_Cart_Notices::evaluate($r,$c);cn_check($test['matches'],'Amount notice below target');cn_check(str_contains($test['values']['{remaining_amount}'],'40'),'Remaining amount calculated');
 cn_check(!DDW_TWC_Cart_Notices::evaluate($r,array_replace($c,['amount'=>100]))['matches'],'Notice disappears exactly at target');cn_check(!DDW_TWC_Cart_Notices::evaluate($r,array_replace($c,['quantity'=>0,'lines'=>[]]))['matches'],'No notice on empty cart');
 cn_check(!DDW_TWC_Cart_Notices::evaluate(cn_rule(['minimum'=>70]),$c)['matches'],'Lower threshold respected');
 cn_check(DDW_TWC_Cart_Notices::evaluate(cn_rule(['type'=>'products','products'=>[10]]),$c)['matches'],'Parent product matches variation');
 cn_check(!DDW_TWC_Cart_Notices::evaluate(cn_rule(['type'=>'products','products'=>[99]]),$c)['matches'],'Absent product does not match');
 cn_check(!DDW_TWC_Cart_Notices::evaluate(cn_rule(['exclude_products'=>[12]]),$c)['matches'],'Excluded product hides notice');
 cn_check(DDW_TWC_Cart_Notices::evaluate(cn_rule(['type'=>'categories','categories'=>[3]]),$c)['matches'],'Category matches snapshot including ancestor');
 cn_check(!DDW_TWC_Cart_Notices::evaluate(cn_rule(['exclude_categories'=>[5]]),$c)['matches'],'Excluded category hides notice');
 cn_check(DDW_TWC_Cart_Notices::evaluate(cn_rule(['type'=>'products','products'=>[12],'min_quantity'=>2,'max_quantity'=>2]),$c)['matches'],'Inclusive quantity boundary');
 cn_check(!DDW_TWC_Cart_Notices::evaluate(cn_rule(['min_quantity'=>3]),$c)['matches'],'Minimum quantity');
 cn_check(DDW_TWC_Cart_Notices::evaluate(cn_rule(['type'=>'referrer','host'=>'example.com']),$c)['matches'],'Exact referrer host');
 cn_check(!DDW_TWC_Cart_Notices::evaluate(cn_rule(['type'=>'referrer','host'=>'ample.com']),$c)['matches'],'Referrer is not substring matched');
 $days=[(int)current_datetime()->format('N')];$deadline=cn_rule(['type'=>'deadline','time'=>'14:00','days'=>$days]);cn_check(DDW_TWC_Cart_Notices::evaluate($deadline,$c)['matches'],'Daily deadline in shop timezone');
 cn_check(!DDW_TWC_Cart_Notices::evaluate($deadline,array_replace($c,['now'=>current_datetime()->setTime(14,0)->getTimestamp()]))['matches'],'Deadline notice ends at exact deadline');
 cn_check(!DDW_TWC_Cart_Notices::evaluate(cn_rule(['start'=>current_datetime()->modify('+1 day')->format('Y-m-d\TH:i')]),$c)['matches'],'Scheduled future notice hidden');
 cn_check(!DDW_TWC_Cart_Notices::evaluate(cn_rule(['end'=>current_datetime()->modify('-1 day')->format('Y-m-d\TH:i')]),$c)['matches'],'Expired notice hidden');
 cn_check(!DDW_TWC_Cart_Notices::clean([['id'=>'bad','enabled'=>true,'type'=>'unknown']])[0]['enabled'],'Unknown imported type fails closed');
 $safe=cn_rule(['message'=>'<script>alert(1)</script><strong>safe</strong><a href="javascript:alert(1)">link</a>','url'=>'javascript:alert(1)']);cn_check(!str_contains($safe['message'],'<script')&&!str_contains($safe['message'],'javascript:')&&$safe['url']==='','HTML and URL sanitized');cn_check(str_contains($test['values']['{products}'],'&lt;script&gt;'),'Dynamic product names escaped');
 cn_check(!DDW_TWC_Cart_Notices::clean([array_replace($r,['start'=>'2026-02-31T12:00'])])[0]['enabled'],'Invalid imported date pauses rule');
 cn_check(!DDW_TWC_Cart_Notices::clean([array_replace($r,['type'=>'deadline','time'=>'bad'])])[0]['enabled'],'Invalid imported deadline pauses rule');
 wp_set_current_user(0);cn_check(cn_request('GET')->get_status()===401,'Anonymous configuration denied');cn_check(cn_request('POST','/preview',['notice'=>$r])->get_status()===401,'Anonymous simulation denied');wp_set_current_user(1);
 $state=cn_request('GET')->get_data();$before=$old;$r['enabled']=false;$save=cn_request('POST','',['enabled'=>false,'notices'=>[$r],'revision'=>$state['revision']]);cn_check($save->get_status()===200,'Save paused configuration');$state=$save->get_data();
 cn_check(cn_request('POST','',['enabled'=>true,'notices'=>[$r],'revision'=>str_repeat('0',64)])->get_status()===409,'Stale save rejected');
 cn_check(cn_request('POST','',['enabled'=>true,'notices'=>[array_replace($r,['start'=>'2026-02-31T12:00'])],'revision'=>$state['revision']])->get_status()===400,'Impossible date rejected');
 cn_check(cn_request('POST','',['enabled'=>true,'notices'=>[array_replace($r,['type'=>'invalid'])],'revision'=>$state['revision']])->get_status()===400,'Invalid condition rejected');
 cn_check(cn_request('POST','',['enabled'=>true,'notices'=>[array_replace($r,['start'=>"bad\0date"])],'revision'=>$state['revision']])->get_status()===400,'NUL date rejected without exception');
 $preview=cn_request('POST','/preview',['notice'=>cn_rule(),'amount'=>60]);cn_check($preview->get_status()===200&&$preview->get_data()['matches'],'Sample preview works without real cart');
 cn_check(DDW_TWC_Cart_Notices::html('cart')==='','Disabled module emits nothing');
 $current=get_option(DDW_TWC_Settings::OPTION);foreach($before as$key=>$v){if(!in_array($key,['cart_notices','cart_notices_enabled'],true))cn_check(($current[$key]??null)===$v,'Unrelated setting retained: '.$key);}
 echo $n.' notice integration checks passed.'."\n";
}finally{wp_set_current_user(1);if($old===false)delete_option(DDW_TWC_Settings::OPTION);else update_option(DDW_TWC_Settings::OPTION,$old);}
