<?php
/** Native template multi-part failure injection; neutral database only. */
require getenv('TFWC_TEST_WP_LOAD');wp_set_current_user(1);add_filter('pre_wp_mail',static fn()=>true);
$n=0;function ck($v,$m){global$n;if(!$v)throw new RuntimeException($m);echo 'PASS '.++$n.' '.$m."\n";}
$old=get_option(DDW_TWC_Settings::OPTION);$ids=[];$filters=[];
function snap($ids){$out=[];foreach($ids as$id){clean_post_cache($id);$meta=get_post_meta($id);ksort($meta);$out[$id]=[get_post($id)->to_array(),$meta];}return$out;}
try{
 ck(DDW_TWC_Germanized_PDF::available(),'Real StoreaBill APIs ready');
 $s=DDW_TWC_Settings::options();$s['pdf_enabled']=true;$s['pdf_logo']=0;$s['pdf_margin']=23;$s['pdf_ink']='#123456';update_option(DDW_TWC_Settings::OPTION,$s);
 $root=new Vendidero\StoreaBill\Document\DefaultTemplate();$root->set_document_type('invoice');$root->set_status('draft');$root->set_title('Neutral atomic PDF fixture');$root->set_content('Original root content');$root->save();$ids[]=$root->get_id();update_post_meta($ids[0],'_ddw_twc_pdf_source',99999999);
 $child=new Vendidero\StoreaBill\Document\FirstPageTemplate();$child->set_parent_id($ids[0]);$child->set_status('draft');$child->set_content('Original first page');$child->save();$ids[]=$child->get_id();
 ck(sab_get_document_template($ids[0])->has_custom_first_page(),'Real custom first-page draft');
 foreach(['root','child','profile','throw']as$case){
  $before=snap($ids);$hit=false;
  if($case==='profile'){$hook='update_post_metadata';$f=static function($check,$id,$key)use(&$hit,$ids){if($id===$ids[0]&&$key==='_ddw_twc_pdf_design'){$hit=true;return false;}return$check;};add_filter($hook,$f,10,3);}
  elseif($case==='throw'){$hook='update_post_metadata';$f=static function($check,$id,$key)use(&$hit,$ids){if($id===$ids[1]&&$key==='_margins'){$hit=true;throw new RuntimeException('Neutral save interruption');}return$check;};add_filter($hook,$f,10,3);}
  else{$target=$case==='root'?$ids[0]:$ids[1];$hook='update_post_metadata';$f=static function($check,$id,$key)use(&$hit,$target){if($id===$target&&$key==='_margins'){$hit=true;return false;}return$check;};add_filter($hook,$f,10,3);}
  $r=DDW_TWC_Germanized_PDF::change('apply',$ids[0],DDW_TWC_Germanized_PDF::revision($ids[0]));remove_filter($hook,$f,10);
  ck($hit,'Injected '.$case.' storage failure reached');ck(is_wp_error($r),$case.' failure never reports success');ck(snap($ids)===$before,$case.' restores both native parts and profile exactly');
 }
 $r=DDW_TWC_Germanized_PDF::change('apply',$ids[0],DDW_TWC_Germanized_PDF::revision($ids[0]));ck($r===$ids[0],'Both parts and metadata commit together');ck(get_post_meta($ids[0],'_ddw_twc_pdf_design',true)['pdf_margin']===23,'Committed profile matches');
 ck(!get_post_meta($ids[0],'_ddw_twc_pdf_pending',true),'Completion marker cleared only after commit');
 update_post_meta($ids[0],'_ddw_twc_pdf_pending','interrupted-fixture');
 ck(is_wp_error(DDW_TWC_Germanized_PDF::template($ids[0])),'Interrupted draft blocked in TfWC');wp_update_post(['ID'=>$ids[0],'post_status'=>'publish']);ck(get_post_status($ids[0])==='draft','Native publication cannot use interrupted root');wp_update_post(['ID'=>$ids[1],'post_status'=>'publish']);ck(get_post_status($ids[1])==='draft','Native publication cannot use interrupted first page');ck(DDW_TWC_Germanized_PDF::guard_default($ids[0])===0,'Missing safe original uses native default fallback');
 delete_post_meta($ids[0],'_ddw_twc_pdf_pending');echo "$n PDF atomic native checks passed.\n";
}finally{foreach(array_reverse($ids)as$id)wp_delete_post($id,true);update_option(DDW_TWC_Settings::OPTION,$old);}
