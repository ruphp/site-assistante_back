<?php
// Creates only an inactive catalog draft. Activation is deliberately unsupported.
$root = '/var/www/sitewidget';
require $root . '/vendor/autoload.php'; Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV', 'prod'); define('YII_DEBUG', false);
require $root . '/vendor/yiisoft/yii2/Yii.php'; Yii::setAlias('@app', $root);
$web = require $root . '/config/web.php';
new yii\console\Application(['id' => 'inactive-tour-draft', 'basePath' => $root, 'components' => ['db' => $web['components']['db']]]);
$db = Yii::$app->db;
$plan = json_decode(base64_decode((string)getenv('DRAFT_PLAN'), true), true, flags: JSON_THROW_ON_ERROR);
$key = $plan['draft_key'] ?? '';
$pk = $plan['public_key'] ?? 0;
if (!is_string($key) || !preg_match('/^[a-z0-9][a-z0-9-]{1,79}$/D', $key) || !is_int($pk) || $pk < 1
    || ($plan['is_active'] ?? null) !== false || ($plan['auto_start'] ?? null) !== false
    || !in_array($plan['interaction_mode'] ?? '', ['informational', 'interactive'], true)
    || !is_array($plan['steps'] ?? null) || count($plan['steps']) < 1 || count($plan['steps']) > 50) throw new RuntimeException('Invalid inactive draft plan');
$file = $root . '/runtime/inactive-onboarding-' . $key . '-before.json';
$snapshot = static function () use ($db, $pk): array {
    $out = [];
    foreach ([
        'tours' => 'SELECT * FROM sw_onboardings WHERE public_key=:pk ORDER BY id',
        'sections' => 'SELECT s.* FROM sw_onboarding_sections s JOIN sw_onboardings t ON t.id=s.onboarding_id WHERE t.public_key=:pk ORDER BY s.id',
        'steps' => 'SELECT p.* FROM sw_onboarding_steps p JOIN sw_onboarding_sections s ON s.id=p.section_id JOIN sw_onboardings t ON t.id=s.onboarding_id WHERE t.public_key=:pk ORDER BY p.id',
        'roles' => 'SELECT r.* FROM sw_onboarding_roles r JOIN sw_onboardings t ON t.id=r.onboarding_id WHERE t.public_key=:pk ORDER BY r.onboarding_id,r.role_id',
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
        foreach ($before['tours'] as $row) if ($row['title'] === $plan['title']) throw new RuntimeException('Title already exists; inspect before retry');
        $raw = json_encode(['catalog' => $before, 'planSha256' => $planHash], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($file, $raw, LOCK_EX) !== strlen($raw)) throw new RuntimeException('Backup write failed');
        chmod($file, 0600); $tx->rollBack();
        echo json_encode(['status' => 'PREPARED', 'sha256' => hash('sha256', $raw), 'backup' => base64_encode($raw)]); exit;
    }
    if ($mode !== 'apply') throw new RuntimeException('Only prepare/apply supported');
    $raw = file_get_contents($file);
    if (hash('sha256', $raw) !== getenv('EXPECTED_BACKUP_SHA')) throw new RuntimeException('Backup not verified');
    if (!$db->createCommand('SELECT pg_try_advisory_xact_lock(hashtext(:key)::bigint)', [':key' => 'inactive-tour:' . $key])->queryScalar()) throw new RuntimeException('Draft operation already running');
    $backup = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    if ($backup['planSha256'] !== $planHash || $backup['catalog'] !== $snapshot()) throw new RuntimeException('Plan/catalog CAS failed');
    $before = $backup['catalog']; $beforeHistory = $history();
    $tour = new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord([
        'public_key' => $pk, 'title' => $plan['title'], 'timeout' => 0, 'type' => 0, 'sort_order' => 120,
        'is_blur' => (bool)($plan['is_blur'] ?? false), 'auto_start' => false, 'is_active' => false,
        'interaction_mode' => $plan['interaction_mode'], 'requires_before_step' => (bool)($plan['requires_before_step'] ?? false),
        'invitation_enabled' => $plan['interaction_mode'] === 'informational' && (bool)($plan['invitation_enabled'] ?? false),
        'invitation_text' => (string)($plan['invitation_text'] ?? ''),
    ]);
    if (!$tour->save()) throw new RuntimeException('Tour validation failed');
    $section = new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSectionRecord([
        'onboarding_id' => $tour->id, 'title' => $plan['title'], 'url' => $plan['url'],
        'include_children' => (bool)($plan['include_children'] ?? false), 'include_query' => (bool)($plan['include_query'] ?? false),
        'sort_order' => 10, 'is_active' => true,
    ]);
    if (!$section->save()) throw new RuntimeException('Section validation failed');
    $ids = [];
    foreach ($plan['steps'] as $i => $item) {
        $step = new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord([
            'section_id' => $section->id, 'selector' => $item['selector'], 'text' => $item['text'],
            'position' => 2, 'sort_order' => ($i + 1) * 10, 'is_active' => true, 'advance_on' => 'next',
            'completion_selector' => (string)($item['completion_selector'] ?? ''),
            'completion_attribute' => (string)($item['completion_attribute'] ?? ''),
            'completion_value' => (string)($item['completion_value'] ?? ''),
        ]);
        if (!$step->save()) throw new RuntimeException('Step validation failed');
        $ids[] = (int)$step->id;
    }
    if (!$tour->validate()) throw new RuntimeException('Final tour validation failed');
    $after = $snapshot(); $old = $after;
    $old['tours'] = array_values(array_filter($old['tours'], static fn($r) => (int)$r['id'] !== (int)$tour->id));
    $old['sections'] = array_values(array_filter($old['sections'], static fn($r) => (int)$r['onboarding_id'] !== (int)$tour->id));
    $old['steps'] = array_values(array_filter($old['steps'], static fn($r) => (int)$r['section_id'] !== (int)$section->id));
    if ($old !== $before || count($after['tours']) !== count($before['tours']) + 1
        || count($after['steps']) !== count($before['steps']) + count($ids) || $history() !== $beforeHistory) throw new RuntimeException('Catalog/history invariant failed');
    $tx->commit();
    echo json_encode(['status' => 'DRAFT_ONLY', 'tourId' => (int)$tour->id, 'sectionId' => (int)$section->id, 'stepIds' => $ids,
        'active' => false, 'autoStart' => false, 'oldCatalogUnchanged' => true, 'historyUnchanged' => true, 'planSha256' => $planHash]);
} catch (Throwable $e) { if ($tx->isActive) $tx->rollBack(); throw $e; }
