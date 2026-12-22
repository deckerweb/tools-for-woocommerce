<?php
/** Native introduction offsets must not overlap inside the independent email frame. */
require getenv('TFWC_TEST_WP_LOAD');$m=new ReflectionMethod(DDW_TWC_Email_Designer::class,'normalize_germanized_intro');$n=0;
$intro='<div class="email-introduction"><p>Hello Sample,</p></div>';
$cases=[
 [$intro.'<div style="margin-top: -32px;"><p>Order received.</p></div>',$intro.'<div style="margin-top:0;"><p>Order received.</p></div>'],
 [$intro.'<div style="color:red;margin-top:-2em!important;padding:4px">Text</div>',$intro.'<div style="color:red;margin-top:0;padding:4px">Text</div>'],
 ['<div style="margin-top:-32px">Unrelated</div>','<div style="margin-top:-32px">Unrelated</div>'],
 [$intro.'<div style="margin-top:12px">Positive</div>',$intro.'<div style="margin-top:12px">Positive</div>'],
 [$intro.'<p>Intervening paragraph</p><div style="margin-top:-32px">Later</div>',$intro.'<p>Intervening paragraph</p><div style="margin-top:-32px">Later</div>'],
 ['<div class="email-introduction"><div style="margin-top:-4px">Nested</div></div><div style="margin-top:-32px">Intro</div>','<div class="email-introduction"><div style="margin-top:-4px">Nested</div></div><div style="margin-top:0">Intro</div>'],
];foreach($cases as[$body,$expected]){if($m->invoke(null,$body)!==$expected)throw new Exception('Introduction offset case '.($n+1));echo 'PASS '.++$n." scoped introduction offset\n";}echo "$n introduction layout checks passed.\n";
