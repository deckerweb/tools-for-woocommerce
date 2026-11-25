<?php
/** Authorised complete order previews, fictional fallback and editor-only address warnings. */
require getenv('TFWC_TEST_WP_LOAD');
wp_set_current_user(1);
$settings=get_option(DDW_TWC_Settings::OPTION);$design=get_option(DDW_TWC_Email_Designer::OPTION);$orders=[];$product=null;$checks=0;$mail_calls=0;
function email_check($yes,$label){global$checks;if(!$yes)throw new RuntimeException($label);echo 'PASS '.$label."\n";$checks++;}
function email_request($email,$number='',$real=true,$route='/preview'){$r=new WP_REST_Request('POST','/ddw-twc/v1/email'.$route);$r->set_body_params(['email'=>$email,'orderNumber'=>$number,'realOrder'=>$real,'design'=>['item_sku'=>'yes']]);return rest_do_request($r);}
$block_mail=static function($previous,$args)use(&$mail_calls){$mail_calls++;return true;};add_filter('pre_wp_mail',$block_mail,PHP_INT_MAX,2);
$shipping_enabled=static fn()=>'yes';$shipping_destination=static fn()=>'shipping';add_filter('pre_option_woocommerce_calc_shipping',$shipping_enabled);add_filter('pre_option_woocommerce_ship_to_destination',$shipping_destination);
try{
 rest_get_server();
 $product=new WC_Product_Simple();$product->set_name('TfWC Preview Fixture Product');$product->set_regular_price(12);$product->set_virtual(false);$product->save();
 $order=wc_create_order();$orders[]=$order;$order->set_address(['first_name'=>'AlexFixture','last_name'=>'ExampleFixture','company'=>'Fixture Company','address_1'=>'Fixture Street 42','address_2'=>'Fixture Floor 2','city'=>'Fixture City','postcode'=>'10115','country'=>'DE','email'=>'fixture-preview@example.invalid','phone'=>'+4930123456'],'billing');$order->set_address(['first_name'=>'DeliveryFixture','last_name'=>'RecipientFixture','address_1'=>'Delivery Street 8','city'=>'Delivery City','postcode'=>'20095','country'=>'DE'],'shipping');$order->set_customer_note('Fixture customer note');$item=$order->add_product($product,1);$line=$order->get_item($item);$line->add_meta_data('Format','Fixture Blue Edition',true);$line->save();$shipping=new WC_Order_Item_Shipping();$shipping->set_method_id('flat_rate');$shipping->set_method_title('Fixture shipping');$order->add_item($shipping);$order->calculate_totals();$order->save();
 $number=$order->get_order_number();$before=hash('sha256',serialize(wc_get_order($order->get_id())->get_data()));
 $opts=DDW_TWC_Settings::options();$opts['preview_real_orders']=false;update_option(DDW_TWC_Settings::OPTION,$opts);
 $r=email_request('WC_Email_Customer_Processing_Order',$number);$out=$r->get_data();
 email_check($r->get_status()===200&&$out['context']===null,'Saved data permission required even with forged realOrder=true');
 $sample=DDW_TWC_Email_Designer::sample_address([]);
 email_check(str_contains($out['html'],$sample['first_name'])&&str_contains($out['html'],$sample['last_name'])&&str_contains($out['html'],$sample['address_1']),'Fictional preview has full sample name and street');
 email_check(!str_contains($out['html'],'AlexFixture')&&!str_contains($out['html'],'Fixture Street 42'),'Disabled permission does not expose fixture identity');
 email_check(empty($out['addressGaps']),'Fictional preview has no real-order address warnings');
 $opts['preview_real_orders']=true;update_option(DDW_TWC_Settings::OPTION,$opts);$baseline=$mail_calls;
 foreach(['WC_Email_New_Order','WC_Email_Customer_On_Hold_Order','WC_Email_Customer_Processing_Order','WC_Email_Customer_Completed_Order','WC_Email_Customer_Invoice']as$id){
  $r=email_request($id,$number);$out=$r->get_data();email_check($r->get_status()===200&&($out['context']['number']??null)===$number,'Authorised preview selects order: '.$id);
  email_check(str_contains($out['html'],'AlexFixture')&&str_contains($out['html'],'ExampleFixture')&&str_contains($out['html'],'Fixture Street 42')&&str_contains($out['html'],'Fixture Company'),'Complete billing data: '.$id);
  email_check(str_contains($out['html'],'Fixture Blue Edition'),'Item/variant details retained: '.$id);
  email_check(empty($out['addressGaps']),'Complete addresses have no warnings: '.$id);
  $html=new WP_HTML_Tag_Processor($out['html']);$active=false;while($html->next_tag('A')){$active=$active||$html->get_attribute('href')!==null;}email_check(!$active,'Preview links remain inert: '.$id);
 }
 email_check(str_contains($out['html'],'DeliveryFixture')&&str_contains($out['html'],'Delivery Street 8'),'Complete shipping data retained');
 email_check($mail_calls===$baseline,'Preview requests do not invoke mail delivery');
 email_check(hash('sha256',serialize(wc_get_order($order->get_id())->get_data()))===$before,'Preview leaves stored order data unchanged');
 $r=email_request('WC_Email_Customer_Processing_Order',$number,false);email_check($r->get_data()['context']===null&&!str_contains($r->get_data()['html'],'AlexFixture'),'Per-request sample choice overrides enabled data permission');
 $denied=static function($caps,$cap,$user,$args)use($order){return in_array($cap,['edit_shop_order','edit_post'],true)&&absint($args[0]??0)===absint($order->get_id())?['do_not_allow']:$caps;};add_filter('map_meta_cap',$denied,PHP_INT_MAX,4);$r=email_request('WC_Email_Customer_Processing_Order',$number);remove_filter('map_meta_cap',$denied,PHP_INT_MAX);email_check(in_array($r->get_status(),[403,404],true),'Object permission denial prevents order preview');
 wp_set_current_user(0);email_check(email_request('WC_Email_Customer_Processing_Order',$number)->get_status()===401,'Anonymous user denied');wp_set_current_user(1);
 $order->set_billing_last_name('');$order->set_billing_address_1('');$order->save();$before=hash('sha256',serialize(wc_get_order($order->get_id())->get_data()));$r=email_request('WC_Email_Customer_Processing_Order',$number);$out=$r->get_data();email_check(in_array('last_name',$out['addressGaps']['billing']??[],true)&&in_array('address_1',$out['addressGaps']['billing']??[],true),'Missing required field names returned as metadata');
 email_check(!str_contains($out['html'],$sample['address_1'])&&!str_contains($out['html'],'addressGaps'),'Missing real fields are not replaced with sample data or editor metadata');
 email_check(hash('sha256',serialize(wc_get_order($order->get_id())->get_data()))===$before,'Incomplete order remains unchanged');
 email_check(DDW_TWC_Email_Designer::salutation_spacing('Hallo Alex ,')==='Hallo Alex,'&&DDW_TWC_Email_Designer::salutation_spacing('Hallo Alex Example,')==='Hallo Alex Example,','Salutation comma spacing cleaned without changing full names');
 email_check(!has_filter('woocommerce_email_preview_dummy_address',[DDW_TWC_Email_Designer::class,'sample_address'])&&!has_filter('woocommerce_gzd_email_title',[DDW_TWC_Email_Designer::class,'salutation_spacing']),'Temporary preview/render filters removed');
 echo $checks.' email preview integration checks passed.'."\n";
}finally{wp_set_current_user(1);foreach($orders as$o)$o->delete(true);if($product)$product->delete(true);if($settings===false)delete_option(DDW_TWC_Settings::OPTION);else update_option(DDW_TWC_Settings::OPTION,$settings);if($design===false)delete_option(DDW_TWC_Email_Designer::OPTION);else update_option(DDW_TWC_Email_Designer::OPTION,$design);remove_filter('pre_wp_mail',$block_mail,PHP_INT_MAX);remove_filter('pre_option_woocommerce_calc_shipping',$shipping_enabled);remove_filter('pre_option_woocommerce_ship_to_destination',$shipping_destination);}
