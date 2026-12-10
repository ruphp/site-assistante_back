<?php
// Scoped text-only CAS. Never alters steps, flags, identity or progress.
$root = '/var/www/sitewidget';
require $root . '/vendor/autoload.php'; Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV', 'prod'); define('YII_DEBUG', false);
require $root . '/vendor/yiisoft/yii2/Yii.php'; Yii::setAlias('@app', $root);
$web = require $root . '/config/web.php';
new yii\console\Application(['id' => 'onboarding-copy-cas', 'basePath' => $root, 'components' => ['db' => $web['components']['db']]]);
$db = Yii::$app->db;
$plan = json_decode(base64_decode((string)getenv('COPY_PLAN'), true), true, flags: JSON_THROW_ON_ERROR);
$key = $plan['key'] ?? ''; $pk = $plan['public_key'] ?? 0; $tour = $plan['tour_id'] ?? 0;
if (!is_string($key) || !preg_match('/^[a-z0-9][a-z0-9-]{1,79}$/D', $key) || !is_int($pk) || $pk < 1 || !is_int($tour) || $tour < 1
    || !is_array($plan['changes'] ?? null) || count($plan['changes']) < 1 || count($plan['changes']) > 50) throw new RuntimeException('Invalid scope');
$ids = [];
foreach ($plan['changes'] as $change) {
    if (!is_int($change['step_id']) || $change['step_id'] < 1 || !is_string($change['before']) || !is_string($change['after'])
        || strlen($change['after']) > 10000 || trim($change['after']) === '' || in_array($change['step_id'], $ids, true)) throw new RuntimeException('Invalid text change');
    $ids[] = $change['step_id'];
}
$file = $root . '/runtime/onboarding-step-copy-' . $key . '-before.json';
$snapshot = static function () use ($db, $pk): array {
    $out = [];
    foreach ([
        'tours' => 'SELECT * FROM sw_onboardings WHERE public_key=:pk ORDER BY id',
        'sections' => 'SELECT s.* FROM sw_onboarding_sections s JOIN sw_onboardings t ON t.id=s.onboarding_id WHERE t.public_key=:pk ORDER BY s.id',
        'steps' => 'SELECT p.* FROM sw_onboarding_steps p JOIN sw_onboarding_sections s ON s.id=p.section_id JOIN sw_onboardings t ON t.id=s.onboarding_id WHERE t.public_key=:pk ORDER BY p.id',
    ] as $name => $sql) $out[$name] = $db->createCommand($sql, [':pk' => $pk])->queryAll();
    return $out;
};
$history = static fn(): string => $db->createCommand("SELECT md5(COALESCE(string_agg(row_to_json(p)::text,'' ORDER BY id),'')) FROM sw_onboarding_progress p")->queryScalar();
$planHash = hash('sha256', json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
$mode = getenv('MODE') ?: 'prepare';
$tx = $db->beginTransaction(yii\db\Transaction::REPEATABLE_READ);
try {
    $db->createCommand("SET LOCAL lock_timeout='2s'")->execute();
    $db->createCommand("SET LOCAL statement_timeout='5s'")->execute();
    if ($mode === 'prepare') {
        $db->createCommand('SET TRANSACTION READ ONLY')->execute();
        if (file_exists($file)) throw new RuntimeException('Backup exists; inspect before retry');
        $before = $snapshot();
        $targetSections = array_column(array_filter($before['sections'], static fn($s) => (int)$s['onboarding_id'] === $tour), 'id');
        foreach ($plan['changes'] as $change) {
            $rows = array_values(array_filter($before['steps'], static fn($s) => (int)$s['id'] === $change['step_id'] && in_array($s['section_id'], $targetSections, true)));
            if (count($rows) !== 1 || $rows[0]['text'] !== $change['before']) throw new RuntimeException('Unexpected old step text/ownership');
        }
        $raw = json_encode(['snapshot' => $before, 'planSha256' => $planHash], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($file, $raw, LOCK_EX) !== strlen($raw)) throw new RuntimeException('Backup write failed');
        chmod($file, 0600); $tx->rollBack();
        echo json_encode(['status' => 'PREPARED', 'sha256' => hash('sha256', $raw), 'backup' => base64_encode($raw)]); exit;
    }
    if ($mode !== 'apply') throw new RuntimeException('Only prepare/apply supported');
    $raw = file_get_contents($file);
    if (hash('sha256', $raw) !== getenv('EXPECTED_BACKUP_SHA')) throw new RuntimeException('Backup not verified');
    $backup = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    $db->createCommand('SELECT p.id FROM sw_onboarding_steps p JOIN sw_onboarding_sections s ON s.id=p.section_id JOIN sw_onboardings t ON t.id=s.onboarding_id WHERE t.public_key=:pk ORDER BY p.id FOR UPDATE OF p', [':pk' => $pk])->queryColumn();
    if ($backup['planSha256'] !== $planHash || $backup['snapshot'] !== $snapshot()) throw new RuntimeException('Full-row CAS failed');
    $beforeHistory = $history(); $expected = $backup['snapshot'];
    foreach ($plan['changes'] as $change) {
        if ($db->createCommand()->update('sw_onboarding_steps', ['text' => $change['after']], ['id' => $change['step_id'], 'text' => $change['before']])->execute() !== 1) throw new RuntimeException('Text CAS failed');
        foreach ($expected['steps'] as &$row) if ((int)$row['id'] === $change['step_id']) $row['text'] = $change['after'];
        unset($row);
    }
    if ($snapshot() !== $expected || $history() !== $beforeHistory) throw new RuntimeException('Protected catalog/history changed');
    $tx->commit();
    echo json_encode(['status' => 'LIVE', 'tourId' => $tour, 'stepIds' => $ids, 'onlyTextChanged' => true, 'historyUnchanged' => true, 'otherCatalogUnchanged' => true]);
} catch (Throwable $e) { if ($tx->isActive) $tx->rollBack(); throw $e; }
