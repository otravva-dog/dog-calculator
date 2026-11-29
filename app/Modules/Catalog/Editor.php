<?php
declare(strict_types=1);
namespace Nutrition\Modules\Catalog;
use PDO;
use RuntimeException;
use Nutrition\Modules\Audit\Log;
final class Editor {
 public function __construct(private PDO $db,private int $owner){}
 public function preview(array $records): array {
  $repo=new Repository($this->db);$keys=[];$names=[];
  foreach([...array_filter(Repository::source(),static fn($i)=>$i['kind']==='raw_food'),...$repo->all('raw_food')] as $item){$keys[$item['key']]=true;$names[ProductInput::slug($item['name'])]=true;}
  $rows=[];$errors=0;$warnings=0;
  foreach($records as $record){$row=['row'=>$record['row'],'status'=>'new'];if(isset($record['error'])){$row['error']=$record['error'];}else{
    $item=$record['item'];$row['key']=$item['key'];$row['name']=$item['name'];$row['data']=$item['data'];$row['ui']=$item['ui'];
    $nameKey=ProductInput::slug($item['name']);if(isset($keys[$item['key']]))$row['error']='Код уже существует или повторяется в файле.';
    elseif(isset($names[$nameKey]))$row['error']='Такое название уже существует или повторяется в файле.';
    else{$keys[$item['key']]=true;$names[$nameKey]=true;}
    if(($item['source']['title']??'')===''){$row['warning']='Не указан источник КБЖУ.';$warnings++;}
   }
   if(isset($row['error'])){$row['status']='error';$errors++;}$rows[]=$row;
  }
  return ['version'=>$repo->version(),'rows'=>$rows,'total'=>count($rows),'errors'=>$errors,'warnings'=>$warnings,'canPublish'=>count($rows)>0&&$errors===0];
 }
 public function publish(array $records,string $expected): array {
  $this->db->beginTransaction();try{
   $this->db->query('SELECT version FROM schema_migrations WHERE version=1 FOR UPDATE')->fetch();$preview=$this->preview($records);
   if(!hash_equals($expected,$preview['version']))throw new RuntimeException('catalog_conflict');if(!$preview['canPublish'])throw new RuntimeException('invalid_preview');
   $repo=new Repository($this->db);foreach($records as $record){$repo->append($record['item']);Log::record($this->db,$this->owner,'catalog.product_created','raw_food:'.$record['item']['key']);}
   $this->db->commit();return ['created'=>count($records),'version'=>$repo->version()];
  }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
}
