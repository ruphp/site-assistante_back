<?php
// Scoped inactive draft creation only. Activation is a separate, jointly verified release.
$root = '/var/www/sitewidget';
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV', 'prod'); define('YII_DEBUG', false);
require $root . '/vendor/yiisoft/yii2/Yii.php';
Yii::setAlias('@app', $root);
$web = require $root . '/config/web.php';
new yii\console\Application(['id' => 'short-intro-draft', 'basePath' => $root, 'components' => ['db' => $web['components']['db']]]);
$db = Yii::$app->db;
$plan = json_decode(base64_decode((string)getenv('DRAFT_PLAN'), true), true, flags: JSON_THROW_ON_ERROR);
if (($plan['public_key'] ?? null) !== 14 || $plan['is_active'] !== false || $plan['auto_start'] !== false || count($plan['steps']) !== 3) throw new RuntimeException('Unexpected draft plan');
$file = $root . '/runtime/shopsbox-short-intro-v3-before-20261210.json';
$snapshot = static function () use ($db): array {
    $out = [];
    foreach ([
        'tours' => 'SELECT * FROM sw_onboardings WHERE public_key=14 ORDER BY id',
        'sections' => 'SELECT s.* FROM sw_onboarding_sections s JOIN sw_onboardings t ON t.id=s.onboarding_id WHERE t.public_key=14 ORDER BY s.id',
        'steps' => 'SELECT p.* FROM sw_onboarding_steps p JOIN sw_onboarding_sections s ON s.id=p.section_id JOIN sw_onboardings t ON t.id=s.onboarding_id WHERE t.public_key=14 ORDER BY p.id',
        'roles' => 'SELECT r.* FROM sw_onboarding_roles r JOIN sw_onboardings t ON t.id=r.onboarding_id WHERE t.public_key=14 ORDER BY r.onboarding_id,r.role_id',
    ] as $key => $sql) $out[$key] = $db->createCommand($sql)->queryAll();
    return $out;
};
$digest = static fn(array $value): string => hash('sha256', json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
$mode = getenv('MODE') ?: 'prepare';
$tx = $db->beginTransaction(yii\db\Transaction::REPEATABLE_READ);
try {
    if ($mode === 'prepare') {
        $db->createCommand('SET TRANSACTION READ ONLY')->execute();
        if (file_exists($file)) throw new RuntimeException('Backup already exists; inspect before retry');
        $before = $snapshot();
        foreach ($before['tours'] as $row) if ($row['title'] === $plan['title']) throw new RuntimeException('Draft already exists; do not duplicate');
        $raw = json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($file, $raw, LOCK_EX) !== strlen($raw)) throw new RuntimeException('Backup write failed');
        chmod($file, 0600);
        $tx->rollBack();
        echo json_encode(['status' => 'PREPARED', 'sha256' => hash('sha256', $raw), 'backup' => base64_encode($raw), 'planSha256' => $digest($plan)]);
        exit;
    }
    if ($mode !== 'apply') throw new RuntimeException('Unknown mode');
    $raw = file_get_contents($file);
    if (hash('sha256', $raw) !== getenv('EXPECTED_BACKUP_SHA')) throw new RuntimeException('Backup SHA not verified');
    $before = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    $db->createCommand("SET LOCAL lock_timeout='2s'")->execute();
    $db->createCommand("SET LOCAL statement_timeout='10s'")->execute();
    if (!$db->createCommand('SELECT pg_try_advisory_xact_lock(210121001)')->queryScalar()) throw new RuntimeException('Draft operation already running');
    if ($before !== $snapshot()) throw new RuntimeException('Catalog CAS failed');
    $history = $db->createCommand("SELECT md5(COALESCE(string_agg(row_to_json(p)::text,'' ORDER BY id),'')) FROM sw_onboarding_progress p")->queryScalar();
    $tour = new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord([
        'public_key' => 14, 'title' => $plan['title'], 'timeout' => 0, 'type' => 0, 'sort_order' => 110,
        'is_blur' => true, 'auto_start' => false, 'is_active' => false,
        'interaction_mode' => 'informational', 'requires_before_step' => true,
        'invitation_enabled' => true, 'invitation_text' => $plan['invitation_text'],
    ]);
    if (!$tour->save()) throw new RuntimeException('Draft tour validation failed');
    $section = new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSectionRecord([
        'onboarding_id' => $tour->id, 'title' => $plan['title'], 'url' => '/owner',
        'include_children' => false, 'include_query' => false, 'sort_order' => 10, 'is_active' => true,
    ]);
    if (!$section->save()) throw new RuntimeException('Draft section validation failed');
    $stepIds = [];
    foreach ($plan['steps'] as $i => $item) {
        $step = new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord([
            'section_id' => $section->id, 'selector' => $item['selector'], 'text' => $item['text'],
            'position' => 2, 'sort_order' => ($i + 1) * 10, 'is_active' => true, 'advance_on' => 'next',
        ]);
        if (!$step->save()) throw new RuntimeException('Draft step validation failed');
        $stepIds[] = (int)$step->id;
    }
    $after = $snapshot();
    $old = $after;
    $old['tours'] = array_values(array_filter($old['tours'], static fn($r) => (int)$r['id'] !== (int)$tour->id));
    $old['sections'] = array_values(array_filter($old['sections'], static fn($r) => (int)$r['onboarding_id'] !== (int)$tour->id));
    $old['steps'] = array_values(array_filter($old['steps'], static fn($r) => (int)$r['section_id'] !== (int)$section->id));
    if ($old !== $before || count($after['tours']) !== count($before['tours']) + 1 || count($after['steps']) !== count($before['steps']) + 3) throw new RuntimeException('Old catalog changed');
    if ($db->createCommand("SELECT md5(COALESCE(string_agg(row_to_json(p)::text,'' ORDER BY id),'')) FROM sw_onboarding_progress p")->queryScalar() !== $history) throw new RuntimeException('History changed');
    $receipt = ['status' => 'DRAFT_ONLY', 'tourId' => (int)$tour->id, 'sectionId' => (int)$section->id, 'stepIds' => $stepIds,
        'active' => false, 'autoStart' => false, 'oldCatalogUnchanged' => true, 'historyUnchanged' => true, 'planSha256' => $digest($plan)];
    $receiptFile = $root . '/runtime/shopsbox-short-intro-v3-receipt-20261210.json';
    if (file_exists($receiptFile)) throw new RuntimeException('Receipt already exists');
    $tx->commit();
    file_put_contents($receiptFile, json_encode($receipt, JSON_THROW_ON_ERROR), LOCK_EX); chmod($receiptFile, 0600);
    echo json_encode($receipt);
} catch (Throwable $e) { if ($tx->isActive) $tx->rollBack(); throw $e; }
