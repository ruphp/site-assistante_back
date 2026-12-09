<?php
namespace tests\Unit\Application\User;

use app\Application\User\NewClientActivityService;
use PHPUnit\Framework\TestCase;
use Yii;

final class NewClientActivityServiceTest extends TestCase
{
    private $oldApp;
    private NewClientActivityService $service;
    private int $now = 1800000000;

    protected function setUp(): void
    {
        $this->oldApp = Yii::$app;
        new \yii\console\Application(['id' => 'client-activity-test', 'basePath' => sys_get_temp_dir(), 'components' => [
            'db' => ['class' => \yii\db\Connection::class, 'dsn' => 'sqlite::memory:'],
        ]]);
        $db = Yii::$app->db;
        $db->createCommand('PRAGMA foreign_keys=ON')->execute();
        $db->createCommand('CREATE TABLE users (id INTEGER PRIMARY KEY, public_key INTEGER, status INTEGER)')->execute();
        $db->createCommand('CREATE TABLE sw_owner_registrations (user_id INTEGER PRIMARY KEY, registered_at INTEGER)')->execute();
        $db->createCommand('CREATE TABLE auth_assignment (user_id TEXT, item_name TEXT)')->execute();
        $db->createCommand('CREATE TABLE support_projects (id INTEGER PRIMARY KEY, owner_public_key INTEGER)')->execute();
        $db->createCommand('CREATE TABLE sw_client_activity (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, project_id INTEGER, route VARCHAR(100) NOT NULL, kind VARCHAR(20) NOT NULL, outcome VARCHAR(20) NOT NULL, created_at INTEGER NOT NULL)')->execute();
        foreach ([11, 12, 13] as $id) {
            $db->createCommand()->insert('users', ['id' => $id, 'public_key' => $id, 'status' => 1])->execute();
            $db->createCommand()->insert('sw_owner_registrations', ['user_id' => $id, 'registered_at' => $this->now - 100])->execute();
            $db->createCommand()->insert('support_projects', ['id' => $id, 'owner_public_key' => $id])->execute();
        }
        $this->service = new NewClientActivityService();
    }

    protected function tearDown(): void
    {
        Yii::$app->db->close();
        Yii::$app->errorHandler->unregister();
        Yii::$app = $this->oldApp;
    }

    private function record(int $user, string $route, string $method = 'GET', int $status = 200, ?int $project = null, int $offset = 0): void
    {
        $this->service->record($user, $route, $method, $status, $project, $this->now + $offset);
    }

    public function testViewsAttemptsAndOutcomesRemainDistinct(): void
    {
        $this->record(11, 'manager/panel/index');
        $this->record(11, 'manager/instructions/create', 'GET', 200, 11);
        $this->record(11, 'manager/instructions/create', 'POST', 200, 11);
        $this->record(11, 'manager/instructions/create', 'POST', 302, 11);
        $this->record(11, 'manager/panel/params', 'POST', 302, 11);
        $report = $this->service->report(11, $this->now);
        self::assertSame(2, $report['viewCount']);
        self::assertSame(2, $report['attemptCount']);
        self::assertSame(1, $report['submitCount']);
        self::assertSame(['redirected', 'redirected', 'shown_again', 'viewed', 'viewed'], array_column($report['events'], 'outcome'));
        self::assertSame(0, $this->service->report(12, $this->now)['viewCount']);
        self::assertSame(['id', 'user_id', 'project_id', 'route', 'kind', 'outcome', 'created_at'], array_keys($report['events'][0]));
    }

    public function testRepeatedRefreshIsDeduplicatedButFormsAreNot(): void
    {
        $this->record(11, 'manager/panel/index');
        $this->record(11, 'manager/panel/index', offset: 59);
        $this->record(11, 'manager/panel/index', offset: 61);
        $this->record(11, 'manager/onboarding/create', 'POST', 200, 11);
        $this->record(11, 'manager/onboarding/create', 'POST', 200, 11);
        $r = $this->service->report(11, $this->now + 61);
        self::assertSame(2, $r['viewCount']);
        self::assertSame(2, $r['attemptCount']);
    }

    public function testUnknownRoutesRequestsAndForeignProjectsAreIgnored(): void
    {
        foreach (['manager-support/ws-token', 'manager-support/reply', 'manager/onboarding/selector-status', 'api/support/messages', 'manager/panel/index?email=secret'] as $route) $this->record(11, $route);
        $this->record(11, 'manager/panel/index', 'HEAD');
        $this->record(11, 'manager/panel/index', 'GET', 302);
        $this->record(11, 'manager/panel/index', 'POST', 403);
        $this->record(11, 'manager/panel/params', 'GET', 200, 12);
        self::assertSame([], $this->service->report(11, $this->now)['events']);
    }

