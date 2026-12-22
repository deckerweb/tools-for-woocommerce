<?php
/** Customer permissions, data provenance and order isolation integration checks. */
require getenv('TFWC_TEST_WP_LOAD');
$count=0;
function ck($yes,$label){global $count;if(!$yes)throw new RuntimeException($label);$count++;echo "PASS $label\n";}
$old=DDW_TWC_Settings::options();$users=[];$orders=[];
wp_set_current_user(1);
update_option(DDW_TWC_Settings::OPTION,array_replace($old,['customers_enabled'=>true,'quicknav_enabled'=>true]));
rest_get_server();
function request_customer($path,$method='GET',$body=[]){$r=new WP_REST_Request($method,'/tools-for-woocommerce/v1/customers'.$path);if($body)$r->set_body_params($body);return rest_do_request($r);}
try{
 $u=wp_insert_user(['user_login'=>'tfwc_fixture_'.wp_generate_password(8,false),'user_email'=>'tfwc-fixture@example.test','user_pass'=>wp_generate_password(),'role'=>'customer']);$users[]=$u;
 $shop=wp_insert_user(['user_login'=>'tfwc_manager_'.wp_generate_password(8,false),'user_pass'=>wp_generate_password(),'role'=>'shop_manager']);$users[]=$shop;
 $c=new WC_Customer($u);$c->set_billing_city('Original City');$c->set_billing_country('DE');$c->save();
 foreach([[$u,'tfwc-fixture@example.test','Account City'],[0,'tfwc-guest@example.test','Guest City'],[$u,'tfwc-guest@example.test','Separate Account City']]as[$id,$email,$city]){
  $o=wc_create_order(['customer_id'=>$id,'status'=>'processing']);$o->set_billing_email($email);$o->set_billing_first_name('Fixture');$o->set_billing_last_name('Test');$o->set_billing_city($city);$o->set_billing_country('DE');$o->save();$orders[]=$o;
  Automattic\WooCommerce\Admin\API\Reports\Customers\DataStore::update_registered_customer($u);
  Automattic\WooCommerce\Admin\API\Reports\Customers\DataStore::get_or_create_customer_from_order($o);
 }
 global $wpdb;
 $guest=(int)$wpdb->get_var($wpdb->prepare("SELECT customer_id FROM {$wpdb->prefix}wc_customer_lookup WHERE email=%s AND (user_id=0 OR user_id IS NULL)",'tfwc-guest@example.test'));
 $account=(int)$wpdb->get_var($wpdb->prepare("SELECT customer_id FROM {$wpdb->prefix}wc_customer_lookup WHERE user_id=%d",$u));
 ck($guest&&$account,'Native guest/account lookup IDs');
 $listRequest=new WP_REST_Request('GET','/tools-for-woocommerce/v1/customers');$listRequest->set_query_params(['search'=>'Guest City']);$guestResult=rest_do_request($listRequest)->get_data();$guestRows=array_values(array_filter($guestResult['items'],static fn($item)=>$item['id']===$guest));ck(count($guestRows)===1&&$guestRows[0]['count']===1,'Guest list has native order count');ck($guestRows[0]['last']['id']===$orders[1]->get_id(),'Guest list has native latest order');
 $r=request_customer('/'.$guest);ck($r->get_status()===200,'Guest detail accessible to admin');$d=$r->get_data();ck(count($d['orders'])===1,'Guest email does not include account orders');ck($d['addresses']['billing']['city']==='Guest City','Guest address comes from order');ck(!$d['editable'],'Guest cannot be edited');
 $admin_order=wc_create_order(['customer_id'=>1,'status'=>'processing']);$admin_order->set_billing_email('tfwc-admin@example.test');$admin_order->save();$orders[]=$admin_order;Automattic\WooCommerce\Admin\API\Reports\Customers\DataStore::get_or_create_customer_from_order($admin_order);
 $admin_lookup=(int)$wpdb->get_var("SELECT customer_id FROM {$wpdb->prefix}wc_customer_lookup WHERE user_id=1");
 wp_set_current_user(0);ck(request_customer('')->get_status()===401,'Anonymous denied');
 wp_set_current_user($u);ck(request_customer('/'.$account)->get_status()===403,'Customer denied');
 wp_set_current_user($shop);ck(request_customer('/'.$admin_lookup.'/addresses','POST',['revision'=>str_repeat('a',64),'billing'=>[],'shipping'=>[]])->get_status()===403,'Shop manager cannot edit administrator address');$r=request_customer('/'.$account);ck($r->get_status()===200,'Shop manager can view');$d=$r->get_data();ck($d['editable'],'Shop manager can edit customer address');
 $payload=['revision'=>$d['revision'],'billing'=>['city'=>'Updated City'],'shipping'=>[]];
 $r=request_customer('/'.$account.'/addresses','POST',$payload);ck($r->get_status()===200,'Shop manager updates address');ck((new WC_Customer($u))->get_billing_city()==='Updated City','Account address saved');ck(wc_get_order($orders[0]->get_id())->get_billing_city()==='Account City','Past order unchanged');
 ck(request_customer('/'.$account.'/addresses','POST',$payload)->get_status()===409,'Stale revision rejected');
 $d=request_customer('/'.$account)->get_data();$payload['revision']=$d['revision'];$payload['billing']=['country'=>'XX'];ck(request_customer('/'.$account.'/addresses','POST',$payload)->get_status()===400,'Invalid country rejected');
 $payload['billing']=['role'=>'administrator'];ck(request_customer('/'.$account.'/addresses','POST',$payload)->get_status()===400,'Unknown address property rejected');
 ck(request_customer('/'.$guest.'/addresses','POST',$payload)->get_status()===400,'Invalid schema rejected before guest write');
 $payload['billing']=[];ck(request_customer('/'.$guest.'/addresses','POST',$payload)->get_status()===403,'Guest write denied');
 wp_set_current_user(1);$r=request_customer('?');
 $r=new WP_REST_Request('GET','/tools-for-woocommerce/v1/customers');$r->set_param('search','tfwc-');$r->set_param('kind','guest');$list=rest_do_request($r);ck($list->get_status()===200,'Search and guest filter');ck(count($list->get_data()['items'])===1,'Guest search filtered');
 $r=new WP_REST_Request('GET','/tools-for-woocommerce/v1/customers');$r->set_param('search',"' OR 1=1 --");ck(count(rest_do_request($r)->get_data()['items'])===0,'Search stays a literal SQL value');
 $r=new WP_REST_Request('GET','/tools-for-woocommerce/v1/customers');$r->set_param('sort','name DESC; DROP TABLE users');ck(rest_do_request($r)->get_status()===400,'Sort injection rejected by schema');
 foreach(['name','email','city','kind','orders','last_order']as$sort){$r=new WP_REST_Request('GET','/tools-for-woocommerce/v1/customers');$r->set_param('sort',$sort);$r->set_param('direction','desc');ck(rest_do_request($r)->get_status()===200,'Global sort '.$sort);}
 foreach([['0176 2255 2654','DE','tel:+4917622552654'],['0049 30 123456','DE','tel:+4930123456'],['030123456','AT','tel:030123456'],['+49 (0)30 123456','DE','tel:+4930123456'],['phone extension 3','DE','']]as[$phone,$country,$expected])ck(DDW_TWC_Customers::phone_uri($phone,$country)===$expected,'Phone normalization '.$phone);
 for($i=0;$i<21;$i++){$o=wc_create_order(['status'=>'processing']);$o->set_billing_email('global-sort-'.$i.'@example.test');$o->set_date_created('2020-01-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT).' 12:00:00');$o->save();$orders[]=$o;Automattic\WooCommerce\Admin\API\Reports\Customers\DataStore::get_or_create_customer_from_order($o);if($i===20){$o=wc_create_order(['status'=>'processing']);$o->set_billing_email('global-sort-'.$i.'@example.test');$o->save();$orders[]=$o;}}
 foreach(['orders','last_order']as$sort){$r=new WP_REST_Request('GET','/tools-for-woocommerce/v1/customers');$r->set_param('sort',$sort);$r->set_param('direction','desc');$r->set_param('search','global-sort-');$result=rest_do_request($r);ck($result->get_data()['total']===21,'Global pagination total '.$sort);ck($result->get_data()['items'][0]['email']==='global-sort-20@example.test','Global sorting precedes pagination '.$sort);}
 $counts=DDW_TWC_QuickNav::order_counts();ck(isset($counts['wc-processing'])&&!in_array(0,$counts,true),'Only nonzero toolbar counts');
 update_option(DDW_TWC_Settings::OPTION,array_replace($old,['customers_enabled'=>false]));ck(request_customer('/'.$account)->get_status()===403,'Disabled module blocks REST');
 echo "$count customer integration checks passed.\n";
}finally{
 wp_set_current_user(1);foreach($orders as$o)$o->delete(true);require_once ABSPATH.'wp-admin/includes/user.php';foreach($users as$u)wp_delete_user($u);update_option(DDW_TWC_Settings::OPTION,$old);
}
