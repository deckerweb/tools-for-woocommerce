<?php
/** Shop-only scope, navigation safety and administrator diagnostics integration checks. */
define('WP_ADMIN',true);require getenv('TFWC_TEST_WP_LOAD');wp_set_current_user(1);
require_once dirname(DDW_TWC_FILE).'/includes/admin-menu.php';
$old=DDW_TWC_Settings::options();$count=0;$user=0;
function menu_check($yes,$label){global$count;if(!$yes)throw new RuntimeException($label);echo 'PASS '.$label."\n";$count++;}
function child_urls($sub,$parent){return array_column($sub[$parent]??[],2);}
$menu=[['WooCommerce','manage_woocommerce','woocommerce'],['Products','edit_products','edit.php?post_type=product'],['Pages','edit_pages','edit.php?post_type=page'],['Other plugin','manage_options','other-plugin']];
$submenu=['woocommerce'=>[['Orders','edit_shop_orders','edit.php?post_type=shop_order'],['Native customers','manage_woocommerce','admin.php?page=wc-admin&path=/customers'],['Status','manage_woocommerce','wc-status'],['TfWC','manage_options','tools-for-woocommerce'],['Extra','manage_woocommerce','vendor-extra']], 'edit.php?post_type=product'=>[['Products','edit_products','edit.php?post_type=product'],['New product','edit_products','post-new.php?post_type=product']], 'edit.php?post_type=page'=>[['All pages','edit_pages','edit.php?post_type=page']], 'other-plugin'=>[['Other','manage_options','other-plugin']]];
try{
 $cat=DDW_TWC_Admin_Menu::catalog($menu,$submenu);
 menu_check(count($cat)===7,'Only shop-scoped entries collected');
 $blank=$submenu;$blank['woocommerce'][]=[null,'manage_woocommerce','blank-fixture'];menu_check(count(DDW_TWC_Admin_Menu::catalog($menu,$blank))===7,'Empty native menu labels ignored without PHP deprecation');
 $status=DDW_TWC_Admin_Menu::entry_id('admin.php?page=wc-status');$orders=DDW_TWC_Admin_Menu::entry_id('edit.php?post_type=shop_order');$extra=DDW_TWC_Admin_Menu::entry_id('admin.php?page=vendor-extra');$settings=DDW_TWC_Admin_Menu::entry_id('admin.php?page=tools-for-woocommerce');
 menu_check(isset($cat[$extra]),'Unknown extension inside WooCommerce included');
 menu_check(DDW_TWC_Admin_Menu::entry_id('admin.php?page=wc-orders')===$orders,'Order placement survives HPOS switch');
 menu_check(DDW_TWC_Admin_Menu::entry_id('admin.php?page=wc-orders&status=wc-processing')!==$orders&&DDW_TWC_Admin_Menu::entry_id('edit.php?post_type=shop_order&post_status=wc-processing')!==$orders,'Filtered order menu entries have independent identities');
 $layout=[$status=>['area'=>'shop','order'=>0],$orders=>['area'=>'management','order'=>1,'label'=>'Aufträge kompakt'],$extra=>['area'=>'hidden','order'=>2],$settings=>['area'=>'hidden','order'=>3]];
 update_option(DDW_TWC_Settings::OPTION,array_replace($old,['split_admin_menu'=>true,'shop_menu_layout'=>$layout]));
 [$out,$sub]=$result=DDW_TWC_Admin_Menu::split($menu,$submenu);
 menu_check(in_array('admin.php?page=wc-status',child_urls($sub,'woocommerce'),true),'Status can be moved into Shop');
 menu_check(in_array('edit.php?post_type=shop_order',child_urls($sub,'tfwc-woocommerce-management'),true),'Orders can be moved into Management');
 menu_check(!in_array('admin.php?page=vendor-extra',array_merge(child_urls($sub,'woocommerce'),child_urls($sub,'tfwc-woocommerce-management')),true),'Hidden extension removed from displayed menus');
 menu_check(in_array('admin.php?page=tools-for-woocommerce',child_urls($sub,'tfwc-woocommerce-management'),true),'TfWC settings cannot be hidden by forged layout');
 menu_check($sub['edit.php?post_type=page']===$submenu['edit.php?post_type=page']&&$sub['other-plugin']===$submenu['other-plugin'],'Unrelated WordPress menus unchanged');
 menu_check(in_array('Aufträge kompakt',array_column($sub['tfwc-woocommerce-management'],0),true),'Custom label applied to split sidebar');
 menu_check($sub['woocommerce'][0][2]==='admin.php?page=wc-status','Custom order applied');
 update_option(DDW_TWC_Settings::OPTION,array_replace($old,['split_admin_menu'=>false,'shop_menu_layout'=>$layout]));
 [$out,$sub]=DDW_TWC_Admin_Menu::split($menu,$submenu);
 menu_check(in_array('Aufträge kompakt',array_column($sub['woocommerce'],0),true),'Custom label applied to unsplit sidebar');
 menu_check(!isset($sub['tfwc-woocommerce-management']),'No management root in unsplit mode');
 menu_check(in_array('edit.php?post_type=shop_order',child_urls($sub,'woocommerce'),true),'Native parent retained without split');
 menu_check(!in_array('vendor-extra',child_urls($sub,'woocommerce'),true),'Hide works without split');
 menu_check($sub['woocommerce'][0][2]==='wc-status','Reorder works without split');
 $empty_root_menu=$menu;$empty_root_menu[]=['CartFlows','manage_options','cartflows'];$cart=DDW_TWC_Admin_Menu::entry_id('admin.php?page=cartflows');update_option(DDW_TWC_Settings::OPTION,array_replace($old,['split_admin_menu'=>false,'shop_menu_layout'=>[$cart=>['area'=>'hidden','order'=>0]]]));[$top]=DDW_TWC_Admin_Menu::split($empty_root_menu,$submenu);menu_check(!in_array('cartflows',array_column($top,2),true),'Supported extension root without submenu can be hidden');
 $selection=DDW_TWC_Admin_Menu::selected(['tfwc-woocommerce-management'=>[['Orders','edit_shop_orders','edit.php?post_type=shop_order']]],'edit.php?post_type=shop_order');menu_check($selection[0]==='tfwc-woocommerce-management','Moved destination remains selectable');
 $analytics_url='admin.php?page=wc-admin&path=/analytics/overview';
 foreach(['woocommerce','tfwc-woocommerce-management']as$parent){$selected=DDW_TWC_Admin_Menu::selected([$parent=>[['Analytics','manage_woocommerce',$analytics_url]]],'admin.php?page=wc-admin&path=/analytics/products');menu_check($selected===[$parent,$analytics_url],'Grouped report highlights Analytics in '.$parent);}
 $valid=DDW_TWC_Settings::menu_layout(['bad'=>['area'=>'hidden'],str_repeat('a',64)=>['area'=>'execute-code'],str_repeat('b',64)=>['area'=>'shop','order'=>999999]]);menu_check(count($valid)===1&&$valid[str_repeat('b',64)]['order']===10000,'Layout schema strips invalid keys/values and bounds order');
 $safe=DDW_TWC_Settings::menu_layout([str_repeat('c',64)=>['area'=>'shop','label'=>'<b>Eigener Name</b>']]);menu_check($safe[str_repeat('c',64)]['label']==='Eigener Name','Menu labels are sanitized on import');
 $links=DDW_TWC_System_Navigation::links();menu_check(isset($links['system-status'],$links['system-tools'],$links['system-logs']),'Administrator diagnostics include native status tabs');
 foreach($links as$link)menu_check(!str_contains($link[1],'action=')&&!str_contains($link[1],'_wpnonce='),'Navigation never executes native action');
 $user=wp_insert_user(['user_login'=>'menu_manager_'.wp_generate_password(6,false),'user_pass'=>wp_generate_password(),'role'=>'shop_manager']);wp_set_current_user($user);
 menu_check(!DDW_TWC_System_Navigation::allowed()&&!DDW_TWC_System_Navigation::links(),'Shop manager has no new diagnostics entry points');
 echo $count.' shop menu/diagnostics integration checks passed.'."\n";
}finally{wp_set_current_user(1);if($user){require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_user($user);}update_option(DDW_TWC_Settings::OPTION,$old);}
