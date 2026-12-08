<?php
namespace tests\Unit\Application\Panel;

use app\Presentation\Http\Controller\ManagerController;
use PHPUnit\Framework\TestCase;
use Yii;

final class AdminOnboardingLaunchTest extends TestCase
{
    private $oldApp;
    private array $oldEnv;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/interactive-bootstrap.php';
        $this->oldApp = Yii::$app;
        $this->oldEnv = $_ENV;
        $_ENV['PK_WIDGET'] = '2';
        new \yii\console\Application(['id' => 'tour-launch-tests', 'basePath' => sys_get_temp_dir(), 'components' => [
            'db' => ['class' => \yii\db\Connection::class, 'dsn' => 'sqlite::memory:'],
        ]]);
        Yii::$app->set('request', new \yii\web\Request(['cookieValidationKey' => 'test', 'scriptFile' => '/tmp/index.php', 'scriptUrl' => '/index.php']));
        Yii::$app->set('response', new \yii\web\Response());
        Yii::$app->db->createCommand()->createTable('sw_onboardings', ['id' => 'pk', 'public_key' => 'integer', 'title' => 'text', 'is_active' => 'boolean'])->execute();
        Yii::$app->db->createCommand()->createTable('sw_onboarding_sections', ['id' => 'pk', 'onboarding_id' => 'integer', 'url' => 'text', 'is_active' => 'boolean'])->execute();
        foreach (self::paths() as $index => $path) {
            $id = 19 + $index;
            Yii::$app->db->createCommand()->insert('sw_onboardings', ['id' => $id, 'public_key' => 2, 'title' => 'Guide ' . $id, 'is_active' => true])->execute();
            Yii::$app->db->createCommand()->insert('sw_onboarding_sections', ['id' => $id, 'onboarding_id' => $id, 'url' => $path, 'is_active' => true])->execute();
        }
    }

    protected function tearDown(): void
    {
        Yii::$app->db->close();
        Yii::$app->errorHandler->unregister();
        Yii::$app = $this->oldApp;
        $_ENV = $this->oldEnv;
    }

    private static function paths(): array
    {
        return ['/manager/instructions', '/manager/onboarding', '/manager/onboarding/hints', '/manager/support/entry-points', '/manager/surveys', '/manager/params'];
    }

    private function launch($path, array $query): ?array
    {
        Yii::$app->request->setQueryParams($query);
        $controller = new class('manager/panel', Yii::$app) extends ManagerController {
            public function launch($path): ?array { return $this->adminOnboardingLaunch($path); }
        };
        return $controller->launch($path);
    }

    public function testAllSixToursRetainTheirTargetAndResumeStep(): void
    {
        foreach (self::paths() as $index => $path) {
            $launch = $this->launch($path, ['sitewidget_onboarding' => 19 + $index, 'sitewidget_step' => 0]);
            self::assertSame($path, $launch['path']);
            self::assertSame(19 + $index, $launch['id']);
            self::assertSame(0, $launch['step']);
        }
        self::assertSame(2, $this->launch('/manager/instructions', ['sitewidget_onboarding' => 19, 'sitewidget_step' => 2])['step']);
    }

    public function testInvalidForeignInactiveOrWrongSectionCannotBecomeContinuation(): void
    {
        foreach ([null, 'https://evil.test/', '//evil.test/', '/manager/profile', '/manager/instructions?projectId=99', []] as $path) {
            self::assertNull($this->launch($path, ['sitewidget_onboarding' => 19]));
        }
        foreach ([[], ['sitewidget_onboarding' => 0], ['sitewidget_onboarding' => 19, 'sitewidget_step' => -1], ['sitewidget_onboarding' => [19]], ['sitewidget_onboarding' => 20]] as $query) {
            self::assertNull($this->launch('/manager/instructions', $query));
        }
        Yii::$app->db->createCommand()->update('sw_onboardings', ['public_key' => 99], ['id' => 19])->execute();
        self::assertNull($this->launch('/manager/instructions', ['sitewidget_onboarding' => 19]));
        Yii::$app->db->createCommand()->update('sw_onboardings', ['public_key' => 2, 'is_active' => false], ['id' => 19])->execute();
        self::assertNull($this->launch('/manager/instructions', ['sitewidget_onboarding' => 19]));
        Yii::$app->db->createCommand()->update('sw_onboardings', ['is_active' => true], ['id' => 19])->execute();
        Yii::$app->db->createCommand()->update('sw_onboarding_sections', ['is_active' => false], ['id' => 19])->execute();
        self::assertNull($this->launch('/manager/instructions', ['sitewidget_onboarding' => 19]));
    }

    public function testNativeRedirectPreservesLaunchInsteadOfDroppingItAtProjectSelection(): void
    {
        Yii::$app->request->enableCsrfValidation = false;
        Yii::$app->request->setHostInfo('https://admin.test');
        Yii::$app->set('urlManager', new \yii\web\UrlManager(['enablePrettyUrl' => true, 'showScriptName' => false, 'baseUrl' => '', 'scriptUrl' => '/index.php']));
        Yii::$app->set('user', new class {
            public $identity;
            public function __construct() { $this->identity = new class {
                public function getPublicKey() { return 2; }
                public function getId() { return 2; }
            }; }
        });
        foreach (self::paths() as $index => $path) {
            Yii::$app->request->setPathInfo(ltrim($path, '/'));
            Yii::$app->request->setQueryParams(['sitewidget_onboarding' => 19 + $index, 'sitewidget_step' => 0]);
            $controller = new class('manager/instructions', Yii::$app) extends ManagerController {
                public function behaviors(): array { return []; }
            };
            self::assertFalse($controller->beforeAction(new \yii\base\Action('index', $controller)));
            $url = Yii::$app->response->headers->get('Location');
            parse_str(parse_url($url, PHP_URL_QUERY), $query);
            self::assertSame('/manager', parse_url($url, PHP_URL_PATH));
            self::assertSame((string)(19 + $index), $query['sitewidget_onboarding']);
            self::assertSame($path, $query['onboardingPath']);
            self::assertSame('0', $query['sitewidget_step']);
        }
    }

    public function testCleanedProjectPageUrlStillOffersItsUniqueTourAfterReload(): void
    {
        foreach (self::paths() as $index => $path) {
            $launch = $this->launch($path, ['onboardingPath' => $path]);
            self::assertSame(19 + $index, $launch['id']);
            self::assertSame($path, $launch['path']);
        }
        self::assertNull($this->launch('/manager/params', ['onboardingPath' => '/manager/params', 'sitewidget_onboarding' => 'invalid']));
        Yii::$app->db->createCommand()->insert('sw_onboardings', ['id' => 99, 'public_key' => 2, 'title' => 'Another tour', 'is_active' => true])->execute();
        Yii::$app->db->createCommand()->insert('sw_onboarding_sections', ['onboarding_id' => 99, 'url' => '/manager/params', 'is_active' => true])->execute();
        self::assertNull($this->launch('/manager/params', ['onboardingPath' => '/manager/params']), 'Do not guess between multiple tours');
    }
}
