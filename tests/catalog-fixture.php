<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Support/Cli.php';
try{
 if(getenv('NUTRITION_TESTING')!=='1')throw new RuntimeException('Synthetic test only: set NUTRITION_TESTING=1');$o=cliOptions();$config=Nutrition\Support\Database::configuration($o['private']);if(!str_ends_with($config['database']??'','_test'))throw new RuntimeException('Use an empty dedicated *_test MySQL database');
 $db=cliMySql($o,false);Nutrition\Support\Schema::apply($db);if((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()!==0)throw new RuntimeException('Refusing to seed a database with existing accounts');
 foreach([['legacy-fixture','1234'],['other-fixture','test-password-12345']] as $index=>$row)$db->prepare('INSERT INTO users(id,username,password_hash,recovery_hash) VALUES(?,?,?,?)')->execute([$index+1,$row[0],password_hash($row[1],PASSWORD_DEFAULT),'synthetic-unused']);
 $db->prepare("INSERT INTO user_roles(user_id,role,created_at) VALUES(1,'catalog_admin',?)")->execute([gmdate('c')]);(new Nutrition\Modules\Catalog\Repository($db))->import();echo "Synthetic catalog fixture created. Start a local PHP server with this NUTRITION_DATA_DIR.\n";
}catch(Throwable $e){fwrite(STDERR,'Fixture failed: '.$e->getMessage().PHP_EOL);exit(1);}