    public function testOnlyActiveNewOwnersNotAdminsOrOperatorsAreCollected(): void
    {
        Yii::$app->db->createCommand()->update('sw_owner_registrations', ['registered_at' => $this->now - 31 * 86400], ['user_id' => 11])->execute();
        Yii::$app->db->createCommand()->update('users', ['public_key' => 11], ['id' => 12])->execute();
        Yii::$app->db->createCommand()->insert('auth_assignment', ['user_id' => '13', 'item_name' => 'admin'])->execute();
        foreach ([11, 12, 13, 999] as $id) {
            $this->record($id, 'manager/panel/index');
            self::assertSame([], $this->service->report($id, $this->now)['events']);
        }
    }

    public function testRetentionAndAccountDeletion(): void
    {
        Yii::$app->db->createCommand()->insert('sw_client_activity', ['user_id' => 11, 'route' => 'manager/panel/index', 'kind' => 'view', 'outcome' => 'viewed', 'created_at' => $this->now - 91 * 86400])->execute();
        self::assertSame([], $this->service->report(11, $this->now)['events']);
        $this->record(12, 'manager/panel/index');
        self::assertSame(1, $this->service->purgeExpired($this->now));
        self::assertSame(1, (int)Yii::$app->db->createCommand('SELECT COUNT(*) FROM sw_client_activity')->queryScalar());
        Yii::$app->db->createCommand()->delete('users', ['id' => 12])->execute();
        self::assertSame(0, (int)Yii::$app->db->createCommand('SELECT COUNT(*) FROM sw_client_activity')->queryScalar());
    }

    public function testCreatedRequiresExplicitSaveSignalAndCannotMarkAView(): void
    {
        $this->service->record(11, 'manager/onboarding/create', 'POST', 302, 11, $this->now, true);
        $this->service->record(11, 'manager/onboarding/create', 'POST', 302, 11, $this->now, false);
        $this->service->record(11, 'manager/onboarding/create', 'GET', 200, 11, $this->now, true);
        $report = $this->service->report(11, $this->now);
        self::assertSame(1, $report['createdCount']);
        self::assertSame(2, $report['attemptCount']);
        self::assertSame('viewed', $report['events'][0]['outcome']);
    }

    public function testDailyCapAndInactiveUsers(): void
    {
        $row = ['user_id' => 11, 'route' => 'manager/panel/index', 'kind' => 'view', 'outcome' => 'viewed', 'created_at' => $this->now];
        Yii::$app->db->createCommand()->batchInsert('sw_client_activity', array_keys($row), array_fill(0, 1000, array_values($row)))->execute();
        $this->record(11, 'manager/onboarding/create', 'POST', 302, 11);
        self::assertSame(0, $this->service->report(11, $this->now)['attemptCount']);
        Yii::$app->db->createCommand()->update('users', ['status' => 0], ['id' => 12])->execute();
        $this->record(12, 'manager/panel/index');
        self::assertSame([], $this->service->report(12, $this->now)['events']);
    }

    public function testControllerHookRecordsOnlyTheOwnerAndSurvivesUnavailableStorage(): void
    {
        Yii::$app->set('cache', new \yii\caching\DummyCache());
        Yii::$app->set('request', new \yii\web\Request(['cookieValidationKey' => 'test', 'scriptFile' => '/tmp/index.php', 'scriptUrl' => '/index.php']));
        Yii::$app->set('response', new \yii\web\Response());
        Yii::$app->set('user', new \yii\web\User(['identityClass' => ActivityTestIdentity::class, 'enableSession' => false]));
        Yii::$app->user->setIdentity(new ActivityTestIdentity());
        Yii::$app->db->createCommand()->update('sw_owner_registrations', ['registered_at' => time()], ['user_id' => 11])->execute();
        $controller = new \app\Presentation\Http\Controller\ManagerController('manager/panel', Yii::$app);
        $action = new \yii\base\Action('index', $controller);
        $oldMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        try {
            self::assertSame('page', $controller->afterAction($action, 'page'));
            self::assertSame(1, $this->service->report(11)['viewCount']);
            Yii::$app->user->setIdentity(null);
            self::assertSame('guest', $controller->afterAction($action, 'guest'));
            Yii::$app->user->setIdentity(new ActivityTestIdentity());
            Yii::$app->db->createCommand()->dropTable('sw_client_activity')->execute();
            self::assertSame('still works', $controller->afterAction($action, 'still works'));
            self::assertNull(Yii::$app->db->getTransaction());
        } finally {
            if ($oldMethod === null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD'] = $oldMethod;
        }
    }
}

final class ActivityTestIdentity implements \yii\web\IdentityInterface
{
    public static function findIdentity($id) { return null; }
    public static function findIdentityByAccessToken($token, $type = null) { return null; }
    public function getId() { return 11; }
    public function getPublicKey() { return 11; }
    public function getAuthKey() { return ''; }
    public function validateAuthKey($authKey) { return false; }
}
