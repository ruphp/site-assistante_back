<?php
ob_start();
require __DIR__ . '/admin-workspace-view.php';
$workspace = json_decode(ob_get_clean(), true, flags: JSON_THROW_ON_ERROR);
$_ENV['PK_WIDGET'] = '2';
Yii::$app->user->setIdentity(new WorkspaceIdentity(77));
Yii::$app->request->setHostInfo('https://admin.test');
Yii::$app->db->createCommand()->createTable('sw_onboarding_sections', ['id' => 'pk', 'onboarding_id' => 'integer', 'url' => 'text', 'is_active' => 'boolean'])->execute();
$plan = json_decode(file_get_contents(dirname(__DIR__) . '/resources/onboarding/admin-section-tours.json'), true, flags: JSON_THROW_ON_ERROR);
$result = [];
foreach ($plan as $index => $item) {
    $id = 19 + $index;
    Yii::$app->db->createCommand()->insert('sw_onboardings', ['id' => $id, 'public_key' => 2, 'title' => $item['title'], 'is_active' => true])->execute();
    Yii::$app->db->createCommand()->insert('sw_onboarding_sections', ['onboarding_id' => $id, 'url' => $item['url'], 'is_active' => true])->execute();
    Yii::$app->request->setPathInfo(ltrim($item['url'], '/'));
    Yii::$app->request->setQueryParams(['sitewidget_onboarding' => $id, 'sitewidget_step' => 0]);
    $controller = new class('manager/instructions', Yii::$app) extends app\Presentation\Http\Controller\ManagerController {
        public function behaviors(): array { return []; }
        public function launch($path): ?array { return $this->adminOnboardingLaunch($path); }
    };
    $controller->beforeAction(new yii\base\Action('index', $controller));
    $redirect = Yii::$app->response->headers->get('Location');
    Yii::$app->request->setQueryParams(['onboardingPath' => $item['url']]);
    $tourLaunch = $controller->launch($item['url']);
    if ($tourLaunch === null) throw new RuntimeException('Cleaned URL lost the launch');
    $content = $view->renderFile(dirname(__DIR__) . '/src/Presentation/Http/View/manager/panel/index.php', ['projects' => $projects, 'isOwner' => true, 'tourLaunch' => $tourLaunch]);
    $html = preg_replace('~<div class="uk-container uk-margin">.*?</main>~s', $content . '</main>', $workspace['projects']);
    if (!str_contains($html, 'Продолжить тур')) throw new RuntimeException('Continuation link absent');
    $result[$item['url']] = ['redirect' => $redirect, 'html' => $html];
}
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
