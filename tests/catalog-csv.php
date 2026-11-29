<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use Nutrition\Modules\Catalog\ProductInput;
function check(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
function fails(callable $callback,string $message): void {try{$callback();}catch(InvalidArgumentException $e){return;}throw new RuntimeException($message);}
$base=['name'=>'Тестовая индейка','group'=>'protein','category'=>'Индейка','kcal'=>'123,5','protein'=>'20,2','fat'=>'4,3','carbs'=>'0','processing'=>'heat','temperature'=>'73','minutesMin'=>'60','icon'=>'turkey_thigh','micro_ca'=>'0,012'];
$item=ProductInput::normalize($base);check($item['data']['kcal']===123.5&&$item['data']['p']===20.2,'Decimal comma failed');check($item['key']==='testovaya_indeika','Stable Cyrillic code failed');check($item['nutrients']['ca']===.012&&$item['nutrients']['i']===null,'Unknown became zero');check($item['ui']['cooking']['max']===60.0,'Time fallback failed');
foreach([['protein'=>''],['fat'=>'-1'],['carbs'=>'NaN'],['temperature'=>'49'],['minutesMax'=>'50'],['key'=>'../../unsafe'],['icon'=>'unknown_icon'],['group'=>'wrong'],['url'=>'javascript:alert(1)'],['protein'=>'90','fat'=>'20']] as $change)fails(fn()=>ProductInput::normalize(array_merge($base,$change)),'Invalid product accepted: '.json_encode($change));
$serve=ProductInput::normalize(array_merge($base,['processing'=>'serve','temperature'=>'','minutesMin'=>'']));check($serve['ui']['cooking']['temperature']===null,'Serving without heat failed');
foreach([';',','] as $delimiter){$f=fopen('php://temp','r+');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,array_map(fn($key)=>ProductInput::fields()[$key],array_keys($base)),$delimiter,'"','',"\r\n");fputcsv($f,array_values($base),$delimiter,'"','',"\r\n");rewind($f);$rows=ProductInput::csv(stream_get_contents($f));fclose($f);check(count($rows)===1&&!isset($rows[0]['error'])&&$rows[0]['item']['data']['kcal']===123.5,'CSV delimiter/BOM/quotes failed');}
fails(fn()=>ProductInput::csv("name;unknown\nx;y"),'Unknown header accepted');fails(fn()=>ProductInput::csv("name;name\nx;y"),'Duplicate header accepted');fails(fn()=>ProductInput::csv("\xff\xfe\x00"),'Non-UTF8 accepted');fails(fn()=>ProductInput::csv(str_repeat('a',90001)),'Oversized CSV accepted');fails(fn()=>ProductInput::csv(ProductInput::template()),'Empty template treated as data');
fails(fn()=>ProductInput::csv("name;group;category;kcal;protein;fat;carbs;processing\n\"Unclosed;x;y;1;1;1;1;heat"),'Unclosed quote accepted');
check(count(ProductInput::csv("name;group;category;kcal;protein;fat;carbs;processing\n".str_repeat("X;protein;P;1;1;0;0;serve\n",500)))===500,'500 rows rejected');
fails(fn()=>ProductInput::csv("name;group;category;kcal;protein;fat;carbs;processing\n".str_repeat("X;protein;P;1;1;0;0;serve\n",501)),'501 rows accepted');
check(ProductInput::normalize(array_merge($base,['group'=>'plants','category'=>'ягоды']))['ui']['fruit'],'Lowercase fruit category failed');
echo "PASS CSV: Russian headers, BOM, comma/semicolon, decimal comma, mandatory fields, units, unknowns, identifiers, ranges and file limits.\n";
