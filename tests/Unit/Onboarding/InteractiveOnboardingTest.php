<?php

namespace tests\Unit\Onboarding;

use app\Modules\Onboarding\Domain\CompletionCondition;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord;
use app\Presentation\Http\Controller\api\OnboardingController;
use PHPUnit\Framework\TestCase;
use Yii;

final class InteractiveOnboardingTest extends TestCase
{
    private string $runtime;

    protected function setUp(): void
    {
        $dsn = getenv('ONBOARDING_TEST_DSN') ?: 'sqlite::memory:';
        if (!in_array($dsn, ['sqlite::memory:', 'pgsql:host=/var/run/postgresql;dbname=onboarding_test'], true)) {
            throw new \RuntimeException('Only the isolated test database is allowed.');
        }
        $this->runtime = sys_get_temp_dir().'/interactive-test-'.bin2hex(random_bytes(8));
        mkdir($this->runtime, 0700);
        new \yii\web\Application(['id' => 'interactive-unit', 'basePath' => dirname(__DIR__, 3), 'runtimePath' => $this->runtime, 'components' => [
            'db' => ['class' => \yii\db\Connection::class, 'dsn' => $dsn, 'username' => $dsn === 'sqlite::memory:' ? null : 'postgres'],
            'request' => ['cookieValidationKey' => 'unit', 'scriptFile' => __FILE__, 'scriptUrl' => '/index.php'],
        ]]);
        $db = Yii::$app->db;
        if ($db->driverName === 'pgsql') {
            foreach (['sw_onboarding_roles', 'sw_onboarding_progress', 'sw_onboarding_steps', 'sw_onboarding_sections', 'sw_onboardings'] as $table) $db->createCommand('DROP TABLE IF EXISTS '.$db->quoteTableName($table).' CASCADE')->execute();
        }
        foreach ([
            'CREATE TABLE sw_onboardings (id INTEGER PRIMARY KEY, public_key INTEGER, title TEXT, timeout INTEGER DEFAULT 0, type INTEGER DEFAULT 0, sort_order INTEGER DEFAULT 100, is_blur BOOLEAN DEFAULT FALSE, auto_start BOOLEAN DEFAULT TRUE, is_active BOOLEAN DEFAULT TRUE)',
            'CREATE TABLE sw_onboarding_sections (id INTEGER PRIMARY KEY, onboarding_id INTEGER, title TEXT, url TEXT, include_children BOOLEAN DEFAULT TRUE, include_query BOOLEAN DEFAULT FALSE, sort_order INTEGER DEFAULT 100, is_active BOOLEAN DEFAULT TRUE)',
            'CREATE TABLE sw_onboarding_steps (id INTEGER PRIMARY KEY, section_id INTEGER, hint_id INTEGER, text TEXT, selector TEXT, position INTEGER DEFAULT 2, sort_order INTEGER DEFAULT 100, is_active BOOLEAN DEFAULT TRUE)',
            'CREATE TABLE sw_onboarding_roles (onboarding_id INTEGER, role_id INTEGER)',
            'CREATE TABLE sw_onboarding_progress (id INTEGER PRIMARY KEY, public_key INTEGER, onboarding_id INTEGER, visitor_key TEXT, count_viewed INTEGER, count_unviewed INTEGER, is_finished BOOLEAN, updated_at TEXT)',
        ] as $sql) $db->createCommand($db->driverName === 'pgsql' ? str_replace('INTEGER PRIMARY KEY', 'SERIAL PRIMARY KEY', $sql) : $sql)->execute();
        $db->createCommand()->insert('sw_onboardings', ['id' => 1, 'public_key' => 14, 'title' => 'First steps'])->execute();
        $db->createCommand()->insert('sw_onboarding_sections', ['id' => 2, 'onboarding_id' => 1, 'url' => '/owner'])->execute();
        $db->createCommand()->insert('sw_onboarding_steps', ['id' => 3, 'section_id' => 2, 'text' => 'Details', 'selector' => '#details'])->execute();
        require_once dirname(__DIR__, 3).'/migrations/m261206_000001_interactive_onboarding.php';
        ob_start();
        (new \m261206_000001_interactive_onboarding())->safeUp();
        foreach (['m261207_000001_onboarding_before_step', 'm261207_000002_onboarding_invitation', 'm261209_000001_onboarding_link_transition'] as $migration) {
            require_once dirname(__DIR__, 3).'/migrations/'.$migration.'.php';
            (new $migration())->safeUp();
        }
        ob_end_clean();
        $db->schema->refresh();
        Yii::$app->request->setQueryParams(['pathname' => '/owner', 'visitorId' => 'unit', 'onboarding_capability' => 'interactive-v1']);
    }

