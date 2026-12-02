<?php

namespace app\Modules\Support\Application\UseCase;

use app\Modules\Instructions\Infrastructure\YiiActiveRecord\InstructionArticleRecord;
use app\Modules\Support\Application\Contract\SupportEntryPointRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface;
use app\Modules\Support\Domain\SupportEntryPoint;
use app\Modules\Support\Domain\SupportPlanLimit;

final class ManageSupportEntryPointsUseCase
{
    public function __construct(
        private readonly SupportEntryPointRepositoryInterface $entryPoints,
        private readonly SupportSettingsRepositoryInterface $settings,
    ) {
    }

    public function viewData(int $publicKey): array
    {
        $settings = $this->settings->getForClient($publicKey);
        $points = $this->entryPoints->listForClient($publicKey);
        $quick = [];
        $managerQuestions = [];
        foreach ($points as $point) {
            if ($point->responseType === SupportEntryPoint::RESPONSE_MANAGER_QUESTION) {
                $managerQuestions[] = $point;
            } else {
                $quick[] = $point;
            }
        }

        return [
            'entryPoints' => $quick,
            'managerQuestions' => $managerQuestions,
            'limit' => SupportPlanLimit::forPlan($settings->plan),
            'plan' => $settings->plan,
        ];
    }

    public function saveFromPost(int $publicKey, array $post): bool
    {
        $data = is_array($post['SupportEntryPoint'] ?? null) ? $post['SupportEntryPoint'] : [];
        $id = (int)($data['id'] ?? 0);
        $isNew = $id <= 0;
        $responseType = SupportEntryPoint::normalizeResponseType((string)($data['responseType'] ?? SupportEntryPoint::RESPONSE_ANSWER));
        $isManagerQuestion = $responseType === SupportEntryPoint::RESPONSE_MANAGER_QUESTION;
        if (!$isNew) {
            $existing = $this->entryPoints->findForClient($publicKey, $id);
            if ($existing === null || $isManagerQuestion !== ($existing->responseType === SupportEntryPoint::RESPONSE_MANAGER_QUESTION)) {
                return false;
            }
        }
        $limit = SupportPlanLimit::forPlan($this->settings->getForClient($publicKey)->plan);

        $entryPointCount = $this->entryPoints->countForClient($publicKey);

        if ($isNew && !$isManagerQuestion && !$limit->canAddEntryPoint($entryPointCount)) {
            throw new \DomainException('На текущем тарифе достигнут лимит кнопок быстрых обращения');
        }

        $title = $isManagerQuestion ? 'Вопрос от менеджера' : trim((string)($data['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Укажите название кнопки');
        }

        $description = trim((string)($data['description'] ?? ''));
        $enabled = (bool)($data['enabled'] ?? false);
        $promptPaths = [];
        if ($isManagerQuestion) {
            if ($description === '') {
                throw new \InvalidArgumentException('Введите вопрос от менеджера');
            }
            if (empty($data['sitewide'])) {
                $promptPaths = $this->promptPaths((string)($data['promptPaths'] ?? ''));
            }
            foreach ($this->viewData($publicKey)['managerQuestions'] as $existing) {
                if ($existing->id === $id) continue;
                if ($promptPaths === [] || $existing->promptPaths === []) {
                    throw new \DomainException('Вопрос на всём сайте нельзя совмещать с другими вопросами.');
                }
                $overlap = array_intersect($promptPaths, $existing->promptPaths);
                if ($overlap !== []) {
                    throw new \DomainException('На этих страницах уже есть вопрос: ' . implode(', ', $overlap));
                }
            }
        }
        $instructionId = $responseType === SupportEntryPoint::RESPONSE_INSTRUCTION
            ? (int)($data['instructionId'] ?? 0)
            : null;
        if ($responseType === SupportEntryPoint::RESPONSE_INSTRUCTION && !$this->instructionExists($publicKey, $instructionId)) {
            throw new \InvalidArgumentException('Выберите доступную статью инструкции');
        }
        $rankLimit = min($limit->entryPointRankLimit(), max(1, $entryPointCount + ($isNew ? 1 : 0)));

        return $this->entryPoints->save(new SupportEntryPoint(
            id: $isNew ? null : $id,
            publicKey: $publicKey,
            title: mb_substr($title, 0, 255),
            description: mb_substr($description, 0, $isManagerQuestion ? 255 : 2000),
            responseType: $responseType,
            priority: max(1, min($rankLimit, (int)($data['priority'] ?? 1))),
            enabled: $enabled,
            sortOrder: max(1, min($rankLimit, (int)($data['sortOrder'] ?? 1))),
            instructionId: $instructionId ?: null,
            promptPaths: $promptPaths,
        ));
    }

    private function promptPaths(string $input): array
    {
        $paths = [];
        foreach (preg_split('/\R/u', $input, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
            $value = trim($line);
            if ($value === '') {
                continue;
            }
            $path = preg_match('~^https?://~i', $value) ? parse_url($value, PHP_URL_PATH) ?? '/' : $value;
            if (!is_string($path) || !preg_match('~^/(?!/)[^\s?#]*$~uD', $path) || strlen($path) > 2048) {
                throw new \InvalidArgumentException('Укажите один адрес или путь страницы на строку, без параметров');
            }
            $paths[] = rtrim($path, '/') ?: '/';
        }
        $paths = array_values(array_unique($paths));
        if ($paths === [] || count($paths) > 30) {
            throw new \InvalidArgumentException('Укажите от 1 до 30 страниц или выберите «На всём сайте»');
        }
        return $paths;
    }

    public function delete(int $publicKey, int $id): bool
    {
        return $this->entryPoints->deleteForClient($publicKey, $id);
    }

    public function deleteManagerQuestion(int $publicKey, int $id): bool
    {
        return $this->entryPoints->findForClient($publicKey, $id)?->responseType === SupportEntryPoint::RESPONSE_MANAGER_QUESTION
            && $this->delete($publicKey, $id);
    }

    private function instructionExists(int $publicKey, int $instructionId): bool
    {
        if ($instructionId <= 0) {
            return false;
        }

        return InstructionArticleRecord::find()
            ->where([
                'id' => $instructionId,
                'public_key' => $publicKey,
                'is_active' => true,
                'admin_blocked' => false,
            ])
            ->exists();
    }
}
