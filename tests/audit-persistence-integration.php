<?php
/** Audit F-01/F-02/F-03 regression; run only against the existing neutral test database. */
require getenv('TFWC_TEST_WP_LOAD');wp_set_current_user(1);rest_get_server();
$n=0;function ck($v,$m){global$n;if(!$v)throw new RuntimeException($m);echo 'PASS '.++$n.' '.$m."\n";}
$keys=['ddw_twc_settings','ddw_twc_email_design','ddw_twc_google_feed_cache','ddw_twc_google_feed_state','ddw_twc_google_feed_revision','ddw_twc_write_lock'];$old=[];foreach($keys as$k)$old[$k]=get_option($k,null);
$cache='ddw_twc_google_feed_cache';$state='ddw_twc_google_feed_state';$blockCache=static fn($new,$old)=>$old;$blockState=static fn($new,$old)=>$old;
$noProducts=static function($posts,$q){return $q->get('post_type')===['product','product_variation']?[]:$posts;};
add_filter('posts_pre_query',$noProducts,10,2);
try{
 update_option('ddw_twc_write_lock','1:abandoned',false);
 ck(DDW_TWC_Write_Lock::run(static fn()=>'ok')==='ok','Legacy abandoned option cannot block connection/process mutex');
 $actual=get_option('ddw_twc_settings');wp_cache_set('ddw_twc_settings',['poison'=>'stale'],'options');ck(DDW_TWC_Write_Lock::run(static fn()=>get_option('ddw_twc_settings'))===$actual,'Cached stale option is invalidated before mutation');
 ck(is_wp_error(DDW_TWC_Write_Lock::run(static fn()=>DDW_TWC_Write_Lock::run(static fn()=>true))),'Reentrant/active writer rejected');
 try{DDW_TWC_Write_Lock::run(static function(){throw new RuntimeException('fixture');});}catch(RuntimeException $e){}
 ck(DDW_TWC_Write_Lock::run(static fn()=>true)===true,'Exception releases mutex');
 $s=DDW_TWC_Settings::options();$s['operation_mode']='standard';$s['catalog_enabled']=false;$s['google_feed']=DDW_TWC_Google_Feed::defaults();update_option('ddw_twc_settings',$s);
 $ok=DDW_TWC_Google_Feed::build();ck(!is_wp_error($ok)&&$ok['ok'],'Atomic complete snapshot saved');
 $snapshot=get_option($cache);ck($snapshot['state']===$ok&&$snapshot['fingerprint']===$ok['fingerprint'],'XML and success diagnostics share one publication option');
 $status=new ReflectionMethod(DDW_TWC_Google_Feed::class,'build_state');ck($status->invoke(null)===$ok,'Admin reads authoritative snapshot diagnostics');
 // A failed update must retain the previous complete snapshot and return an error.
 add_filter('pre_update_option_'.$cache,$blockCache,10,2);
 $fail=DDW_TWC_Google_Feed::build();ck(is_wp_error($fail),'Cache persistence failure never returns success');ck(get_option($cache)===$snapshot,'Last complete snapshot retained after failed cache update');
 ck($status->invoke(null)['ok']===false,'Later failed attempt supersedes successful admin status');
 add_filter('pre_update_option_'.$state,$blockState,10,2);$fail=DDW_TWC_Google_Feed::build();ck(is_wp_error($fail),'Both storage failures still return error');
 remove_filter('pre_update_option_'.$cache,$blockCache,10);
 $ok=DDW_TWC_Google_Feed::build();ck(!is_wp_error($ok),'Failed obsolete separate status write cannot split atomic snapshot');ck(get_option($cache)['state']===$ok&&$status->invoke(null)===$ok,'New success supersedes older failed attempt even in same second');
 remove_filter('pre_update_option_'.$state,$blockState,10);
 // Reuse the exact intended snapshot via an update filter: update_option false is not itself failure.
 // Native unchanged-value behavior is exercised on the resulting authoritative option.
 $snap=get_option($cache);ck(update_option($cache,$snap,false)===false&&get_option($cache)===$snap,'Identical stored value is not a storage failure');
 $race=static function($name)use($cache){if($name===$cache)DDW_TWC_Google_Feed::invalidate();};add_action('updated_option',$race,10,1);
 $fail=DDW_TWC_Google_Feed::build();remove_action('updated_option',$race,10);ck(is_wp_error($fail),'Concurrent product revision change during publication is detected');
 // A disabled, privately built snapshot must also be invalidated by later product changes.
 $before=get_option('ddw_twc_google_feed_revision');DDW_TWC_Google_Feed::invalidate();ck(get_option('ddw_twc_google_feed_revision')!==$before,'Disabled private snapshot invalidation retained');
 // Missing, null, malformed and stale revisions are rejected on both controller and REST paths.
 foreach(['draft','publish']as$route){
  foreach(['missing'=>null,'null'=>null,'array'=>[],'short'=>'bad','stale'=>str_repeat('0',64)]as$case=>$rev){
   $before=get_option('ddw_twc_email_design');$q=new WP_REST_Request('POST','/ddw-twc/v1/email/'.$route);$q['design']=['header_text'=>'Audit fixture'];if($case!=='missing')$q['revision']=$rev;
   $out=$route==='draft'?DDW_TWC_Email_Designer::save($q):DDW_TWC_Email_Designer::publish($q);ck(is_wp_error($out)&&get_option('ddw_twc_email_design')===$before,$route.' direct '.$case.' denied without mutation');
   ck(rest_do_request($q)->get_status()>=400,$route.' REST '.$case.' rejected');
  }
  $current=DDW_TWC_Email_Designer::get()['revision'];$q=new WP_REST_Request('POST','/ddw-twc/v1/email/'.$route);$q['design']=['header_text'=>'Audit '.$route];$q['revision']=$current;
  ck(rest_do_request($q)->get_status()===200,$route.' valid revision accepted');
  ck(rest_do_request($q)->get_status()===409,$route.' second editor using same revision rejected');
 }
 echo "$n audit persistence/revision checks passed.\n";
}finally{
 remove_filter('pre_update_option_'.$cache,$blockCache,10);remove_filter('pre_update_option_'.$state,$blockState,10);remove_filter('posts_pre_query',$noProducts,10);
 foreach($old as$k=>$v){if($v===null)delete_option($k);else update_option($k,$v,false);}
 wp_clear_scheduled_hook('ddw_twc_google_feed_refresh');
}
