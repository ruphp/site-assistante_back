<?php

ob_start();
require __DIR__ . '/onboarding-admin-view.php';
$form = json_decode(ob_get_clean(), true, flags: JSON_THROW_ON_ERROR);

class WorkspaceIdentity implements yii\web\IdentityInterface
{
    public string $email = 'owner@example.test';
    public string $name = 'Александр';
    public function __construct(public int $id) {}
    public static function findIdentity($id) { return null; }
    public static function findIdentityByAccessToken($token, $type = null) { return null; }
    public function getId() { return $this->id; }
    public function getAuthKey() { return ''; }
    public function validateAuthKey($authKey) { return false; }
    public function getPublicKey() { return 77; }
}

$_ENV['ISADMINSCRIPT'] = false;
Yii::$app->assetManager->bundles = array_fill_keys([
    app\Presentation\Yii\Asset\AppAsset::class,
    app\Presentation\Yii\Asset\CodemirrorAsset::class,
    ruwmapps\yii2_uikit3\UikitAsset::class,
    yii\web\JqueryAsset::class,
    yii\web\YiiAsset::class,
    yii\bootstrap\BootstrapAsset::class,
    yii\bootstrap\BootstrapPluginAsset::class,
], false);
Yii::$app->urlManager->enablePrettyUrl = true;
Yii::$app->urlManager->showScriptName = false;
Yii::$app->set('user', ['class' => yii\web\User::class, 'identityClass' => WorkspaceIdentity::class, 'enableSession' => false, 'accessChecker' => new class implements yii\rbac\CheckAccessInterface {
    public function checkAccess($userId, $permissionName, $params = []) { return ($userId === 77 && $permissionName === 'manager') || ($userId === 99 && $permissionName === 'admin'); }
}]);
Yii::$app->user->setIdentity(new WorkspaceIdentity(77));
$controller = new app\Presentation\Http\Controller\ManagerController('manager', Yii::$app);
Yii::$app->controller = $controller;
$view = Yii::$app->view;
$projects = [$activeProject, new app\Application\Panel\Dto\ClientProjectView(2, 78, 77, 'Магазин с очень длинным названием', 'second.example.test')];
$view->params['projectMenuProjects'] = $projects;
$render = static function (string $route, string $content, bool $project = true) use ($view, $controller, $activeProject, $form): string {
    $view->clear();
    if (str_starts_with($route, 'manager/onboarding')) $view->registerCss(strip_tags($form['css']));
    if (str_ends_with($route, 'onboarding/create')) $view->registerJs($form['js']);
    $renderController = str_starts_with($route, 'service/') ? new app\Presentation\Http\Controller\ServiceController('service', Yii::$app) : $controller;
    Yii::$app->controller = $renderController;
    $renderController->action = new yii\base\Action(substr($route, strpos($route, '/') + 1), $renderController);
    Yii::$app->request->setPathInfo($route);
    Yii::$app->request->setUrl('/' . $route . '?projectId=1');
    $view->params['activeProject'] = $project ? $activeProject : null;
    return $view->renderFile(dirname(__DIR__) . '/src/Presentation/Http/View/layouts/smartius.php', compact('content'), $renderController);
};
$fixtures = [];
$fixtures['form'] = $render('manager/onboarding/create', $form['html']);
$onboardings = [
    new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord(['id' => 1001, 'title' => 'Первые шаги нового пользователя', 'is_active' => true, 'timeout' => 0, 'sort_order' => 1]),
    new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord(['id' => 1002, 'title' => 'Знакомство с рабочим кабинетом', 'is_active' => false, 'timeout' => 500, 'sort_order' => 2]),
];
$fixtures['list'] = $render('manager/onboarding', $view->renderFile(dirname(__DIR__) . '/src/Presentation/Http/View/manager/onboarding/index.php', ['onboardings' => $onboardings, 'hintsCount' => 5, 'activeProject' => $activeProject, 'projects' => $projects]));
$instructions = $view->renderFile(dirname(__DIR__) . '/src/Presentation/Http/View/manager/instructions/index.php', [
    'articles' => [], 'categories' => [], 'projects' => $projects, 'activeProject' => $activeProject,
    'totalViews' => 0, 'totalLikes' => 0, 'totalComments' => 0, 'storageBytes' => 0, 'storageLimitBytes' => 10000000,
]);
$fixtures['instructions'] = $render('manager/instructions', $instructions);
$surveys = $view->renderFile(dirname(__DIR__) . '/src/Presentation/Http/View/manager/surveys/index.php', [
    'surveys' => [], 'projects' => $projects, 'activeProject' => $activeProject, 'activeCount' => 0, 'completedCount' => 0, 'delayedCount' => 0,
]);
$fixtures['surveys'] = $render('manager/surveys', $surveys);
$fixtures['projects'] = $render('manager', $view->renderFile(dirname(__DIR__) . '/src/Presentation/Http/View/manager/panel/index.php', ['projects' => $projects, 'isOwner' => true]), false);
foreach (['index', 'terms', 'details'] as $section) {
    $serviceContent = $view->renderFile(dirname(__DIR__) . '/src/Presentation/Http/View/service/page.php', [
        'section' => $section,
        'provider' => ['provider_name' => 'QA', 'tax_status' => 'QA', 'provider_inn' => '000000000000', 'email' => 'qa@example.test'],
    ]);
    $fixtures['service-' . $section] = $render('service/' . $section, $serviceContent, false);
}
Yii::$app->user->setIdentity(new WorkspaceIdentity(88));
$view->params['projectMenuProjects'] = [$activeProject];
$fixtures['operator'] = $render('manager/support/conversations', '<h1>Диалоги</h1>');
$fixtures['operator-projects'] = $render('manager', '<h1>Мои проекты</h1>', false);
Yii::$app->set('authManager', new class extends yii\rbac\PhpManager {
    public function getAssignments($userId) { return $userId === 99 ? ['admin' => new yii\rbac\Assignment(['roleName' => 'admin', 'userId' => 99])] : []; }
});
Yii::$app->user->setIdentity(new WorkspaceIdentity(99));
$fixtures['admin-service'] = $render('service/index', '<h1>Услуги и оплата</h1>', false);
if (!str_contains($fixtures['admin-service'], 'credit-card') || !str_contains($fixtures['admin-service'], 'aria-current="page"')) throw new RuntimeException('Admin service navigation missing');
Yii::$app->user->setIdentity(null);
$fixtures['public'] = $render('site/index', '<h1>SiteWidget</h1>', false);
foreach ($fixtures as $name => $html) {
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html); $xpath = new DOMXPath($dom);
    $sidebarCount = $xpath->query('//aside[contains(@class,"sw-admin-sidebar")]')->length;
    if ($sidebarCount !== ($name === 'public' ? 0 : 1)) throw new RuntimeException('Workspace scope mismatch: ' . $name);
    if (str_starts_with($name, 'operator') && (str_contains($html, 'Быстрые обращения') || str_contains($html, 'Услуги и оплата') || str_contains($html, 'Создать проект') || str_contains($html, 'second.example.test'))) throw new RuntimeException('Owner menu leaked to operator');
    if ($name !== 'public' && !str_contains($html, 'admin.css?v=20261208-sidebar-account')) throw new RuntimeException('Missing workspace asset');
    if ($name !== 'public' && str_contains($html, 'sw-header__account-projects')) throw new RuntimeException('Projects still duplicated in account dropdown');
    if ($name === 'public' && str_contains($html, 'admin.css')) throw new RuntimeException('Admin asset leaked to public layout');
}
echo json_encode($fixtures, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
