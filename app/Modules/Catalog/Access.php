<?php
declare(strict_types=1);
namespace Nutrition\Modules\Catalog;
use PDO;
use Nutrition\Support\Database;
final class Access {
 public static function enabled(PDO $db): bool {return Database::mysql($db)&&(bool)$db->query('SELECT 1 FROM schema_migrations WHERE version=2')->fetchColumn();}
 public static function allowed(PDO $db,?array $user): bool {
  if(!$user||!self::enabled($db))return false;$q=$db->prepare("SELECT 1 FROM user_roles WHERE user_id=? AND role='catalog_admin'");$q->execute([$user['id']]);return (bool)$q->fetchColumn();
 }
}
