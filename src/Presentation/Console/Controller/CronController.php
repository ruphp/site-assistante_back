<?php

namespace app\Presentation\Console\Controller;

use app\Application\Cron\PrepareLogConfigurationService;
use app\Modules\Support\Infrastructure\YiiSupportConversationRepository;
use app\Modules\Support\Application\Contract\SupportPlanLifecycleRepositoryInterface;
use app\Modules\SmsDelivery\Application\SmsDeliveryService;
use yii\console\Controller;
use yii\console\ExitCode;

class CronController extends Controller
{
    public function actionProcessNotificationJobs(): int
    {
        echo 'Notification jobs processed: '.(new \app\Modules\Support\Application\Service\NotificationJobQueue())->process()."\n";
        return ExitCode::OK;
    }
    public function actionProcessOwnerRegistrations(): int
    {
        $sent = \Yii::$container->get(\app\Application\User\OwnerRegistrationService::class)->processNotices();
        $pushed = $this->smsDelivery->processRegistrationPushes();
        echo "Registration notices sent: $sent; SMS push batches: $pushed\n";
        return ExitCode::OK;
    }

    public function __construct(
        $id,
        $module,
        private readonly PrepareLogConfigurationService $prepareLogConfiguration,
        private readonly YiiSupportConversationRepository $supportConversations,
        private readonly SupportPlanLifecycleRepositoryInterface $planLifecycle,
        private readonly SmsDeliveryService $smsDelivery,
        $config = []
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * @throws \Exception
     */
    public function actionPrepareLogConfiguration(): int
    {
        $this->prepareLogConfiguration->prepare();

        return ExitCode::OK;
    }

    public function actionTestCron(): int
    {
        echo "actionTestCron";

        return ExitCode::OK;
    }

    public function actionCloseExpiredSupportConversations(): int
    {
        $seenTimeoutMinutes = (int)($_ENV['SUPPORT_AUTO_CLOSE_AFTER_OPERATOR_SEEN_MINUTES'] ?? 30);
        $replyTimeoutMinutes = (int)($_ENV['SUPPORT_AUTO_CLOSE_AFTER_OPERATOR_REPLY_MINUTES'] ?? $seenTimeoutMinutes);

        $closedAfterSeen = $this->supportConversations->closeExpiredAfterOperatorSeen(max(60, $seenTimeoutMinutes * 60));
        $closedAfterReply = $this->supportConversations->closeExpiredAfterOperatorReply(max(60, $replyTimeoutMinutes * 60));
        $expiredPlans = $this->planLifecycle->expireElapsedPlans();
        $expiredSmsTasks = $this->smsDelivery->expirePendingTasks();
        $expiredActivity = \Yii::$container->get(\app\Application\User\NewClientActivityService::class)->purgeExpired();
        echo "Expired client activity removed: $expiredActivity\n";

        echo sprintf(
            "Closed support conversations: after_seen=%d, after_reply=%d; expired_plans=%d; expired_sms_tasks=%d\n",
            $closedAfterSeen,
            $closedAfterReply,
            $expiredPlans,
            $expiredSmsTasks,
        );

        return ExitCode::OK;
    }
}
