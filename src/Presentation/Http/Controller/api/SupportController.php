<?php

namespace app\Presentation\Http\Controller\api;

use app\Application\Assistant\Exception\AssistantContextNotFoundException;
use app\Modules\Support\Application\Dto\GetSupportWidgetStateRequest;
use app\Modules\Support\Application\Dto\CloseSupportConversationRequest;
use app\Modules\Support\Application\Dto\ListSupportMessagesRequest;
use app\Modules\Support\Application\Dto\SendSupportMessageRequest;
use app\Modules\Support\Application\Dto\StartSupportConversationRequest;
use app\Modules\Support\Application\Dto\SupportVisitorContext;
use app\Modules\Support\Application\Exception\SupportAccessDeniedException;
use app\Modules\Support\Application\Exception\SupportConversationNotFoundException;
use app\Modules\Support\Application\Exception\SupportLimitExceededException;
use app\Modules\Support\Application\UseCase\GetSupportWidgetStateUseCaseInterface;
use app\Modules\Support\Application\UseCase\CloseSupportConversationUseCaseInterface;
use app\Modules\Support\Application\UseCase\ListSupportMessagesUseCaseInterface;
use app\Modules\Support\Application\UseCase\SendSupportMessageUseCaseInterface;
use app\Modules\Support\Application\UseCase\StartSupportConversationUseCaseInterface;
use app\Presentation\Http\Controller\ApiController;
use Yii;
use yii\web\Response;
use app\Modules\Support\Application\UseCase\SupportAccessGuard;
use app\Modules\Support\Infrastructure\YiiSupportConversationRepository;
use app\Modules\Support\Application\Dto\SupportConversationResponse;

