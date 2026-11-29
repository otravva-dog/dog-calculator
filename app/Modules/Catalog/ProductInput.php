<?php
declare(strict_types=1);
namespace Nutrition\Modules\Catalog;
use InvalidArgumentException;
final class ProductInput {
 public const MAX_ROWS=500;
 public const MAX_BYTES=90000;
 public static function fields(): array {
  $fields=['key'=>'Код','name'=>'Название','shortName'=>'Короткое название','group'=>'Раздел','category'=>'Группа','kcal'=>'Ккал','protein'=>'Белки','fat'=>'Жиры','carbs'=>'Углеводы','icon'=>'Иконка','processing'=>'Обработка','temperature'=>'Температура','minutesMin'=>'Время от','minutesMax'=>'Время до','note'=>'Приготовление','source'=>'Источник','url'=>'Ссылка'];
  foreach(self::nutrients() as $d)$fields['micro_'.$d[0]]=$d[1].', '.$d[2];return $fields;
 }
 public static function nutrients(): array {return json_decode(file_get_contents(dirname(__DIR__,3).'/data/nutrients.json'),true,64,JSON_THROW_ON_ERROR)['definitions'];}
 private static function text(mixed $value,string $label,int $max=400): string {
  if(!is_string($value)&&!is_int($value)&&!is_float($value))throw new InvalidArgumentException($label.': нужно текстовое значение.');
  $value=trim((string)$value);if(!preg_match('//u',$value)||strlen($value)>$max||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$value))throw new InvalidArgumentException($label.': некорректный текст.');return $value;
 }
 private static function number(mixed $value,string $label,float $max,bool $optional=false): ?float {
  $text=self::text($value??'',$label,40);if($text===''&&$optional)return null;
  if(!preg_match('/^(?:\d+(?:[.,]\d+)?|[.,]\d+)$/D',$text))throw new InvalidArgumentException($label.': укажите неотрицательное число.');
  $number=(float)str_replace(',','.',$text);if(!is_finite($number)||$number>$max)throw new InvalidArgumentException($label.': значение больше '.$max.'.');return $number;
 }
 public static function slug(string $name): string {
  $from=preg_split('//u','АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯабвгдеёжзийклмнопрстуфхцчшщъыьэюя',-1,PREG_SPLIT_NO_EMPTY);
  $to=['a','b','v','g','d','e','e','zh','z','i','i','k','l','m','n','o','p','r','s','t','u','f','h','ts','ch','sh','sch','','y','','e','yu','ya'];
  $map=array_combine($from,[...$to,...$to]);$key=trim(preg_replace('/[^a-z0-9]+/','_',strtolower(strtr($name,$map))),'_');
  return substr($key?:'product',0,65);
 }
 public static function normalize(array $input): array {
  $allowed=self::fields();foreach($input as $key=>$v)if(!isset($allowed[$key]))throw new InvalidArgumentException('Неизвестное поле: '.$key);
  $name=self::text($input['name']??'','Название');if($name===''||preg_match('/^[=+@]/u',$name))throw new InvalidArgumentException('Укажите название продукта.');
  $key=self::text($input['key']??'','Код',80);if($key==='')$key=self::slug($name);if(!preg_match('/^[a-z][a-z0-9_]{0,79}$/D',$key))throw new InvalidArgumentException('Код: латинские буквы, цифры и _.');
  $group=self::text($input['group']??'','Раздел');$group=['Белок'=>'protein','Овощи и фрукты'=>'plants'][$group]??$group;if(!in_array($group,['protein','plants'],true))throw new InvalidArgumentException('Раздел: Белок или Овощи и фрукты.');
  $category=self::text($input['category']??'','Группа',140);if($category==='')throw new InvalidArgumentException('Укажите группу, например Говядина или Индейка.');
  $values=[];foreach(['kcal'=>1000,'protein'=>100,'fat'=>100,'carbs'=>100] as $code=>$max)$values[$code]=self::number($input[$code]??'',$allowed[$code],$max);
  if($values['protein']+$values['fat']+$values['carbs']>100.5)throw new InvalidArgumentException('Сумма БЖУ превышает 100 г на 100 г продукта.');
  $icon=self::text($input['icon']??'','Иконка',80);if($icon==='')$icon=$group==='protein'?'beef_tenderloin':'pumpkin';
  $raw=json_decode(file_get_contents(dirname(__DIR__,3).'/data/raw-foods.json'),true,64,JSON_THROW_ON_ERROR);if(!isset($raw['items'][$icon]))throw new InvalidArgumentException('Выберите иконку из имеющихся продуктов.');
  $processing=self::text($input['processing']??'','Обработка');$processing=['Нагрев'=>'heat','Без нагрева'=>'serve'][$processing]??$processing;
  if(!in_array($processing,['heat','serve'],true))throw new InvalidArgumentException('Обработка: Нагрев или Без нагрева.');
  $temperature=self::number($input['temperature']??'','Температура',100,true);$min=self::number($input['minutesMin']??'','Время от',2880,true);$max=self::number($input['minutesMax']??'','Время до',2880,true);
  if($processing==='heat'&&($temperature===null||$temperature<50||$min===null||$min<1))throw new InvalidArgumentException('Для нагрева нужны температура 50–100 °C и время от 1 минуты.');
  if($processing==='serve'&&($temperature!==null||$min!==null||$max!==null))throw new InvalidArgumentException('Для обработки без нагрева оставьте температуру и время пустыми.');
  $max??=$min;if($min!==null&&$max<$min)throw new InvalidArgumentException('Время до не должно быть меньше времени от.');
  $source=self::text($input['source']??'','Источник',1000);$url=self::text($input['url']??'','Ссылка',1500);if($url!==''&&(!filter_var($url,FILTER_VALIDATE_URL)||!in_array(parse_url($url,PHP_URL_SCHEME),['https','http'],true)))throw new InvalidArgumentException('Ссылка должна начинаться с https:// или http://.');
  $nutrients=[];foreach(self::nutrients() as $definition)$nutrients[$definition[0]]=self::number($input['micro_'.$definition[0]]??'',$definition[1],1e8,true);
  $data=['name'=>$name,'kcal'=>$values['kcal'],'p'=>$values['protein'],'f'=>$values['fat'],'c'=>$values['carbs'],'sourceNote'=>$source];
  $ui=['shortName'=>self::text($input['shortName']??'','Короткое название')?:$name,'group'=>$group,'category'=>$category,'icon'=>$icon,'fruit'=>in_array(self::slug($category),['frukty','yagody'],true),'cooking'=>['processing'=>$processing,'temperature'=>$temperature,'min'=>$min,'max'=>$max,'note'=>self::text($input['note']??'','Приготовление',2000)]];
  return ['kind'=>'raw_food','key'=>$key,'name'=>$name,'data'=>$data,'nutrients'=>$nutrients,'ui'=>$ui,'source'=>['title'=>$source,'url'=>$url?:null,'checked'=>gmdate('Y-m-d')]];
 }
 public static function csv(string $text): array {
  if(strlen($text)>self::MAX_BYTES)throw new InvalidArgumentException('CSV должен быть не больше 90 КБ.');
  $text=preg_replace('/^\xEF\xBB\xBF/','',$text);if(!preg_match('//u',$text)||str_contains($text,"\0"))throw new InvalidArgumentException('Сохраните файл в формате CSV UTF-8.');
  $fields=self::fields();$aliases=array_flip($fields);foreach($fields as $key=>$label)$aliases[$key]=$key;
  $first=strtok($text,"\r\n");if($first===false)throw new InvalidArgumentException('CSV пуст.');$delimiter=';';$best=-1;foreach([';',','] as $candidate){$cells=str_getcsv($first,$candidate,'"','');$score=count(array_filter($cells,static fn($v)=>isset($aliases[trim($v)])));if($score>$best){$best=$score;$delimiter=$candidate;}}
  self::validateQuotes($text,$delimiter);
  $stream=fopen('php://temp','r+');fwrite($stream,$text);rewind($stream);$header=fgetcsv($stream,0,$delimiter,'"','');$columns=[];$seen=[];foreach($header as $cell){$cell=trim($cell);if(!isset($aliases[$cell]))throw new InvalidArgumentException('Неизвестный столбец: '.($cell?:'(пустой)'));$key=$aliases[$cell];if(isset($seen[$key]))throw new InvalidArgumentException('Повторяется столбец: '.$cell);$seen[$key]=true;$columns[]=$key;}
  foreach(['name','group','category','kcal','protein','fat','carbs','processing'] as $key)if(!isset($seen[$key]))throw new InvalidArgumentException('Нет обязательного столбца: '.$fields[$key]);
  $out=[];$line=1;$offset=ftell($stream);while(($cells=fgetcsv($stream,0,$delimiter,'"',''))!==false){$rowLine=$line+1;$end=ftell($stream);$line+=max(1,substr_count(substr($text,$offset,$end-$offset),"\n"));$offset=$end;if(count($cells)===1&&trim((string)$cells[0])==='')continue;if(count($out)>=self::MAX_ROWS)throw new InvalidArgumentException('Не больше 500 продуктов за один импорт.');if(count($cells)!==count($columns)){$out[]=['row'=>$rowLine,'error'=>'Число ячеек не совпадает с заголовками.'];continue;}try{$item=self::normalize(array_combine($columns,$cells));$out[]=['row'=>$rowLine,'item'=>$item];}catch(InvalidArgumentException $e){$out[]=['row'=>$rowLine,'error'=>$e->getMessage()];}}
  fclose($stream);if(!$out)throw new InvalidArgumentException('В CSV нет продуктов.');return $out;
 }
 public static function template(): string {
  $fields=array_filter(self::fields(),static fn($key)=>!str_starts_with($key,'micro_')||in_array($key,['micro_ca','micro_p'],true),ARRAY_FILTER_USE_KEY);$stream=fopen('php://temp','r+');fwrite($stream,"\xEF\xBB\xBF");fputcsv($stream,array_values($fields),';','"','',"\r\n");rewind($stream);return stream_get_contents($stream);
 }
 private static function validateQuotes(string $text,string $delimiter): void {
  $state='start';$line=1;$length=strlen($text);
  for($i=0;$i<$length;$i++){$c=$text[$i];if($c==="\n")$line++;
   if($state==='quoted'){if($c==='"'){if($i+1<$length&&$text[$i+1]==='"')$i++;else $state='after';}continue;}
   if($c===$delimiter||$c==="\r"||$c==="\n"){$state='start';continue;}
   if($state==='start'&&$c==='"'){$state='quoted';continue;}
   if($c==='"'||$state==='after'&&!in_array($c,[' ',"\t"],true))throw new InvalidArgumentException('Некорректные кавычки CSV, строка '.$line.'.');
   if($state!=='after')$state='unquoted';
  }
  if($state==='quoted')throw new InvalidArgumentException('В CSV не закрыта кавычка.');
 }
}
