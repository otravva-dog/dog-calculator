<?php
// ШАБЛОН. Настоящие доступы не сохраняйте в этом файле в GitHub.
// 1. Скопируйте файл в отдельную закрытую папку nutrition-migration,
//    вне каталога сайта, и переименуйте копию в database-config.php.
// 2. Откройте копию в редакторе файлового менеджера хостинга.
//    Замените заглушки справа от => данными НОВОЙ базы MySQL.
//    Имя базы и пользователя берутся полностью, включая префикс хостинга.
// 3. Сохраните как UTF-8 без BOM. Подробности: docs/MYSQL-REG-RU.md, пункт 4.
// В рабочую закрытую папку копируйте только ПОСЛЕ переноса и сверки.
return [
 'driver'=>'mysql',
 'host'=>'localhost',
 'port'=>3306,
 'database'=>'YOUR_DEDICATED_DATABASE',
 'username'=>'YOUR_APPLICATION_USER',
 'password'=>'YOUR_PASSWORD',
 // 'ssl_ca'=>'/absolute/path/to/provider-ca.pem', // If required by your MySQL host.
];
