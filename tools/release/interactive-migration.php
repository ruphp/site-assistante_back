<?php
// Applies only this additive migration; never runs the global migration queue.
if (PHP_SAPI !== 'cli') exit(1);
$operation = $argv[1] ?? '--check';
if (!in_array($operation, ['--check', '--apply'], true)) throw new RuntimeException('Unknown operation.');
$root = '/var/www/sitewidget';
require $root.'/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->load();
defined('YII_ENV') || define('YII_ENV', 'prod');
defined('YII_DEBUG') || define('YII_DEBUG', false);
require $root.'/vendor/yiisoft/yii2/Yii.php';
Yii::setAlias('@app', $root);
$web = require $root.'/config/web.php';
new yii\console\Application(['id' => $web['id'], 'basePath' => $root, 'runtimePath' => $web['runtimePath'] ?? $root.'/runtime', 'components' => ['db' => $web['components']['db'], 'cache' => $web['components']['cache']]]);
$db = Yii::$app->db;
$db->enableSchemaCache = false;
$version = 'm261206_000001_interactive_onboarding';
$columns = ['sw_onboardings' => ['interaction_mode'], 'sw_onboarding_steps' => ['completion_selector', 'completion_attribute', 'completion_value']];
$present = 0;
foreach ($columns as $table => $names) {
    $schema = $db->getTableSchema($table, true);
    if (!$schema) throw new RuntimeException('Required onboarding table is missing.');
    foreach ($names as $name) if (isset($schema->columns[$name])) $present++;
}
if (!$db->getTableSchema('{{%migration}}', true)) throw new RuntimeException('Migration history is missing.');
$applied = (new yii\db\Query())->from('{{%migration}}')->where(['version' => $version])->exists($db);
if (($present !== 0 && $present !== 4) || $applied !== ($present === 4)) throw new RuntimeException('Unexpected migration/column baseline.');
if ($operation === '--check') {
    echo json_encode(['version' => $version, 'applied' => $applied, 'newColumnsPresent' => $present, 'writes' => false], JSON_THROW_ON_ERROR),PHP_EOL;
    exit;
}
if (!$applied) {
    require dirname(__DIR__, 2).'/migrations/'.$version.'.php';
    $db->transaction(function () use ($db, $version) {
        (new $version())->safeUp();
        $db->createCommand()->insert('{{%migration}}', ['version' => $version, 'apply_time' => time()])->execute();
    });
}
// Match the web cache configuration, invalidating only these two table schemas.
$db->enableSchemaCache = true;
foreach ($columns as $table => $names) {
    $db->schema->refreshTableSchema($table);
    $schema = $db->getTableSchema($table, true);
    foreach ($names as $name) if (!isset($schema->columns[$name])) throw new RuntimeException('Migration verification failed.');
}
echo json_encode(['version' => $version, 'applied' => true, 'schemaCacheRefreshed' => array_keys($columns)], JSON_THROW_ON_ERROR),PHP_EOL;
