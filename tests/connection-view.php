<?php
ob_start(); require __DIR__ . '/onboarding-admin-view.php'; ob_end_clean();
$params = new class(['domain'=>'example.test','timeout'=>0,'is_uuid'=>false]) extends yii\base\DynamicModel {
    public function formName() { return 'Params'; }
};
$moduleAccess = new class { public function allows($module) { return false; } };
$code = app\Infrastructure\YiiActiveRecord\Params::getCode(77, 'https://widget.test', 'https://widget.test/static', 'https://widget.test/custom');
$html = $view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/manager/panel/settings.php', compact('params','moduleAccess','code','activeProject'));
$dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html); $xpath = new DOMXPath($dom);
foreach (['params-timeout','params-is_uuid','connection-code-content'] as $id) {
    if ($xpath->query('//*[@id="'.$id.'"]')->length !== 1) throw new RuntimeException('Missing field '.$id);
    if ($xpath->query('//*[@id="'.$id.'"]/ancestor::details')->length) throw new RuntimeException('Connection field hidden');
}
if ($xpath->query('//h3[contains(text(),"Передача данных посетителя")]/ancestor::details')->length || !str_contains($html,'Передача данных посетителя')) throw new RuntimeException('Profile explanation hidden');
if ($xpath->query('//*[@data-connection-copy]')->length !== 1) throw new RuntimeException('Copy action missing');
if (str_contains($html,'Дополнительные параметры') || str_contains($html,'Основной домен и www указываются отдельно')) throw new RuntimeException('Old disclosure/copy retained');
$plan = json_decode(file_get_contents(dirname(__DIR__).'/resources/onboarding/admin-section-tours.json'),true,flags:JSON_THROW_ON_ERROR);
if ($plan[5]['steps'][2][0] !== '[data-connection-copy]') throw new RuntimeException('Tour points at a heading instead of copy action');
echo 'PASS visible connection controls/profile explanation, concise hint, copy action tour target';
