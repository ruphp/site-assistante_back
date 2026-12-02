<?php

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/vendor/yiisoft/yii2/Yii.php';

use app\Presentation\Http\Controller\ServiceController;
use yii\web\ForbiddenHttpException;
use yii\web\IdentityInterface;

final class ServiceTestIdentity implements IdentityInterface
{
    public function __construct(private int $id, private int $owner) {}
    public static function findIdentity($id) { return null; }
    public static function findIdentityByAccessToken($token, $type = null) { return null; }
    public function getId() { return $this->id; }
    public function getPublicKey(): int { return $this->owner; }
    public function getAuthKey() { return ''; }
    public function validateAuthKey($authKey) { return false; }
}

final class ServiceTestUser extends yii\web\User
{
    public bool $manager = false;
    public function can($permissionName, $params = [], $allowCaching = true)
    {
        return !$this->isGuest && $permissionName === 'manager' && $this->manager;
    }
}

$checks = 0;
foreach (['guest', 'operator', 'other-role', 'owner'] as $role) {
    foreach (['index', 'terms', 'details'] as $section) {
        $app = new yii\web\Application([
            'id' => 'service-access-test',
            'basePath' => dirname(__DIR__, 2),
            'viewPath' => dirname(__DIR__, 2) . '/src/Presentation/Http/View',
            'components' => [
                'request' => ['cookieValidationKey' => 'test-only', 'scriptFile' => __FILE__, 'scriptUrl' => '/index.php'],
                'user' => ['class' => ServiceTestUser::class, 'identityClass' => ServiceTestIdentity::class, 'enableSession' => false],
                'urlManager' => ['enablePrettyUrl' => true, 'showScriptName' => false],
            ],
        ]);
        $app->user->manager = in_array($role, ['owner', 'operator'], true);
        if ($role !== 'guest') {
            $app->user->setIdentity(new ServiceTestIdentity(123, $role === 'operator' ? 456 : 123));
        }
        $controller = new ServiceController('service', $app);
        $controller->layout = false;
        try {
            $html = $controller->runAction($section);
            if ($role !== 'owner' || !str_contains($html, '<h1')) {
                throw new RuntimeException('Unexpected service access result.');
            }
            if ($app->response->headers->get('Cache-Control') !== 'private, no-store') {
                throw new RuntimeException('Missing private cache policy.');
            }
            if (!str_contains($app->response->headers->get('X-Robots-Tag'), 'noindex')) {
                throw new RuntimeException('Missing indexing restriction.');
            }
        } catch (ForbiddenHttpException $exception) {
            if ($role === 'owner') {
                throw $exception;
            }
        }
        ++$checks;
        echo $role . '/' . $section . " OK\n";
        $app = null;
        Yii::$app = null;
    }
}
echo $checks . " service access checks passed\n";
