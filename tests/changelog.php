<?php
/** Regression: mixed categories must render in fixed order without changing release order or escaping. */
define('ABSPATH',__DIR__);
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES);}
require __DIR__.'/../includes/deckerweb-changelog-v1.php';
$text="== Changelog ==\n= 1.1.0 =\n* Behoben: fix\n* Neu: first\n* Sonstiges: misc\n* Verbessert: improvement\n* Neu: second `code`\n* Unknown: <script>alert(1)</script>\n= 1.0.0 =\n* Fixed: old fix\n* New: old new\n";
$html=Deckerweb_Changelog_Renderer_V1::render($text);
$checks=[strpos($html,'first')<strpos($html,'second'),strpos($html,'second')<strpos($html,'improvement'),strpos($html,'improvement')<strpos($html,'>fix<'),strpos($html,'>fix<')<strpos($html,'>misc<'),strpos($html,'1.1.0')<strpos($html,'1.0.0'),strpos($html,'old new')<strpos($html,'old fix'),!str_contains($html,'<script>'),str_contains($html,'&lt;script&gt;'),str_contains($html,'<code>code</code>')];
foreach($checks as$i=>$pass)if(!$pass)throw new RuntimeException('Changelog regression '.($i+1));
echo count($checks)." changelog ordering/escaping checks passed.\n";
