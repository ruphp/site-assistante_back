<?php

use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSectionRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord;
use yii\db\Connection;

final class FirstStepsPilotRelease
{
    private const FIELDS = [
        'tour' => ['id', 'public_key', 'interaction_mode', 'auto_start', 'is_blur'],
        'section' => ['id', 'onboarding_id', 'include_children'],
        'steps' => ['id', 'section_id', 'text', 'selector', 'completion_selector', 'completion_attribute', 'completion_value'],
    ];

    public function __construct(private Connection $db, private array $data)
    {
        if (!Yii::$app || Yii::$app->db !== $db) throw new RuntimeException('Pilot models and transaction must use the same connection.');
        if (($data['version'] ?? null) !== 1 || ($data['publicKey'] ?? null) !== 14 || ($data['tourId'] ?? null) !== 6 || ($data['sectionId'] ?? null) !== 8 || array_column($data['steps'] ?? [], 'id') !== [24, 25, 26, 27]) throw new RuntimeException('Unexpected pilot allowlist.');
    }

    private function rows(bool $lock = false): array
    {
        $suffix = $lock && $this->db->driverName === 'pgsql' ? ' FOR UPDATE' : '';
        $tour = $this->db->createCommand('SELECT * FROM sw_onboardings WHERE id=6 AND public_key=14'.$suffix)->queryOne();
        $section = $this->db->createCommand('SELECT * FROM sw_onboarding_sections WHERE id=8 AND onboarding_id=6'.$suffix)->queryOne();
        $steps = $this->db->createCommand('SELECT * FROM sw_onboarding_steps WHERE section_id=8 ORDER BY id'.$suffix)->queryAll();
        $sections = (new yii\db\Query())->select('id')->from('sw_onboarding_sections')->where(['onboarding_id' => 6])->orderBy('id')->column($this->db);
        if (!$tour || !$section || array_map('intval', $sections) !== [8] || array_map('intval', array_column($steps, 'id')) !== [24, 25, 26, 27]) throw new RuntimeException('Pilot structure differs.');
        return compact('tour', 'section', 'steps');
    }

    private static function expect(array $row, array $expected): void
    {
        foreach ($expected as $key => $value) {
            $actual = $row[$key] ?? ($key === 'interaction_mode' ? 'informational' : null);
            if (is_bool($value)) $actual = in_array($actual, [true, 1, '1', 't', 'true'], true);
            elseif (is_int($value) && is_numeric($actual)) $actual = (int)$actual;
            if ($actual !== $value) throw new RuntimeException('Pilot baseline differs: '.$key);
        }
    }

    private static function project(array $rows): array
    {
        $result = [];
        foreach (self::FIELDS as $kind => $fields) {
            $items = $kind === 'steps' ? $rows[$kind] : [$rows[$kind]];
            $projected = [];
            foreach ($items as $row) {
                $item = [];
                foreach ($fields as $field) {
                    $value = $row[$field] ?? null;
                    if (in_array($field, ['id', 'public_key', 'onboarding_id', 'section_id'], true)) {
                        if (!is_numeric($value) || (int)$value < 1) throw new RuntimeException('Invalid receipt identity.');
                        $value = (int)$value;
                    }
                    if (in_array($field, ['auto_start', 'is_blur', 'include_children'], true)) $value = in_array($value, [true, 1, '1', 't', 'true'], true);
                    $item[$field] = $value;
                }
                $projected[] = $item;
            }
            $result[$kind] = $kind === 'steps' ? $projected : $projected[0];
        }
        return $result;
    }

    private function verifyBefore(array $rows): void
    {
        self::expect($rows['tour'], $this->data['expectedTour']);
        self::expect($rows['section'], $this->data['expectedSection']);
        foreach ($rows['steps'] as $index => $step) {
            self::expect($step, $this->data['expectedSteps'][$index]);
            foreach (['completion_selector', 'completion_attribute', 'completion_value'] as $field) {
                if (($step[$field] ?? '') !== '' && ($step[$field] ?? null) !== null) throw new RuntimeException('Step already has a completion condition.');
            }
        }
    }

    public function plan(): array
    {
        $this->verifyBefore($this->rows());
        return ['publicKey' => 14, 'tourId' => 6, 'sectionId' => 8, 'stepIds' => [24, 25, 26, 27], 'writes' => false];
    }

    public function apply(callable $record): array
    {
        if (!method_exists(OnboardingStepRecord::class, 'validateCompletion') || !class_exists(app\Modules\Onboarding\Domain\CompletionCondition::class)) throw new RuntimeException('Interactive backend is not installed.');
        foreach (['sw_onboardings' => ['interaction_mode'], 'sw_onboarding_steps' => ['completion_selector', 'completion_attribute', 'completion_value']] as $table => $columns) {
            $schema = $this->db->getTableSchema($table, true);
            foreach ($columns as $column) if (!$schema || !isset($schema->columns[$column])) throw new RuntimeException('Interactive schema is not installed.');
        }
        return $this->db->transaction(function () use ($record) {
            $rows = $this->rows(true);
            $this->verifyBefore($rows);
            $before = self::project($rows);
            foreach ($this->data['steps'] as $changes) {
                $step = OnboardingStepRecord::findOne(['id' => $changes['id'], 'section_id' => 8]);
                foreach (['text', 'selector', 'completion_selector', 'completion_attribute', 'completion_value'] as $field) $step->$field = $changes[$field];
                if (!$step->save()) throw new RuntimeException('Pilot step validation failed.');
            }
            $section = OnboardingSectionRecord::findOne(['id' => 8, 'onboarding_id' => 6]);
            $section->include_children = true;
            if (!$section->save()) throw new RuntimeException('Pilot section validation failed.');
            $tour = OnboardingRecord::findOne(['id' => 6, 'public_key' => 14]);
            $tour->interaction_mode = 'interactive';
            $tour->auto_start = true;
            $tour->is_blur = true;
            if (!$tour->save()) throw new RuntimeException('Pilot tour validation failed.');
            $receipt = ['version' => 1, 'publicKey' => 14, 'before' => $before, 'after' => self::project($this->rows(true))];
            $record($receipt);
            return ['tourId' => 6, 'applied' => true];
        });
    }

