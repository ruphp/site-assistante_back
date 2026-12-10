<?php
// A single-flag visibility change. Does not reset or migrate progress.
$root = '/var/www/sitewidget';
require $root . '/vendor/autoload.php'; Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV', 'prod'); define('YII_DEBUG', false);
require $root . '/vendor/yiisoft/yii2/Yii.php'; Yii::setAlias('@app', $root);
$web = require $root . '/config/web.php';
new yii\console\Application(['id' => 'activate-tour-draft', 'basePath' => $root, 'components' => ['db' => $web['components']['db']]]);
$db = Yii::$app->db;
$plan = json_decode(base64_decode((string)getenv('DRAFT_PLAN'), true), true, flags: JSON_THROW_ON_ERROR);
$id = filter_var(getenv('TOUR_ID'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pk = $plan['public_key'] ?? 0; $key = $plan['draft_key'] ?? '';
if (!$id || !is_int($pk) || $pk < 1 || !is_string($key) || !preg_match('/^[a-z0-9][a-z0-9-]{1,79}$/D', $key)) throw new RuntimeException('Invalid activation scope');
$desiredRaw = getenv('DESIRED_ACTIVE');
if (!in_array($desiredRaw, [false, '0', '1'], true)) throw new RuntimeException('Invalid desired visibility');
$desired = $desiredRaw !== '0';
$file = $root . '/runtime/onboarding-activation-' . $key . ($desired ? '' : '-disable') . '-before.json';
$snapshot = static function (bool $lock = false) use ($db, $pk, $id): array {
    return [
        'tours' => $db->createCommand('SELECT * FROM sw_onboardings WHERE public_key=:pk ORDER BY id' . ($lock ? ' FOR UPDATE' : ''), [':pk' => $pk])->queryAll(),
        'sections' => $db->createCommand('SELECT * FROM sw_onboarding_sections WHERE onboarding_id=:id ORDER BY sort_order,id', [':id' => $id])->queryAll(),
        'steps' => $db->createCommand('SELECT p.* FROM sw_onboarding_steps p JOIN sw_onboarding_sections s ON s.id=p.section_id WHERE s.onboarding_id=:id ORDER BY s.sort_order,s.id,p.sort_order,p.id', [':id' => $id])->queryAll(),
    ];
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
        $rows = array_values(array_filter($before['tours'], static fn($r) => (int)$r['id'] === $id));
        if (count($rows) !== 1 || $rows[0]['is_active'] === $desired) throw new RuntimeException('Unexpected current visibility');
        $tour = $rows[0];
        foreach (['title','interaction_mode','auto_start','requires_before_step','invitation_enabled','is_blur'] as $field) if ($tour[$field] !== $plan[$field]) throw new RuntimeException('Tour plan changed: ' . $field);
        if (count($before['sections']) !== 1 || $before['sections'][0]['url'] !== $plan['url']
            || $before['sections'][0]['include_children'] !== $plan['include_children'] || $before['sections'][0]['include_query'] !== $plan['include_query']) throw new RuntimeException('Section plan changed');
        if (count($before['steps']) !== count($plan['steps'])) throw new RuntimeException('Step count changed');
        foreach ($plan['steps'] as $i => $item) foreach ($item as $field => $value) if ($before['steps'][$i][$field] !== $value) throw new RuntimeException('Step plan changed');
        $raw = json_encode(['snapshot' => $before, 'planSha256' => $planHash, 'desiredActive' => $desired], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($file, $raw, LOCK_EX) !== strlen($raw)) throw new RuntimeException('Backup write failed');
        chmod($file, 0600); $tx->rollBack();
        echo json_encode(['status' => 'PREPARED', 'sha256' => hash('sha256', $raw), 'backup' => base64_encode($raw)]); exit;
    }
    if ($mode !== 'apply') throw new RuntimeException('Only prepare/apply supported');
    $raw = file_get_contents($file);
    if (hash('sha256', $raw) !== getenv('EXPECTED_BACKUP_SHA')) throw new RuntimeException('Backup not verified');
    $backup = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    if ($backup['planSha256'] !== $planHash || ($backup['desiredActive'] ?? true) !== $desired || $backup['snapshot'] !== $snapshot(true)) throw new RuntimeException('Full-row CAS failed');
    $before = $backup['snapshot']; $beforeHistory = $history();
    if ($db->createCommand()->update('sw_onboardings', ['is_active' => $desired], ['id' => $id, 'public_key' => $pk, 'is_active' => !$desired])->execute() !== 1) throw new RuntimeException('Visibility update failed');
    $expected = $before;
    foreach ($expected['tours'] as &$row) if ((int)$row['id'] === $id) $row['is_active'] = $desired;
    unset($row);
    if ($snapshot() !== $expected || $history() !== $beforeHistory) throw new RuntimeException('Protected catalog/history changed');
    $tx->commit();
    echo json_encode(['status' => 'LIVE', 'tourId' => $id, 'active' => $desired, 'onlyOneFlagChanged' => true, 'otherToursUnchanged' => true, 'historyUnchanged' => true]);
} catch (Throwable $e) { if ($tx->isActive) $tx->rollBack(); throw $e; }