    protected function tearDown(): void
    {
        Yii::$app->db->close();
        Yii::$app->errorHandler->unregister();
        Yii::$app = null;
        foreach (glob($this->runtime.'/*') as $file) if (is_file($file)) unlink($file);
        @rmdir($this->runtime);
    }

    private function controller(): OnboardingController
    {
        $controller = new OnboardingController('onboarding', Yii::$app);
        $property = new \ReflectionProperty($controller, 'rolesEnabled');
        $property->setValue($controller, [14 => false, 15 => false]);
        return $controller;
    }

    private function enableInteractive(): void
    {
        $step = OnboardingStepRecord::findOne(3);
        $step->completion_selector = '[data-onboarding="store-launch"]';
        $step->completion_attribute = 'data-launch-details';
        $step->completion_value = 'done';
        self::assertTrue($step->save(), json_encode($step->errors));
        $tour = OnboardingRecord::findOne(1);
        $tour->interaction_mode = 'interactive';
        self::assertTrue($tour->save(), json_encode($tour->errors));
    }

    public function testMigrationPreservesLegacyModeAndRows(): void
    {
        self::assertSame('informational', OnboardingRecord::findOne(1)->interaction_mode);
        self::assertNull(OnboardingStepRecord::findOne(3)->completion_attribute);
        self::assertSame(1, (int)Yii::$app->db->createCommand('SELECT COUNT(*) FROM sw_onboardings')->queryScalar());
    }

    public function testInteractiveCannotBeEnabledWithoutStepConditions(): void
    {
        $tour = OnboardingRecord::findOne(1);
        $tour->interaction_mode = 'interactive';
        self::assertFalse($tour->save());
        self::assertArrayHasKey('interaction_mode', $tour->errors);
        $this->enableInteractive();
        $step = OnboardingStepRecord::findOne(3);
        $step->completion_attribute = 'value';
        self::assertFalse($step->save());
        self::assertSame('data-launch-details', OnboardingStepRecord::findOne(3)->completion_attribute);
    }

    public function testUnsafeConditionsAndUnknownModesAreRejected(): void
    {
        self::assertFalse(CompletionCondition::valid('#state', 'style', 'done'));
        self::assertFalse(CompletionCondition::valid('#state', 'data-status', 'javascript:run()'));
        self::assertFalse(CompletionCondition::valid('', 'data-status', 'done'));
        self::assertTrue(CompletionCondition::valid('[data-onboarding="store-launch"]', 'data-launch-products', 'done'));
        $tour = OnboardingRecord::findOne(1);
        $tour->interaction_mode = 'executable';
        self::assertFalse($tour->validate());
    }

    public function testApiEmitsConditionsAndKeepsLegacyShape(): void
    {
        $legacy = $this->controller()->actionOnboardings(14);
        self::assertSame('informational', $legacy[0]['interaction_mode']);
        self::assertNull($legacy[0]['data'][0]['content'][0]['completion']);
        $this->enableInteractive();
        $payload = $this->controller()->actionOnboardings(14);
        self::assertSame('interactive', $payload[0]['interaction_mode']);
        self::assertSame(['selector' => '[data-onboarding="store-launch"]', 'attribute' => 'data-launch-details', 'equals' => 'done'], $payload[0]['data'][0]['content'][0]['completion']);
        self::assertSame([], $this->controller()->actionOnboardings(15));
        Yii::$app->request->setQueryParams(['pathname' => '/', 'visitorId' => 'unit']);
        self::assertSame([], $this->controller()->actionOnboardings(14));
    }

    public function testOldFinishedProgressCannotHideLiveReadinessButStillHidesInformational(): void
    {
        Yii::$app->db->createCommand()->insert('sw_onboarding_progress', ['public_key' => 14, 'onboarding_id' => 1, 'visitor_key' => 'anon:'.sha1('unit'), 'count_viewed' => 1, 'is_finished' => true])->execute();
        self::assertSame([], $this->controller()->actionOnboardings(14));
        $this->enableInteractive();
        self::assertCount(1, $this->controller()->actionOnboardings(14));
        self::assertCount(1, $this->controller()->actionAllonboardings(14)[0]['completion_steps']);
    }

