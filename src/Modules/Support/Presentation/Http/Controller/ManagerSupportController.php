<?php

namespace app\Modules\Support\Presentation\Http\Controller;

use app\Modules\Instructions\Infrastructure\YiiActiveRecord\InstructionArticleRecord;
use app\Modules\Support\Application\Contract\SupportRealtimeTokenIssuerInterface;
use app\Modules\Support\Application\Service\SupportOperatorProjectAccessService;
use app\Modules\Support\Application\SupportSettingsSection;
use app\Modules\Support\Application\UseCase\ManageSupportEntryPointsUseCase;
use app\Modules\Support\Application\UseCase\ManageSupportSettingsUseCase;
use app\Modules\Support\Application\UseCase\OperatorSupportUseCase;
use app\Modules\Support\Domain\SupportEntryPoint;
use app\Modules\Support\Infrastructure\YiiSupportConversationRepository;
use app\Presentation\Http\Controller\ManagerController;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class ManagerSupportController extends ManagerController
{
    public function __construct(
        $id,
        $module,
        private readonly ManageSupportSettingsUseCase $settings,
        private readonly ManageSupportEntryPointsUseCase $entryPoints,
        private readonly OperatorSupportUseCase $operatorSupport,
        private readonly SupportRealtimeTokenIssuerInterface $realtimeTokenIssuer,
        private readonly SupportOperatorProjectAccessService $projectAccess,
        private readonly YiiSupportConversationRepository $supportConversations,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    public function actionIndex(): Response|string
    {
        if (!$this->isOwner()) {
            return $this->redirect(['/manager/support/conversations'] + $this->conversationProjectParam());
        }

        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;

        $sectionName = Yii::$app->request->get('section');
        $section = is_string($sectionName) ? SupportSettingsSection::tryFrom($sectionName) : null;
        if ($sectionName !== null && ($section === null || $section === SupportSettingsSection::Branding)) {
            throw new NotFoundHttpException('Раздел настроек не найден.');
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            if (isset($post['SupportEntryPoint']) && ($section === null || $section === SupportSettingsSection::AutoOpen)) {
                return $this->saveManagerQuestion($publicKey, $projectId, $post);
            }
            if (isset($post['SupportSettings']) && $this->settings->saveFromPost($publicKey, $post, $section)) {
                Yii::$app->session->setFlash('success', 'Настройки онлайн-поддержки сохранены');
                return $this->redirect(['/manager/support', 'projectId' => $projectId, 'section' => $section?->value]);
            }

            Yii::$app->session->setFlash('error', 'Не удалось сохранить настройки онлайн-поддержки');
        }

        $section ??= SupportSettingsSection::Messages;

        return $this->render(
            '@app/src/Modules/Support/Presentation/Http/View/manager/settings',
            $this->settings->viewData($publicKey, (string)Yii::$app->user->identity->email)->toArray()
            + [
                'managerQuestions' => $section === SupportSettingsSection::AutoOpen ? $this->entryPoints->viewData($publicKey)['managerQuestions'] : [],
                'activeProject' => $this->activeProject,
                'section' => $section,
            ],
        );
    }

    public function actionConversations(): Response|string
    {
        $status = Yii::$app->request->get('status', 'open');
        $this->closeExpiredSupportConversations();

        return $this->render('@app/src/Modules/Support/Presentation/Http/View/manager/conversations', [
            'conversations' => $this->operatorSupport
                ->listConversationsForPublicKeys($this->projectPublicKeysForCurrentUser(), $status)
                ->toArray()['conversations'],
            'status' => $status,
        ]);
    }

    public function actionEntryPoints(): Response|string
    {
        if (!$this->isOwner()) {
            return $this->redirect(['/manager/support/conversations'] + $this->conversationProjectParam());
        }

        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            if (($post['SupportEntryPoint']['responseType'] ?? null) === SupportEntryPoint::RESPONSE_MANAGER_QUESTION) {
                return $this->saveManagerQuestion($publicKey, $projectId, $post);
            }
            try {
                if ($this->entryPoints->saveFromPost($publicKey, $post)) {
                    Yii::$app->session->setFlash('success', 'Кнопка быстрого обращения сохранена');
                    return $this->redirect($this->projectUrl('/manager/support/entry-points', $projectId));
                }

                Yii::$app->session->setFlash('error', 'Не удалось сохранить кнопку быстрого обращения');
            } catch (\Throwable $exception) {
                Yii::$app->session->setFlash('error', $exception->getMessage());
            }
        }

        return $this->render(
            '@app/src/Modules/Support/Presentation/Http/View/manager/entry-points',
            $this->entryPoints->viewData($publicKey)
            + ['instructions' => InstructionArticleRecord::find()
                ->where(['public_key' => $publicKey, 'is_active' => true, 'admin_blocked' => false])
                ->orderBy(['title' => SORT_ASC])
                ->all()]
            + ['activeProject' => $this->activeProject],
        );
    }

    private function saveManagerQuestion(int $publicKey, ?int $projectId, array $post): Response
    {
        $data = is_array($post['SupportEntryPoint'] ?? null) ? $post['SupportEntryPoint'] : [];
        $data['responseType'] = SupportEntryPoint::RESPONSE_MANAGER_QUESTION;
        try {
            $delete = ($data['delete'] ?? null) === '1';
            $saved = $delete
                ? $this->entryPoints->deleteManagerQuestion($publicKey, (int)($data['id'] ?? 0))
                : $this->entryPoints->saveFromPost($publicKey, ['SupportEntryPoint' => $data]);
            if ($saved) {
                Yii::$app->session->setFlash('success', $delete ? 'Вопрос удалён' : 'Вопрос от менеджера сохранён');
            } else {
                Yii::$app->session->setFlash('error', 'Не удалось сохранить вопрос от менеджера');
            }
        } catch (\InvalidArgumentException | \DomainException $exception) {
            Yii::$app->session->setFlash('error', $exception->getMessage());
        } catch (\yii\db\IntegrityException $exception) {
            if (!str_contains($exception->getMessage(), 'Overlapping manager question paths')) throw $exception;
            Yii::$app->session->setFlash('error', 'Для этих страниц уже настроен другой вопрос.');
        }

        return $this->redirect([
            '/manager/support',
            'projectId' => $projectId,
            'section' => SupportSettingsSection::AutoOpen->value,
            '#' => 'manager-question',
        ]);
    }

    public function actionEntryPointDelete(): Response
    {
        if (!$this->isOwner()) {
            return $this->redirect(['/manager/support/conversations'] + $this->conversationProjectParam());
        }

        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        $id = (int)Yii::$app->request->post('id', Yii::$app->request->get('id'));

        if ($id > 0 && $this->entryPoints->delete($publicKey, $id)) {
            Yii::$app->session->setFlash('success', 'Кнопка быстрого обращения удалена');
        } else {
            Yii::$app->session->setFlash('error', 'Не удалось удалить кнопку быстрого обращения');
        }

        return $this->redirect($this->projectUrl('/manager/support/entry-points', $projectId));
    }

    public function actionConversation(): Response|string
    {
        $conversationId = (int)Yii::$app->request->get('id');

        if ($conversationId <= 0) {
            Yii::$app->session->setFlash('error', 'Диалог не найден');
            return $this->redirect(['/manager/support/conversations'] + $this->conversationProjectParam());
        }

        return $this->render('@app/src/Modules/Support/Presentation/Http/View/manager/conversation', [
            'conversationId' => $conversationId,
            'conversation' => $this->operatorSupport
                ->conversationForPublicKeys($this->projectPublicKeysForCurrentUser(), $conversationId)
                ->toArray()['conversation'],
            'messages' => $this->operatorSupport
                ->listMessagesForPublicKeys($this->projectPublicKeysForCurrentUser(), $conversationId)
                ->toArray()['messages'],
        ]);
    }

    public function actionReply(): Response
    {
        $conversationId = (int)Yii::$app->request->post('conversation_id');
        $body = (string)Yii::$app->request->post('body', '');
        $operatorId = (int)Yii::$app->user->id;

        try {
            $this->operatorSupport->replyForPublicKeys(
                $this->projectPublicKeysForCurrentUser(),
                $conversationId,
                $operatorId,
                $body,
            );
            Yii::$app->session->setFlash('success', 'Ответ отправлен');
        } catch (\Throwable $exception) {
            Yii::$app->session->setFlash('error', 'Не удалось отправить ответ');
        }

        return $this->redirect(['/manager/support/conversation', 'id' => $conversationId] + $this->conversationProjectParam());
    }

    public function actionConversationClose(): Response
    {
        if (!$this->isOwner()) {
            Yii::$app->session->setFlash('error', 'Закрывать диалог может только владелец аккаунта');
            return $this->redirect(['/manager/support/conversations'] + $this->conversationProjectParam());
        }

        $conversationId = (int)Yii::$app->request->post('id', Yii::$app->request->get('id'));

        if ($conversationId > 0) {
            try {
                $conversation = $this->operatorSupport->conversationForPublicKeys($this->projectPublicKeysForCurrentUser(), $conversationId);
                $this->operatorSupport->closeConversation($conversation->conversation->publicKey, $conversationId);
                Yii::$app->session->setFlash('success', 'Диалог отправлен в архив');
            } catch (\Throwable $exception) {
                Yii::$app->session->setFlash('error', 'Не удалось отправить диалог в архив');
            }
        }

        return $this->redirect(['/manager/support/conversation', 'id' => $conversationId] + $this->conversationProjectParam());
    }

    public function actionConversationDelete(): Response
    {
        if (!$this->isOwner()) {
            Yii::$app->session->setFlash('error', 'Удалять диалог может только владелец аккаунта');
            return $this->redirect(['/manager/support/conversations'] + $this->conversationProjectParam());
        }

        $conversationId = (int)Yii::$app->request->post('id', Yii::$app->request->get('id'));

        if ($conversationId > 0) {
            try {
                $conversation = $this->operatorSupport->conversationForPublicKeys($this->projectPublicKeysForCurrentUser(), $conversationId);
                $this->operatorSupport->deleteConversation($conversation->conversation->publicKey, $conversationId);
                Yii::$app->session->setFlash('success', 'Диалог удалён');
            } catch (\Throwable $exception) {
                Yii::$app->session->setFlash('error', 'Не удалось удалить диалог');
            }
        }

        return $this->redirect(['/manager/support/conversations'] + $this->conversationProjectParam());
    }

    public function actionWsToken(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $publicKey = (int)Yii::$app->user->identity->getPublicKey();

        return [
            'token' => $this->realtimeTokenIssuer->issueManagerToken($publicKey),
            'publicKey' => $publicKey,
            'wsUrl' => $_ENV['DOMAINWSWIDGET'] ?? '',
        ];
    }

    private function projectUrl(string $path, ?int $projectId): string
    {
        return $projectId === null ? $path : $path . '?projectId=' . $projectId;
    }

    private function isOwner(): bool
    {
        return (int)Yii::$app->user->identity->getId() === (int)Yii::$app->user->identity->getPublicKey();
    }

    private function conversationProjectParam(): array
    {
        return $this->activeProject === null ? [] : ['projectId' => $this->activeProject->id];
    }

    private function projectPublicKeysForCurrentUser(): array
    {
        if ($this->activeProject !== null) {
            return [$this->activeProject->publicKey];
        }
        return $this->projectAccess->publicKeysForOperator(
            (int)Yii::$app->user->identity->getPublicKey(),
            (int)Yii::$app->user->identity->getId(),
        );
    }

    private function closeExpiredSupportConversations(): void
    {
        $seenTimeoutMinutes = (int)($_ENV['SUPPORT_AUTO_CLOSE_AFTER_OPERATOR_SEEN_MINUTES'] ?? 30);
        $replyTimeoutMinutes = (int)($_ENV['SUPPORT_AUTO_CLOSE_AFTER_OPERATOR_REPLY_MINUTES'] ?? $seenTimeoutMinutes);

        $this->supportConversations->closeExpiredAfterOperatorSeen(max(60, $seenTimeoutMinutes * 60));
        $this->supportConversations->closeExpiredAfterOperatorReply(max(60, $replyTimeoutMinutes * 60));
    }
}
