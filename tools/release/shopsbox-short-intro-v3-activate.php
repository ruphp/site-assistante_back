<?php
// Activate only the jointly verified draft; preserve the older catalogs and progress.
$root = '/var/www/sitewidget';
require $root . '/vendor/autoload.php'; Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV', 'prod'); define('YII_DEBUG', false);
require $root . '/vendor/yiisoft/yii2/Yii.php'; Yii::setAlias('@app', $root);
$web = require $root . '/config/web.php';
new yii\console\Application(['id' => 'short-intro-cutover', 'basePath' => $root, 'components' => ['db' => $web['components']['db']]]);
$db = Yii::$app->db;
$file = $root . '/runtime/shopsbox-short-intro-v3-cutover-before-20261210.json';
$snapshot = static fn(): array => $db->createCommand('SELECT * FROM sw_onboardings WHERE public_key=14 AND id IN (5,6,25) ORDER BY id')->queryAll();
$steps = static fn(): array => $db->createCommand('SELECT p.* FROM sw_onboarding_steps p JOIN sw_onboarding_sections s ON s.id=p.section_id WHERE s.onboarding_id=25 ORDER BY p.sort_order,p.id')->queryAll();
$history = static fn(): string => $db->createCommand("SELECT md5(COALESCE(string_agg(row_to_json(p)::text,'' ORDER BY id),'')) FROM sw_onboarding_progress p")->queryScalar();
$mode = getenv('MODE') ?: 'prepare';
$tx = $db->beginTransaction(yii\db\Transaction::REPEATABLE_READ);
try {
    $db->createCommand("SET LOCAL lock_timeout='2s'")->execute();
    $db->createCommand("SET LOCAL statement_timeout='5s'")->execute();
    if ($mode === 'prepare') {
        $db->createCommand('SET TRANSACTION READ ONLY')->execute();
        if (file_exists($file)) throw new RuntimeException('Backup exists; inspect before retry');
        $rows = $snapshot(); $targets = $steps();
        if (count($rows) !== 3 || (int)$rows[0]['id'] !== 5 || (int)$rows[1]['id'] !== 6 || (int)$rows[2]['id'] !== 25 || !$rows[1]['is_active'] || $rows[2]['is_active']) throw new RuntimeException('Unexpected activation baseline');
        if ($rows[2]['auto_start'] || !$rows[2]['requires_before_step'] || !$rows[2]['invitation_enabled'] || $rows[2]['interaction_mode'] !== 'informational') throw new RuntimeException('Draft settings changed');
        if (array_column($targets, 'selector') !== ['[data-help="owner.nav.owner_store_appearance"]', '[data-help="owner.nav.owner_products"]', '[data-help="owner.nav.owner_store_settings"]']) throw new RuntimeException('Targets changed');
        $raw = json_encode(['tours' => $rows, 'steps' => $targets], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($file, $raw, LOCK_EX) !== strlen($raw)) throw new RuntimeException('Backup write failed');
        chmod($file, 0600); $tx->rollBack();
        echo json_encode(['status' => 'PREPARED', 'sha256' => hash('sha256', $raw), 'backup' => base64_encode($raw)]); exit;
    }
    if ($mode !== 'apply') throw new RuntimeException('Unknown mode');
    $raw = file_get_contents($file);
    if (hash('sha256', $raw) !== getenv('EXPECTED_BACKUP_SHA')) throw new RuntimeException('Backup SHA not verified');
    $before = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    if (!$db->createCommand('SELECT pg_try_advisory_xact_lock(210121002)')->queryScalar()) throw new RuntimeException('Cutover already running');
    $locked = $db->createCommand('SELECT * FROM sw_onboardings WHERE public_key=14 AND id IN (5,6,25) ORDER BY id FOR UPDATE')->queryAll();
    if ($locked !== $before['tours'] || $steps() !== $before['steps']) throw new RuntimeException('Full-row CAS failed');
    $oldHistory = $history();
    if ($db->createCommand()->update('sw_onboardings', ['is_active' => true], ['id' => 25, 'public_key' => 14, 'is_active' => false])->execute() !== 1) throw new RuntimeException('Draft activation failed');
    if ($db->createCommand()->update('sw_onboardings', ['is_active' => false], ['id' => 6, 'public_key' => 14, 'is_active' => true])->execute() !== 1) throw new RuntimeException('Old tour deactivation failed');
    $expected = $before['tours']; $expected[1]['is_active'] = false; $expected[2]['is_active'] = true;
    if ($snapshot() !== $expected || $steps() !== $before['steps'] || $history() !== $oldHistory) throw new RuntimeException('Cutover invariants failed');
    $tx->commit();
    echo json_encode(['status' => 'LIVE', 'tour25Active' => true, 'tour6Active' => false, 'tour5Unchanged' => true, 'historyUnchanged' => true, 'onlyTwoFlagsChanged' => true]);
} catch (Throwable $e) { if ($tx->isActive) $tx->rollBack(); throw $e; }
