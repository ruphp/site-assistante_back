<?php
namespace app\Application\User;

use Yii;
use yii\db\Query;

final class NewClientActivityService
{
    public const COLLECTION_DAYS = 30;
    public const RETENTION_DAYS = 90;
    private const TABLE = 'sw_client_activity';
    private const ROUTES = [
        'manager/panel/index' => 'Мои проекты',
        'manager/panel/project-create' => 'Создание проекта',
        'manager/panel/params' => 'Подключение',
        'manager/panel/designe' => 'Оформление виджета',
        'manager/panel/profile' => 'Профиль',
        'manager/panel/operators' => 'Команда',
        'manager/instructions/index' => 'Инструкции',
        'manager/instructions/sections' => 'Разделы инструкций',
        'manager/instructions/create' => 'Создание инструкции',
        'manager/instructions/update' => 'Редактирование инструкции',
        'manager/instructions/stats' => 'Статистика инструкции',
        'manager/onboarding/index' => 'Сценарии онбординга',
        'manager/onboarding/create' => 'Создание сценария',
        'manager/onboarding/update' => 'Редактирование сценария',
        'manager/onboarding/sections' => 'Страницы сценария',
        'manager/onboarding/steps' => 'Шаги сценария',
        'manager/onboarding/hints' => 'Подсказки',
        'manager/onboarding/hint-create' => 'Создание подсказки',
        'manager/onboarding/hint-update' => 'Редактирование подсказки',
        'manager/surveys/index' => 'Анкеты',
        'manager/surveys/create' => 'Создание анкеты',
        'manager/surveys/update' => 'Редактирование анкеты',
        'manager-support/index' => 'Настройки поддержки',
        'manager-support/entry-points' => 'Быстрые обращения',
        'manager-support/conversations' => 'Диалоги',
    ];
    private const CREATE_ROUTES = [
        'manager/panel/project-create', 'manager/instructions/create',
        'manager/onboarding/create', 'manager/onboarding/hint-create', 'manager/surveys/create',
    ];

    public static function label(string $route): string
    {
        return self::ROUTES[$route] ?? 'Раздел кабинета';
    }

    public static function accepts(string $route, string $method, int $status): bool
    {
        return isset(self::ROUTES[$route]) && in_array($method, ['GET', 'POST'], true)
            && $status >= 200 && $status < 400 && ($method !== 'GET' || $status < 300);
    }

    public function record(int $userId, string $route, string $method, int $status, ?int $projectId = null, ?int $now = null, bool $created = false): void
    {
        if (!self::accepts($route, $method, $status)) return;
        $now ??= time();
        $db = Yii::$app->db;
        $eligible = (new Query())->from(['r' => 'sw_owner_registrations'])
            ->innerJoin(['u' => 'users'], 'u.id=r.user_id AND u.public_key=u.id')
            ->where(['u.id' => $userId, 'u.status' => 1])
            ->andWhere(['between', 'r.registered_at', $now - self::COLLECTION_DAYS * 86400, $now])->exists($db);
        if (!$eligible) return;
        if ((new Query())->from('auth_assignment')->where(['user_id' => (string)$userId, 'item_name' => 'admin'])->exists($db)) return;
        if ($projectId !== null && !(new Query())->from('support_projects')
            ->where(['id' => $projectId, 'owner_public_key' => $userId])->exists($db)) return;
        $kind = $method === 'GET' ? 'view' : (in_array($route, self::CREATE_ROUTES, true) ? 'create_attempt' : 'submit');
        $base = ['user_id' => $userId, 'project_id' => $projectId, 'route' => $route, 'kind' => $kind];
        if ($kind === 'view' && (new Query())->from(self::TABLE)->where($base)
            ->andWhere(['>=', 'created_at', $now - 60])->exists($db)) return;
        if ((new Query())->from(self::TABLE)->where(['user_id' => $userId])
            ->andWhere(['>=', 'created_at', $now - 86400])->count('*', $db) >= 1000) return;
        $db->createCommand()->insert(self::TABLE, $base + [
            'outcome' => $method === 'GET' ? 'viewed' : ($created && $kind === 'create_attempt' ? 'created' : ($status >= 300 ? 'redirected' : 'shown_again')),
            'created_at' => $now,
        ])->execute();
    }

    public function report(int $userId, ?int $now = null): array
    {
        $now ??= time();
        $query = (new Query())->from(self::TABLE)->where(['user_id' => $userId])
            ->andWhere(['>=', 'created_at', $now - self::RETENTION_DAYS * 86400]);
        $summary = (clone $query)->select(['kind', 'total' => 'COUNT(*)'])->groupBy('kind')->all();
        $counts = array_column($summary, 'total', 'kind');
        $views = (clone $query)->select(['route', 'total' => 'COUNT(*)', 'last_at' => 'MAX(created_at)'])
            ->andWhere(['kind' => 'view'])->groupBy('route')->orderBy(['total' => SORT_DESC, 'last_at' => SORT_DESC])->all();
        return [
            'views' => $views, 'viewCount' => (int)($counts['view'] ?? 0),
            'attemptCount' => (int)($counts['create_attempt'] ?? 0),
            'submitCount' => (int)($counts['submit'] ?? 0),
            'createdCount' => (int)(clone $query)->andWhere(['outcome' => 'created'])->count(),
            'events' => (clone $query)->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])->limit(100)->all(),
        ];
    }

    public function purgeExpired(?int $now = null): int
    {
        // Bounded batches keep the daily cleanup from locking a growing table.
        $ids = (new Query())->select('id')->from(self::TABLE)
            ->where(['<', 'created_at', ($now ?? time()) - self::RETENTION_DAYS * 86400])
            ->orderBy('id')->limit(1000)->column();
        return $ids === [] ? 0 : Yii::$app->db->createCommand()->delete(self::TABLE, ['id' => $ids])->execute();
    }

    public function summaries(array $userIds): array
    {
        if ($userIds === []) return [];
        return (new Query())->select(['user_id', 'last_at' => 'MAX(created_at)', 'events' => 'COUNT(*)'])
            ->from(self::TABLE)->where(['user_id' => array_map('intval', $userIds)])
            ->andWhere(['>=', 'created_at', time() - self::RETENTION_DAYS * 86400])
            ->groupBy('user_id')->indexBy('user_id')->all();
    }
}
