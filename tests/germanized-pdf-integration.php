<?php
/** Native fixture tests: requires the existing isolated database with Germanized Pro. */
if ( 'cli' !== PHP_SAPI || '1' !== getenv( 'TFWC_ALLOW_DOCUMENT_FIXTURES' ) ) { exit(1); }
define('WP_ADMIN',true);define('WP_DISABLE_FATAL_ERROR_HANDLER',true);
require getenv('TFWC_TEST_WP_LOAD');
wp_set_current_user(1);
( static function():void {
    $before_settings=get_option(DDW_TWC_Settings::OPTION);
    $before_mail=get_option(DDW_TWC_Email_Designer::OPTION);
    $n=0;$check=static function($pass,$label)use(&$n){if(!$pass)throw new RuntimeException($label);++$n;};
    try {
        $check(DDW_TWC_Germanized_PDF::available(),'Dependencies ready');
        $check(false===DDW_TWC_Germanized_PDF::defaults()['pdf_enabled'],'Off by default');
        foreach(['pdf_accent','pdf_ink']as$key){$check('#33412a'===DDW_TWC_Germanized_PDF::sanitize('pdf_accent','url(https://example.invalid/a)'),'CSS input constrained');}
        $check(10===DDW_TWC_Germanized_PDF::sanitize('pdf_margin',-5),'Margin lower bound');
        $check(30===DDW_TWC_Germanized_PDF::sanitize('pdf_margin',90),'Margin upper bound');
        $check('sans'===DDW_TWC_Germanized_PDF::sanitize('pdf_font','evil'),'Font allowlist');
        update_option(DDW_TWC_Settings::OPTION,array_replace(DDW_TWC_Settings::options(),['pdf_enabled'=>true,'pdf_logo'=>0,'pdf_font'=>'sans','pdf_layout'=>'ruled','pdf_density'=>'compact']));
        $old = DDW_TWC_Settings::options();
        update_option(DDW_TWC_Settings::OPTION,array_replace($old,['pdf_logo'=>999999999]));
        $source = sab_get_document_templates(['invoice'],false)[0];
        $copy = DDW_TWC_Germanized_PDF::change('copy',$source->get_id(),DDW_TWC_Germanized_PDF::revision($source->get_id()));
        $check(is_int($copy),'Copy does not require a design logo');
        $check(is_wp_error(DDW_TWC_Germanized_PDF::change('apply',$copy,DDW_TWC_Germanized_PDF::revision($copy))),'Missing media rejected before apply');
        update_option(DDW_TWC_Settings::OPTION,$old);
        foreach(['invoice','invoice_cancellation','packing_slip']as$type){
            $source=sab_get_document_templates([$type],false)[0];$id=$source->get_id();$before=DDW_TWC_Germanized_PDF::revision($id);
            $default=sab_get_default_document_template($type)->get_id();
            $stale=DDW_TWC_Germanized_PDF::change('copy',$id,str_repeat('0',64));$check(is_wp_error($stale),'Stale revision rejected');
            $copy=DDW_TWC_Germanized_PDF::change('copy',$id,DDW_TWC_Germanized_PDF::revision($id));$check(is_int($copy)&&$copy!==$id,'Native draft copy');
            $native=sab_get_document_template($copy);$check('draft'===$native->get_status(),'Copy unpublished');
            $check($source->get_content('edit')===$native->get_content('edit'),'All native blocks copied');
            $check($before===DDW_TWC_Germanized_PDF::revision($id),'Original template unchanged');
            $check($default===sab_get_default_document_template($type)->get_id(),'Default unchanged');
            $protected=DDW_TWC_Germanized_PDF::change('apply',$id,DDW_TWC_Germanized_PDF::revision($id));$check(is_wp_error($protected),'Original protected');
            $hash=DDW_TWC_Germanized_PDF::revision($copy);update_post_meta($copy,'_fixture_concurrent','new');
            $check(is_wp_error(DDW_TWC_Germanized_PDF::change('apply',$copy,$hash)),'Concurrent metadata edit rejected');
            $applied=DDW_TWC_Germanized_PDF::change('apply',$copy,DDW_TWC_Germanized_PDF::revision($copy));$check($copy===$applied,'Apply to owned draft');
            $new=sab_get_document_template($copy);$check('draft'===$new->get_status(),'Apply did not publish');
            $check($source->get_content('edit')===$new->get_content('edit'),'Dynamic fields unchanged without logo');
            $check(is_array(get_post_meta($copy,'_ddw_twc_pdf_design',true)),'Frozen design snapshot');
            $check($default===sab_get_default_document_template($type)->get_id(),'Apply did not activate');
            wp_update_post(['ID'=>$copy,'post_status'=>'publish']);
            $check(is_wp_error(DDW_TWC_Germanized_PDF::change('apply',$copy,DDW_TWC_Germanized_PDF::revision($copy))),'Published copy protected');
            wp_update_post(['ID'=>$copy,'post_status'=>'draft']);
            wp_set_current_user(0);$check(is_wp_error(DDW_TWC_Germanized_PDF::template($copy)),'Anonymous object access denied');wp_set_current_user(1);
        }
        $source=sab_get_document_templates(['invoice'],false)[0];
        $hash=DDW_TWC_Germanized_PDF::revision($source->get_id());
        $view=(new ReflectionMethod(DDW_TWC_Germanized_PDF::class,'readonly_template'))->invoke(null,$source);
        $view->set_content('Preview only');
        $check(false===$view->save(),'Renderer fallback cannot save original');
        $check(false===$view->delete(true),'Renderer fallback cannot delete original');
        $check($hash===DDW_TWC_Germanized_PDF::revision($source->get_id()),'Original unchanged after attempted preview writes');
        $copy=DDW_TWC_Germanized_PDF::change('copy',$source->get_id(),DDW_TWC_Germanized_PDF::revision($source->get_id()));
        $first=new Vendidero\StoreaBill\Document\FirstPageTemplate();$first->set_parent_id($copy);$first->set_status('draft');$first->set_content($source->get_content('edit'));$first->save();
        $template=sab_get_document_template($copy);$hash=DDW_TWC_Germanized_PDF::revision($copy);
        $view=(new ReflectionMethod(DDW_TWC_Germanized_PDF::class,'readonly_template'))->invoke(null,$template);
        $check($view->has_custom_first_page(),'Preview retains custom first page');
        $view->get_first_page()->set_content('Preview first page only');
        $check(false===$view->get_first_page()->save(),'Renderer fallback cannot save first page');
        $check(false===$view->get_first_page()->delete(true),'Renderer fallback cannot delete first page');
        $check($hash===DDW_TWC_Germanized_PDF::revision($copy),'First page unchanged after attempted preview writes');
        $mail_key='WC_Email_TfWC_GZD_'.substr(hash('sha256','Vendidero\\Germanized\\Pro\\StoreaBill\\PackingSlip\\Email:sab_packing_slip'),0,24);
        $emails=(new ReflectionMethod(DDW_TWC_Email_Designer::class,'emails'))->invoke(null);
        $check(isset($emails[$mail_key])&&$emails[$mail_key]->id==='sab_packing_slip','Stable 4.x/5.x packing mail design ID');
        $new_key='WC_Email_TfWC_GZD_'.substr(hash('sha256','Vendidero\\StoreaBill\\Emails\\ShipmentDocumentAdmin:sab_packing_slip'),0,24);
        $design=(new ReflectionMethod(DDW_TWC_Email_Designer::class,'clean'))->invoke(null,['templates'=>[$new_key=>['enabled'=>true,'subject'=>'Preserved']]]);
        $check($design['templates'][$mail_key]['subject']==='Preserved','Retain intermediate 5.x mail key on both branches');
        if(version_compare(WC_GERMANIZED_PRO_VERSION,'5.0.0','>=')){
            $invoice=sab_get_document_templates(['invoice'],false)[0];$cancel=sab_get_document_templates(['invoice_cancellation'],false)[0];
            $copy=DDW_TWC_Germanized_PDF::change('copy',$cancel->get_id(),DDW_TWC_Germanized_PDF::revision($cancel->get_id()));
            $native=sab_get_document_template($copy);$native->set_linked_template_id($invoice->get_id());$native->save();
            $check($copy===DDW_TWC_Germanized_PDF::change('apply',$copy,DDW_TWC_Germanized_PDF::revision($copy)),'Apply linked cancellation copy');
            $check($invoice->get_id()===sab_get_document_template($copy)->get_linked_template_id(),'Preserve native invoice/cancellation template association');
        }
        $state=DDW_TWC_Email_Designer::export_state();$fingerprint=hash('sha256',serialize([$state,DDW_TWC_Germanized_PDF::profile()]));
        $check(true===DDW_TWC_Germanized_PDF::mail_draft($fingerprint),'Branding into draft');
        $after=DDW_TWC_Email_Designer::export_state();$check(($state['live']??null)===($after['live']??null),'Published mail unchanged');
        $check($after['draft']['typeface']==='sans','Shared typography retained');
        $check(is_wp_error(DDW_TWC_Germanized_PDF::mail_draft($fingerprint)),'Stale email import rejected');
        $fingerprint=hash('sha256',serialize([$after,DDW_TWC_Germanized_PDF::profile()]));$check(true===DDW_TWC_Germanized_PDF::from_mail($fingerprint),'Import effective email branding');
        $source=sab_get_document_templates(['invoice'],false)[0];
        update_option(DDW_TWC_Settings::OPTION,array_replace(DDW_TWC_Settings::options(),['pdf_enabled'=>false]));
        $check(is_wp_error(DDW_TWC_Germanized_PDF::change('copy',$source->get_id(),DDW_TWC_Germanized_PDF::revision($source->get_id()))),'Disabled module blocks writes');
        echo "$n Germanized PDF integration checks passed.\n";
    } finally {
        update_option(DDW_TWC_Settings::OPTION,$before_settings);
        if(false===$before_mail)delete_option(DDW_TWC_Email_Designer::OPTION);else update_option(DDW_TWC_Email_Designer::OPTION,$before_mail);
    }
} )();
