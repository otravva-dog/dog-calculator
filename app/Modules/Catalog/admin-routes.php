<?php
declare(strict_types=1);
use Nutrition\Modules\Catalog\Access;
use Nutrition\Modules\Catalog\ProductInput;
use Nutrition\Modules\Catalog\Editor;
if(!isset($db,$route,$method))exit;
if(str_starts_with($route,'admin/catalog')){
 if(!$user)fail('Войдите в аккаунт.',401);if(!Access::enabled($db))fail('Для каталога нужны MySQL и обновление схемы до версии 2.',503);if(!Access::allowed($db,$user))fail('Нет прав редактора каталога.',403);
 if($route==='admin/catalog'&&$method==='GET')respond(['items'=>(new Nutrition\Modules\Catalog\Repository($db))->all('raw_food'),'fields'=>ProductInput::fields(),'nutrients'=>ProductInput::nutrients(),'maxBytes'=>ProductInput::MAX_BYTES,'maxRows'=>ProductInput::MAX_ROWS]);
 if($route==='admin/catalog/template'&&$method==='GET'){header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="products-template.csv"');echo ProductInput::template();exit;}
 if($route==='admin/catalog/preview'&&$method==='POST'){
  rate($db,'catalog-preview',(string)$user['id'],60,3600);$input=body(600000);$kind=$input['kind']??'csv';
  try{if($kind==='csv'){$csv=$input['csv']??null;if(!is_string($csv))throw new InvalidArgumentException('Нужен CSV-файл.');$records=ProductInput::csv($csv);$digest=hash('sha256',$csv);}
   elseif($kind==='product'){$product=$input['product']??null;if(!is_array($product))throw new InvalidArgumentException('Нужна карточка продукта.');$records=[['row'=>1,'item'=>ProductInput::normalize($product)]];$digest=hash('sha256',json_encode($product,JSON_THROW_ON_ERROR));}
   else throw new InvalidArgumentException('Неизвестный способ добавления.');
  }catch(InvalidArgumentException $e){fail($e->getMessage());}
  $preview=(new Editor($db,(int)$user['id']))->preview($records);$token=bin2hex(random_bytes(24));
  $_SESSION['catalog_preview']=['token'=>$token,'kind'=>$kind,'digest'=>$digest,'version'=>$preview['version'],'expires'=>time()+900,'owner'=>(int)$user['id']];
  respond($preview+['token'=>$token,'expiresIn'=>900]);
 }
 if($route==='admin/catalog/publish'&&$method==='POST'){
  rate($db,'catalog-publish',(string)$user['id'],30,3600);$input=body(600000);$preview=$_SESSION['catalog_preview']??null;
  if(!$preview||$preview['owner']!==(int)$user['id']||$preview['expires']<time()||!is_string($input['token']??null)||!hash_equals($preview['token'],$input['token']))fail('Предпросмотр устарел. Проверьте данные ещё раз.',409);
  try{if($preview['kind']==='csv'){$csv=$input['csv']??null;if(!is_string($csv)||!hash_equals($preview['digest'],hash('sha256',$csv)))fail('Файл изменился. Выполните проверку повторно.',409);$records=ProductInput::csv($csv);}
   else{$product=$input['product']??null;if(!is_array($product)||!hash_equals($preview['digest'],hash('sha256',json_encode($product,JSON_THROW_ON_ERROR))))fail('Карточка изменилась. Выполните проверку повторно.',409);$records=[['row'=>1,'item'=>ProductInput::normalize($product)]];}
   $result=(new Editor($db,(int)$user['id']))->publish($records,$preview['version']);unset($_SESSION['catalog_preview']);respond($result,201);
  }catch(InvalidArgumentException $e){fail($e->getMessage());}catch(RuntimeException $e){if($e->getMessage()==='catalog_conflict')fail('Каталог изменился после проверки. Проверьте импорт ещё раз.',409);if($e->getMessage()==='invalid_preview')fail('Исправьте ошибки перед публикацией.',400);throw $e;}
 }
 fail('Not found',404);
}