class SupportController extends ApiController
{
    public function __construct(
        $id,
        $module,
        private readonly GetSupportWidgetStateUseCaseInterface $getState,
        private readonly StartSupportConversationUseCaseInterface $startConversation,
        private readonly SendSupportMessageUseCaseInterface $sendMessage,
        private readonly ListSupportMessagesUseCaseInterface $listMessages,
        private readonly CloseSupportConversationUseCaseInterface $closeConversation,
        private readonly SupportAccessGuard $contactAccessGuard,
        private readonly YiiSupportConversationRepository $contactRepository,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    public function actionState($publicKey): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            return $this->getState
                ->get(new GetSupportWidgetStateRequest((int)$publicKey, $this->visitorContext()))
                ->toArray();
        } catch (AssistantContextNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportAccessDeniedException $e) {
            return $this->HTTPStatus(403, $e->getMessage());
        }
    }

    public function actionContact($publicKey): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!Yii::$app->request->isPost) throw new \yii\web\MethodNotAllowedHttpException();
        try {
            $raw = Yii::$app->request->getRawBody();
            if (strlen($raw) > 4096) throw new \InvalidArgumentException('Contact request too large');
            $payload = json_decode($raw, true);
            if (!is_array($payload) || count($payload) !== 3 || array_diff(array_keys($payload), ['conversation_id','field','value'])) throw new \InvalidArgumentException('Invalid contact request');
            $context = $this->visitorContext();
            $this->contactAccessGuard->assertAvailable((int)$publicKey, $context);
            $id = $payload['conversation_id'];
            $field = $payload['field'];
            $value = $payload['value'];
            if (!is_int($id) || $id < 1 || !is_string($field) || !is_string($value)) throw new \InvalidArgumentException('Invalid contact request');
            $conversation = $this->contactRepository->updateVisitorContact((int)$publicKey, $id, $context->resolvedVisitorId(), $field, $value);
            if ($conversation === null) throw new SupportConversationNotFoundException('Conversation not found');
            return (new SupportConversationResponse($conversation))->toArray();
        } catch (\InvalidArgumentException $e) {
            return $this->HTTPStatus(400, $e->getMessage());
        } catch (SupportConversationNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportAccessDeniedException $e) {
            return $this->HTTPStatus(403, $e->getMessage());
        } catch (AssistantContextNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        }
    }

    public function actionActivity($publicKey): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        if (!Yii::$app->request->isPost) return $this->HTTPStatus(405, 'Method not allowed');
        $id = filter_var($this->bodyParam('conversation_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $event = $this->bodyParam('event');
        if (!$id || !in_array($event, ['visitor_activity', 'operator_seen'], true)) return $this->HTTPStatus(400, 'Invalid activity');
        try {
            $context = $this->visitorContext();
            $this->contactAccessGuard->assertAvailable((int)$publicKey, $context);
            $conversation = $this->contactRepository->getOpenForVisitor((int)$publicKey, $id, $context->resolvedVisitorId());
            if ($conversation === null) return $this->HTTPStatus(404, 'Conversation not found');
            if ($event === 'operator_seen' && $conversation->lastSenderType !== 'operator') return ['success' => false];
            $updated = $event === 'visitor_activity'
                ? $this->contactRepository->markVisitorActivity((int)$publicKey, $id)
                : $this->contactRepository->markOperatorSeen((int)$publicKey, $id);
            return ['success' => $updated];
        } catch (AssistantContextNotFoundException $error) {
            return $this->HTTPStatus(404, $error->getMessage());
        } catch (SupportAccessDeniedException $error) {
            return $this->HTTPStatus(403, $error->getMessage());
        }
    }

    public function actionStartConversation($publicKey): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            return $this->startConversation
                ->start(new StartSupportConversationRequest(
                    (int)$publicKey,
                    $this->visitorContext(),
                    $this->stringBodyParam('message'),
                    $this->bodyParam('entry_point_id') === null ? null : (int)$this->bodyParam('entry_point_id'),
                    $this->bodyParam('proactive_reply') === true,
                ))
                ->toArray();
        } catch (\InvalidArgumentException $e) {
            return $this->HTTPStatus(400, $e->getMessage());
        } catch (AssistantContextNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportAccessDeniedException $e) {
            return $this->HTTPStatus(403, $e->getMessage());
        } catch (SupportLimitExceededException $e) {
            return $this->HTTPStatus(429, $e->getMessage());
        }
    }

    public function actionSendMessage($publicKey): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            return $this->sendMessage
                ->send(new SendSupportMessageRequest(
                    (int)$publicKey,
                    (int)$this->bodyParam('conversation_id'),
                    $this->visitorContext(),
                    (string)$this->bodyParam('message'),
                ))
                ->toArray();
        } catch (\InvalidArgumentException $e) {
            return $this->HTTPStatus(400, $e->getMessage());
        } catch (AssistantContextNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportConversationNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportAccessDeniedException $e) {
            return $this->HTTPStatus(403, $e->getMessage());
        } catch (SupportLimitExceededException $e) {
            return $this->HTTPStatus(429, $e->getMessage());
        }
    }

    public function actionMessages($publicKey, $conversationId): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            return $this->listMessages
                ->list(new ListSupportMessagesRequest(
                    (int)$publicKey,
                    (int)$conversationId,
                    $this->visitorContext(),
                    Yii::$app->request->get('after_id') === null ? null : (int)Yii::$app->request->get('after_id'),
                ))
                ->toArray();
        } catch (AssistantContextNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportConversationNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportAccessDeniedException $e) {
            return $this->HTTPStatus(403, $e->getMessage());
        }
    }

    public function actionCloseConversation($publicKey): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $this->closeConversation->close(new CloseSupportConversationRequest(
                (int)$publicKey,
                (int)$this->bodyParam('conversation_id'),
                $this->visitorContext(),
            ));

            return ['success' => true];
        } catch (\InvalidArgumentException $e) {
            return $this->HTTPStatus(400, $e->getMessage());
        } catch (AssistantContextNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportConversationNotFoundException $e) {
            return $this->HTTPStatus(404, $e->getMessage());
        } catch (SupportAccessDeniedException $e) {
            return $this->HTTPStatus(403, $e->getMessage());
        }
    }

    private function visitorContext(): SupportVisitorContext
    {
        $request = Yii::$app->request;

        return new SupportVisitorContext(
            visitorId: $this->requestParam('visitor_id', 'visitorId', 'user_id', 'userId'),
            visitorName: $this->requestParam('visitor_name', 'visitorName', 'user_name', 'userName'),
            visitorEmail: $this->requestParam('visitor_email', 'visitorEmail', 'user_email', 'userEmail'),
            visitorPhone: $this->requestParam('visitor_phone', 'visitorPhone', 'user_phone', 'userPhone'),
            originHost: $this->originHost(),
            remoteAddr: $request->userIP ?? '0.0.0.0',
            pathname: (string)$request->get('pathname', ''),
            pageUrl: (string)$request->get('pageUrl', ''),
        );
    }

    private function requestParam(string ...$names): ?string
    {
        foreach ($names as $name) {
            $value = $this->bodyParam($name);
            if ($value !== null && trim((string)$value) !== '') {
                return trim((string)$value);
            }
        }

        return null;
    }

    private function originHost(): string
    {
        $headers = Yii::$app->request->headers;
        $origin = $headers->get('Origin') ?: $headers->get('Referer');

        return $origin ? (string)(parse_url($origin, PHP_URL_HOST) ?: '') : '';
    }

    private function bodyParam(string $name): mixed
    {
        $request = Yii::$app->request;
        $postValue = $request->post($name);
        if ($postValue !== null) {
            return $postValue;
        }

        $body = $request->getRawBody();
        if ($body !== '') {
            $decoded = json_decode($body, true);
            if (is_array($decoded) && array_key_exists($name, $decoded)) {
                return $decoded[$name];
            }
        }

        return $request->get($name);
    }

    private function stringBodyParam(string $name): ?string
    {
        $value = $this->bodyParam($name);

        return $value === null ? null : (string)$value;
    }
}
