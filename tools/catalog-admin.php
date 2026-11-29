<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Support/Cli.php';
try{
 $o=getopt('',['private:','username:','revoke']);if(!isset($o['private'],$o['username'])||!is_dir($o['private']))throw new RuntimeException('Use --private=/PRIVATE --username=EXISTING_LOGIN_OR_EMAIL [--revoke]');
 $db=cliMySql($o);if(!Nutrition\Modules\Catalog\Access::enabled($db))throw new RuntimeException('Run check-storage.php --init before appointing an editor');
 $q=$db->prepare('SELECT id FROM users WHERE username=? OR email=?');$q->execute([$o['username'],$o['username']]);$ids=$q->fetchAll(PDO::FETCH_COLUMN);if(count($ids)!==1)throw new RuntimeException('Expected exactly one existing account');$id=(int)$ids[0];
 if(isset($o['revoke']))$db->prepare("DELETE FROM user_roles WHERE user_id=? AND role='catalog_admin'")->execute([$id]);
 else $db->prepare("INSERT IGNORE INTO user_roles(user_id,role,created_at) VALUES(?,'catalog_admin',?)")->execute([$id,gmdate('c')]);
 Nutrition\Modules\Audit\Log::record($db,$id,isset($o['revoke'])?'catalog.access_revoked':'catalog.access_granted');echo json_encode(['userId'=>$id,'catalogAdmin'=>!isset($o['revoke'])],JSON_PRETTY_PRINT).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Catalog access failed: '.$e->getMessage().PHP_EOL);exit(1);}