    public function testCachedOldSdkNeverReceivesAnInteractiveTourAsManualSteps(): void
    {
        $this->enableInteractive();
        Yii::$app->request->setQueryParams(['pathname' => '/owner', 'visitorId' => 'old-sdk', 'id' => 1]);
        self::assertSame([], $this->controller()->actionOnboardings(14));
        self::assertSame([], $this->controller()->actionAllonboardings(14));
        self::assertSame([], $this->controller()->actionTooltip(14));
    }

    public function testPostgresMigrationRollbackKeepsExistingTour(): void
    {
        if (Yii::$app->db->driverName !== 'pgsql') self::markTestSkipped('PostgreSQL rollback is tested in the isolated PostgreSQL run.');
        ob_start();
        try {(new \m261206_000001_interactive_onboarding())->safeDown();} finally {ob_end_clean();}
        Yii::$app->db->schema->refresh();
        self::assertArrayNotHasKey('interaction_mode', Yii::$app->db->schema->getTableSchema('sw_onboardings')->columns);
        self::assertArrayNotHasKey('completion_selector', Yii::$app->db->schema->getTableSchema('sw_onboarding_steps')->columns);
        self::assertSame('First steps', Yii::$app->db->createCommand('SELECT title FROM sw_onboardings WHERE id=1')->queryScalar());
    }

    private function pilot(): \FirstStepsPilotRelease
    {
        require_once dirname(__DIR__, 3).'/tools/release/first-steps-pilot.php';
        $data = json_decode(file_get_contents(dirname(__DIR__, 3).'/migrations/data/shopsbox-interactive-first-steps-20261206.json'), true, flags: JSON_THROW_ON_ERROR);
        Yii::$app->db->createCommand()->insert('sw_onboardings', $data['expectedTour'])->execute();
        Yii::$app->db->createCommand()->insert('sw_onboarding_sections', $data['expectedSection'])->execute();
        foreach ($data['expectedSteps'] as $step) Yii::$app->db->createCommand()->insert('sw_onboarding_steps', $step)->execute();
        return new \FirstStepsPilotRelease(Yii::$app->db, $data);
    }

    public function testPilotIsScopedAtomicAndRollbackPreservesOtherTours(): void
    {
        $pilot = $this->pilot();
        $old = OnboardingRecord::findOne(1)->attributes;
        self::assertFalse($pilot->plan()['writes']);
        $receipt = null;
        self::assertTrue($pilot->apply(function (array $data) use (&$receipt) {$receipt = $data;})['applied']);
        self::assertSame('interactive', OnboardingRecord::findOne(6)->interaction_mode);
        self::assertSame('data-launch-products', OnboardingStepRecord::findOne(25)->completion_attribute);
        self::assertSame($old, OnboardingRecord::findOne(1)->attributes);
        self::assertTrue($pilot->rollback($receipt)['restored']);
        self::assertSame('informational', OnboardingRecord::findOne(6)->interaction_mode);
        self::assertNull(OnboardingStepRecord::findOne(25)->completion_attribute);
        self::assertTrue($pilot->rollback($receipt)['alreadyRestored']);
        self::assertSame($old, OnboardingRecord::findOne(1)->attributes);
    }

    public function testFailedReceiptRollsBackAllPilotWrites(): void
    {
        $pilot = $this->pilot();
        try {$pilot->apply(static function () {throw new \RuntimeException('Storage unavailable');}); self::fail('Expected receipt failure');}
        catch (\RuntimeException $error) {self::assertSame('Storage unavailable', $error->getMessage());}
        self::assertSame('informational', OnboardingRecord::findOne(6)->interaction_mode);
        self::assertNull(OnboardingStepRecord::findOne(24)->completion_attribute);
    }

    public function testPilotRollbackRefusesPostReleaseEdits(): void
    {
        $pilot = $this->pilot();
        $receipt = null;
        $pilot->apply(function (array $data) use (&$receipt) {$receipt = $data;});
        Yii::$app->db->createCommand()->update('sw_onboarding_steps', ['text' => 'Owner updated this text'], ['id' => 24])->execute();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Post-release pilot edit');
        $pilot->rollback($receipt);
    }
}
