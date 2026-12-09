<?php

namespace app\Presentation\Http\Controller\manager;

use app\Infrastructure\YiiActiveRecord\Roles;
use app\Modules\Instructions\Infrastructure\YiiActiveRecord\InstructionArticleRecord;
use app\Modules\Onboarding\Domain\OnboardingPlanLimit;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingHintRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingHintRoleRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingHintUrlRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRoleRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSectionRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSelectorSessionRecord;
use app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface;
use app\Presentation\Http\Controller\ManagerController;
use Yii;
use yii\helpers\Url;
use yii\web\Response;

final class OnboardingController extends ManagerController
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        if (!$this->isOwnerUser()) {
            Yii::$app->response->redirect('/manager/support/conversations')->send();

            return false;
        }

        return true;
    }

    public function actionIndex(): Response|string
    {
        $ownerPublicKey = $this->activeProject->ownerPublicKey;
        $publicKey = $this->activeProject->publicKey;
        $limit = $this->limit($ownerPublicKey);
        if (!$limit->enabled) {
            return $this->render('locked', ['activeProject' => $this->activeProject]);
        }

        return $this->render('index', [
            'onboardings' => OnboardingRecord::find()->where(['public_key' => $publicKey])->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_DESC])->all(),
            'hintsCount' => OnboardingHintRecord::find()->where(['public_key' => $publicKey])->count(),
            'activeProject' => $this->activeProject,
        ]);
    }

    public function actionCreate(): Response|string
    {
        return $this->editOnboarding(null);
    }

    public function actionUpdate(int $id): Response|string
    {
        return $this->editOnboarding($id);
    }

    public function actionDelete(int $id): Response
    {
        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        OnboardingRecord::deleteAll(['id' => $id, 'public_key' => $publicKey]);
        Yii::$app->session->setFlash('success', 'Сценарий удален');

        return $this->redirect($this->projectUrl('/manager/onboarding', $projectId));
    }

    public function actionSections(int $onboardingId): Response|string
    {
        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        $onboarding = OnboardingRecord::findOne(['id' => $onboardingId, 'public_key' => $publicKey]);
        if (!$onboarding instanceof OnboardingRecord) {
            return $this->redirect($this->projectUrl('/manager/onboarding', $projectId));
        }

        if (Yii::$app->request->isPost) {
            $data = Yii::$app->request->post('OnboardingSection', []);
            $section = empty($data['id'])
                ? new OnboardingSectionRecord(['onboarding_id' => $onboarding->id])
                : OnboardingSectionRecord::findOne(['id' => (int)$data['id'], 'onboarding_id' => $onboarding->id]);
            if ($section instanceof OnboardingSectionRecord) {
                $section->title = trim((string)($data['title'] ?? 'Раздел'));
                $section->url = trim((string)($data['url'] ?? ''));
                $section->include_children = (bool)($data['include_children'] ?? false);
                $section->include_query = (bool)($data['include_query'] ?? false);
                $section->sort_order = (int)($data['sort_order'] ?? 100);
                $section->is_active = (bool)($data['is_active'] ?? false);
                $section->save();
            }

            return $this->redirect($this->projectUrl('/manager/onboarding/sections', $projectId, ['onboardingId' => $onboarding->id]));
        }

        $editSection = $this->editableSection($onboarding);

        return $this->render('sections', [
            'onboarding' => $onboarding,
            'sections' => OnboardingSectionRecord::find()->where(['onboarding_id' => $onboarding->id])->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'editSection' => $editSection,
            'sectionSteps' => $editSection->isNewRecord
                ? []
                : OnboardingStepRecord::find()->where(['section_id' => $editSection->id])->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'urlBindingsEnabled' => $this->limit($publicKey)->urlBindingsEnabled,
            'activeProject' => $this->activeProject,
        ]);
    }

    public function actionSectionDelete(int $id): Response
    {
        $projectId = $this->activeProject->id;
        $section = $this->sectionForProject($id);
        if ($section instanceof OnboardingSectionRecord) {
            $onboardingId = (int)$section->onboarding_id;
            $section->delete();

            return $this->redirect($this->projectUrl('/manager/onboarding/sections', $projectId, ['onboardingId' => $onboardingId]));
        }

        return $this->redirect($this->projectUrl('/manager/onboarding', $projectId));
    }

    public function actionSteps(int $sectionId): Response|string
    {
        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        $section = $this->sectionForProject($sectionId);
        if ($section === null) {
            return $this->redirect($this->projectUrl('/manager/onboarding', $projectId));
        }

        $invalidStep = null;
        if (Yii::$app->request->isPost) {
            $data = Yii::$app->request->post('OnboardingStep', []);
            $step = empty($data['id'])
                ? new OnboardingStepRecord(['section_id' => $section->id])
                : OnboardingStepRecord::findOne(['id' => (int)$data['id'], 'section_id' => $section->id]);
            if ($step instanceof OnboardingStepRecord) {
                $step->hint_id = empty($data['hint_id']) ? null : (int)$data['hint_id'];
                $step->text = (string)($data['text'] ?? '');
                $step->selector = trim((string)($data['selector'] ?? ''));
                $step->position = (int)($data['position'] ?? 2);
                $step->sort_order = (int)($data['sort_order'] ?? 100);
                $step->is_active = (bool)($data['is_active'] ?? false);
                $step->advance_on = (string)($data['advance_on'] ?? $step->advance_on ?? 'next');
                $step->completion_selector = trim((string)($data['completion_selector'] ?? ''));
                $step->completion_attribute = trim((string)($data['completion_attribute'] ?? ''));
                $step->completion_value = trim((string)($data['completion_value'] ?? ''));
                if (!$step->save()) {
                    $invalidStep = $step;
                }
            }

            if ($invalidStep === null) {
                return $this->redirect($this->projectUrl('/manager/onboarding/steps', $projectId, ['sectionId' => $section->id]));
            }
        }

        return $this->render('steps', [
            'onboarding' => OnboardingRecord::findOne($section->onboarding_id),
            'section' => $section,
            'steps' => OnboardingStepRecord::find()->where(['section_id' => $section->id])->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'editStep' => $invalidStep ?? $this->editableStep($section),
            'hints' => OnboardingHintRecord::find()->where(['public_key' => $publicKey])->orderBy(['title' => SORT_ASC])->all(),
            'activeProject' => $this->activeProject,
        ]);
    }

    public function actionStepDelete(int $id): Response
    {
        $projectId = $this->activeProject->id;
        $step = OnboardingStepRecord::findOne($id);
        if ($step instanceof OnboardingStepRecord && $this->sectionForProject((int)$step->section_id) !== null) {
            $sectionId = (int)$step->section_id;
            $step->delete();

            return $this->redirect($this->projectUrl('/manager/onboarding/steps', $projectId, ['sectionId' => $sectionId]));
        }

        return $this->redirect($this->projectUrl('/manager/onboarding', $projectId));
    }

    public function actionHints(): Response|string
    {
        $publicKey = $this->activeProject->publicKey;

        return $this->render('hints', [
            'hints' => OnboardingHintRecord::find()->where(['public_key' => $publicKey])->orderBy(['id' => SORT_DESC])->all(),
            'activeProject' => $this->activeProject,
        ]);
    }

    public function actionHintCreate(): Response|string
    {
        return $this->editHint(null);
    }

    public function actionHintUpdate(int $id): Response|string
    {
        return $this->editHint($id);
    }

    public function actionHintDelete(int $id): Response
    {
        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        OnboardingHintRecord::deleteAll(['id' => $id, 'public_key' => $publicKey]);

        return $this->redirect($this->projectUrl('/manager/onboarding/hints', $projectId));
    }

    public function actionSelectorSession(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $ownerPublicKey = $this->activeProject->ownerPublicKey;
        $publicKey = $this->activeProject->publicKey;
        $activeProject = $this->activeProject;
        $url = trim((string)Yii::$app->request->post('url', ''));
        if ($url === '') {
            $url = $activeProject->domain;
        }
        $url = $this->normalizeSiteUrl($url);
        if ($url === '') {
            return ['ok' => false, 'message' => 'Укажите URL страницы, на которой нужно выбрать элемент.'];
        }

        $record = new OnboardingSelectorSessionRecord([
            'token' => Yii::$app->security->generateRandomString(48),
            'owner_public_key' => $ownerPublicKey,
            'public_key' => $publicKey,
            'target' => trim((string)Yii::$app->request->post('target', 'hint')),
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', time() + 1800),
        ]);
        $record->save(false);

        return [
            'ok' => true,
            'token' => $record->token,
            'url' => $url . (strpos($url, '#') !== false ? '&' : '#') . 'sitewidget-selector=' . rawurlencode($record->token),
        ];
    }

    public function actionSelectorStatus(string $token): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $ownerPublicKey = $this->activeProject->ownerPublicKey;
        $publicKey = $this->activeProject->publicKey;
        $record = OnboardingSelectorSessionRecord::findOne([
            'token' => $token,
            'owner_public_key' => $ownerPublicKey,
            'public_key' => $publicKey,
        ]);
        if (!$record instanceof OnboardingSelectorSessionRecord) {
            return ['ok' => false, 'message' => 'Сессия выбора не найдена.'];
        }

        return [
            'ok' => true,
            'selected' => trim((string)$record->selector) !== '',
            'selector' => (string)$record->selector,
            'element' => trim((string)$record->element_text) !== '' ? (string)$record->element_text : (string)$record->element_tag,
            'pageUrl' => (string)$record->page_url,
        ];
    }

    private function editOnboarding(?int $id): Response|string
    {
        $ownerPublicKey = $this->activeProject->ownerPublicKey;
        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        $limit = $this->limit($ownerPublicKey);
        $onboarding = $id === null
            ? new OnboardingRecord(['public_key' => $publicKey, 'is_active' => true, 'auto_start' => true, 'sort_order' => 100])
            : OnboardingRecord::findOne(['id' => $id, 'public_key' => $publicKey]);
        if (!$onboarding instanceof OnboardingRecord) {
            return $this->redirect($this->projectUrl('/manager/onboarding', $projectId));
        }

        if (Yii::$app->request->isPost) {
            $data = Yii::$app->request->post('Onboarding', []);
            $onboarding->public_key = $publicKey;
            $onboarding->title = trim((string)($data['title'] ?? ''));
            $onboarding->timeout = (int)($data['timeout'] ?? 0);
            $onboarding->type = (int)($data['type'] ?? 0);
            $onboarding->is_blur = (bool)($data['is_blur'] ?? false);
            $onboarding->auto_start = (bool)($data['auto_start'] ?? false);
            $onboarding->is_active = (bool)($data['is_active'] ?? false);
            $onboarding->sort_order = (int)($data['sort_order'] ?? 100);
            $onboarding->interaction_mode = (string)($data['interaction_mode'] ?? $onboarding->interaction_mode ?? 'informational');
            $onboarding->requires_before_step = (bool)($data['requires_before_step'] ?? $onboarding->getAttribute('requires_before_step') ?? false);
            $onboarding->invitation_enabled = $onboarding->interaction_mode !== 'interactive' && (bool)($data['invitation_enabled'] ?? $onboarding->getAttribute('invitation_enabled') ?? false);
            $onboarding->invitation_text = trim((string)($data['invitation_text'] ?? $onboarding->getAttribute('invitation_text') ?? ''));
            if ($onboarding->save()) {
                $this->clientActivityCreationSucceeded = $id === null;
                if ($limit->rolesEnabled) {
                    $this->saveRoles((int)$onboarding->id, Yii::$app->request->post('role_ids', []), true);
                }
                return $this->redirect($this->projectUrl('/manager/onboarding', $projectId));
            }
        }

        return $this->render('form', [
            'onboarding' => $onboarding,
            'structure' => $onboarding->isNewRecord ? [] : $this->structureData([$onboarding]),
            'roles' => $limit->rolesEnabled ? Roles::find()->where(['public_key' => $publicKey])->orderBy(['name' => SORT_ASC])->all() : [],
            'selectedRoleIds' => !$limit->rolesEnabled || $onboarding->isNewRecord ? [] : OnboardingRoleRecord::find()->where(['onboarding_id' => $onboarding->id])->select('role_id')->column(),
            'activeProject' => $this->activeProject,
        ]);
    }

    /**
     * @param OnboardingRecord[] $onboardings
     */
    private function structureData(array $onboardings): array
    {
        $onboardingIds = array_values(array_filter(array_map(static fn(OnboardingRecord $record): int => (int)$record->id, $onboardings)));
        if ($onboardingIds === []) {
            return [];
        }

        $sections = OnboardingSectionRecord::find()
            ->where(['onboarding_id' => $onboardingIds])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
        $sectionIds = array_values(array_filter(array_map(static fn(OnboardingSectionRecord $record): int => (int)$record->id, $sections)));
        $steps = $sectionIds === []
            ? []
            : OnboardingStepRecord::find()
                ->where(['section_id' => $sectionIds])
                ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                ->all();

        $sectionsByOnboarding = [];
        foreach ($sections as $section) {
            $sectionsByOnboarding[(int)$section->onboarding_id][] = $section;
        }

        $stepsBySection = [];
        foreach ($steps as $step) {
            $stepsBySection[(int)$step->section_id][] = $step;
        }

        return [
            'sectionsByOnboarding' => $sectionsByOnboarding,
            'stepsBySection' => $stepsBySection,
        ];
    }

    private function editHint(?int $id): Response|string
    {
        $ownerPublicKey = $this->activeProject->ownerPublicKey;
        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        $limit = $this->limit($ownerPublicKey);
        $hint = $id === null
            ? new OnboardingHintRecord([
                'public_key' => $publicKey,
                'is_active' => true,
                'standalone_enabled' => false,
                'position' => 2,
                'theme' => 'light',
                'trigger_type' => 'hover',
                'icon_color' => '#FBBF24',
                'background_color' => '#FAFAFF',
            ])
            : OnboardingHintRecord::findOne(['id' => $id, 'public_key' => $publicKey]);
        if (!$hint instanceof OnboardingHintRecord) {
            return $this->redirect($this->projectUrl('/manager/onboarding/hints', $projectId));
        }

        if (Yii::$app->request->isPost) {
            $data = Yii::$app->request->post('OnboardingHint', []);
            $hint->public_key = $publicKey;
            $hint->title = trim((string)($data['title'] ?? ''));
            $hint->content = str_replace(["\r\n", "\r"], "\n", (string)($data['content'] ?? ''));
            $hint->selector = trim((string)($data['selector'] ?? ''));
            $hint->position = (int)($data['position'] ?? 2);
            $hint->type_bind = (bool)($data['type_bind'] ?? false);
            $hint->standalone_enabled = (bool)($data['standalone_enabled'] ?? false);
            $hint->theme = in_array(($data['theme'] ?? 'light'), ['light', 'dark'], true) ? $data['theme'] : 'light';
            $hint->trigger_type = in_array(($data['trigger_type'] ?? 'hover'), ['hover', 'click'], true) ? $data['trigger_type'] : 'hover';
            $hint->icon_type = in_array(($data['icon_type'] ?? 'question'), ['question', 'exclamation', 'none'], true) ? $data['icon_type'] : 'question';
            $hint->hide_after_view = (bool)($data['hide_after_view'] ?? false);
            $hint->button_label = trim((string)($data['button_label'] ?? ''));
            $hint->button_url = trim((string)($data['button_url'] ?? ''));
            $hint->button_instruction_id = empty($data['button_instruction_id']) ? null : (int)$data['button_instruction_id'];
            $hint->icon_color = $hint->theme === 'dark' ? '#2B245C' : '#FBBF24';
            $hint->background_color = $hint->theme === 'dark' ? '#2B245C' : '#FAFAFF';
            $hint->is_active = (bool)($data['is_active'] ?? false);
            $hint->left_offset = (int)($data['left_offset'] ?? 0);
            $hint->top_offset = (int)($data['top_offset'] ?? 0);
            if ($hint->save()) {
                $this->clientActivityCreationSucceeded = $id === null;
                if ($limit->rolesEnabled) {
                    $this->saveRoles((int)$hint->id, Yii::$app->request->post('role_ids', []), false);
                }
                $this->saveHintUrls($publicKey, $hint, $data);
            }

            return $this->redirect($this->projectUrl('/manager/onboarding/hints', $projectId));
        }

        return $this->render('hint-form', [
            'hint' => $hint,
            'roles' => $limit->rolesEnabled ? Roles::find()->where(['public_key' => $publicKey])->orderBy(['name' => SORT_ASC])->all() : [],
            'selectedRoleIds' => !$limit->rolesEnabled || $hint->isNewRecord ? [] : OnboardingHintRoleRecord::find()->where(['hint_id' => $hint->id])->select('role_id')->column(),
            'hintUrls' => $hint->isNewRecord ? [] : OnboardingHintUrlRecord::find()->where(['hint_id' => $hint->id])->all(),
            'urlBindingsEnabled' => $limit->urlBindingsEnabled,
            'instructions' => InstructionArticleRecord::find()
                ->where(['public_key' => $publicKey, 'is_active' => true, 'admin_blocked' => false])
                ->orderBy(['title' => SORT_ASC])
                ->all(),
            'activeProject' => $this->activeProject,
        ]);
    }

    private function sectionForProject(int $id): ?OnboardingSectionRecord
    {
        $scenarioIds = OnboardingRecord::find()->select('id')->where(['public_key' => $this->activeProject->publicKey]);

        return OnboardingSectionRecord::findOne(['id' => $id, 'onboarding_id' => $scenarioIds]);
    }

    private function editableSection(OnboardingRecord $onboarding): OnboardingSectionRecord
    {
        $editId = (int)Yii::$app->request->get('editId', 0);
        if ($editId > 0) {
            $section = OnboardingSectionRecord::findOne(['id' => $editId, 'onboarding_id' => $onboarding->id]);
            if ($section instanceof OnboardingSectionRecord) {
                return $section;
            }
        }

        return new OnboardingSectionRecord([
            'onboarding_id' => $onboarding->id,
            'title' => '',
            'url' => '',
            'sort_order' => 100,
            'is_active' => true,
        ]);
    }

    private function editableStep(OnboardingSectionRecord $section): OnboardingStepRecord
    {
        $editId = (int)Yii::$app->request->get('editId', 0);
        if ($editId > 0) {
            $step = OnboardingStepRecord::findOne(['id' => $editId, 'section_id' => $section->id]);
            if ($step instanceof OnboardingStepRecord) {
                return $step;
            }
        }

        return new OnboardingStepRecord([
            'section_id' => $section->id,
            'position' => 2,
            'sort_order' => 100,
            'is_active' => true,
        ]);
    }

    private function saveRoles(int $sourceId, array $roleIds, bool $onboarding): void
    {
        $class = $onboarding ? OnboardingRoleRecord::class : OnboardingHintRoleRecord::class;
        $field = $onboarding ? 'onboarding_id' : 'hint_id';
        $class::deleteAll([$field => $sourceId]);
        foreach (array_unique(array_map('intval', $roleIds)) as $roleId) {
            if ($roleId > 0) {
                (new $class([$field => $sourceId, 'role_id' => $roleId]))->save(false);
            }
        }
    }

    private function saveHintUrls(int $publicKey, OnboardingHintRecord $hint, array $data): void
    {
        if (!$this->limit($publicKey)->urlBindingsEnabled) {
            return;
        }

        OnboardingHintUrlRecord::deleteAll(['hint_id' => $hint->id]);
        foreach (preg_split('/\r\n|\r|\n/', (string)($data['urls'] ?? '')) ?: [] as $rawUrl) {
            $rawUrl = trim($rawUrl);
            if ($rawUrl === '') {
                continue;
            }
            [$url, $children, $query] = array_pad(array_map('trim', explode('|', $rawUrl)), 3, '');
            (new OnboardingHintUrlRecord([
                'hint_id' => $hint->id,
                'public_key' => $publicKey,
                'url' => $url,
                'include_children' => in_array($children, ['1', 'yes', 'true', 'children'], true),
                'include_query' => in_array($query, ['1', 'yes', 'true', 'query'], true),
            ]))->save(false);
        }
    }

    private function limit(int $publicKey): OnboardingPlanLimit
    {
        return OnboardingPlanLimit::forPlan(Yii::$container->get(SupportSettingsRepositoryInterface::class)->getForClient($publicKey)->plan);
    }

    private function isOwnerUser(): bool
    {
        return !Yii::$app->user->isGuest && (int)Yii::$app->user->id === (int)Yii::$app->user->identity->getPublicKey();
    }

    private function projectUrl(string $path, ?int $projectId, array $extra = []): string
    {
        $params = [$path] + $extra;
        if ($projectId !== null) {
            $params['projectId'] = $projectId;
        }

        return Url::to($params);
    }

    private function normalizeSiteUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (!preg_match('~^https?://~i', $url)) {
            $url = 'https://' . $url;
        }

        return $url;
    }
}