    public function rollback(array $receipt): array
    {
        if (($receipt['version'] ?? null) !== 1 || ($receipt['publicKey'] ?? null) !== 14) throw new RuntimeException('Invalid rollback receipt.');
        foreach (['before', 'after'] as $phase) {
            $rows = $receipt[$phase] ?? [];
            if (($rows['tour']['id'] ?? null) !== 6 || ($rows['tour']['public_key'] ?? null) !== 14 || ($rows['section']['id'] ?? null) !== 8 || ($rows['section']['onboarding_id'] ?? null) !== 6 || array_column($rows['steps'] ?? [], 'id') !== [24, 25, 26, 27]) throw new RuntimeException('Unexpected rollback scope.');
            foreach ($rows['steps'] as $step) if (($step['section_id'] ?? null) !== 8) throw new RuntimeException('Unexpected rollback step scope.');
            if (self::project($rows) !== $rows) throw new RuntimeException('Unexpected rollback fields.');
        }
        return $this->db->transaction(function () use ($receipt) {
            $current = self::project($this->rows(true));
            if ($current === $receipt['before']) return ['tourId' => 6, 'restored' => true, 'alreadyRestored' => true];
            if ($current !== $receipt['after']) throw new RuntimeException('Post-release pilot edit prevents rollback.');
            foreach (['tour' => 'sw_onboardings', 'section' => 'sw_onboarding_sections', 'steps' => 'sw_onboarding_steps'] as $kind => $table) {
                $rows = $kind === 'steps' ? $receipt['before'][$kind] : [$receipt['before'][$kind]];
                foreach ($rows as $row) {
                    $id = $row['id'];
                    $changes = array_intersect_key($row, array_flip(array_diff(self::FIELDS[$kind], ['id', 'public_key', 'onboarding_id', 'section_id'])));
                    $this->db->createCommand()->update($table, $changes, ['id' => $id])->execute();
                }
            }
            if (self::project($this->rows()) !== $receipt['before']) throw new RuntimeException('Pilot rollback verification failed.');
            return ['tourId' => 6, 'restored' => true];
        });
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;
if (PHP_SAPI !== 'cli') exit(1);
$operation = $argv[1] ?? '--plan';
if (!in_array($operation, ['--plan', '--apply', '--rollback'], true)) throw new RuntimeException('Unknown operation.');
$root = '/var/www/sitewidget';
require $root.'/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->load();
defined('YII_ENV') || define('YII_ENV', 'prod');
defined('YII_DEBUG') || define('YII_DEBUG', false);
require $root.'/vendor/yiisoft/yii2/Yii.php';
Yii::setAlias('@app', $root);
$web = require $root.'/config/web.php';
new yii\console\Application(['id' => $web['id'], 'basePath' => $root, 'components' => ['db' => $web['components']['db']]]);
Yii::$app->db->enableSchemaCache = false;
$data = json_decode(file_get_contents(dirname(__DIR__, 2).'/migrations/data/shopsbox-interactive-first-steps-20261206.json'), true, flags: JSON_THROW_ON_ERROR);
$pilot = new FirstStepsPilotRelease(Yii::$app->db, $data);
if ($operation === '--plan') {
    $result = Yii::$app->db->transaction(function () use ($pilot) {Yii::$app->db->createCommand('SET TRANSACTION READ ONLY')->execute(); return $pilot->plan();});
} else {
    $receipt = $argv[2] ?? '';
    $parent = dirname($receipt);
    $allowedParent = str_starts_with($parent, '/srv/backups/sitewidget/interactive-') || str_starts_with($parent, $root.'/runtime/private/interactive-');
    if (!$allowedParent || realpath($parent) !== $parent || basename($receipt) !== 'pilot-receipt.json' || (fileperms($parent) & 0077)) throw new RuntimeException('Protected receipt path required.');
    if ($operation === '--apply') {
        if (file_exists($receipt) || is_link($receipt)) throw new RuntimeException('Receipt already exists.');
        $result = $pilot->apply(function (array $record) use ($receipt) {
            $stream = fopen($receipt, 'x');
            if (!$stream) throw new RuntimeException('Cannot create receipt.');
            chmod($receipt, 0600);
            try {
                $json = json_encode($record, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
                if (fwrite($stream, $json) !== strlen($json) || !fflush($stream) || (function_exists('fsync') && !fsync($stream))) throw new RuntimeException('Cannot persist receipt.');
            } finally {fclose($stream);}
        });
    } else {
        if (is_link($receipt) || (fileperms($receipt) & 0077)) throw new RuntimeException('Protected receipt required.');
        $result = $pilot->rollback(json_decode(file_get_contents($receipt), true, flags: JSON_THROW_ON_ERROR));
    }
}
echo json_encode($result, JSON_THROW_ON_ERROR),PHP_EOL;
