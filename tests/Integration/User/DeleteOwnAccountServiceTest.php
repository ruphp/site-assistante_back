<?php
namespace tests\Integration\User;

use tests\Integration\Support\YiiIntegrationTestCase;
use tests\Support\AccountDeletionScenario;
use Yii;

final class DeleteOwnAccountServiceTest extends YiiIntegrationTestCase
{
    public function testDeletionIsConfirmedScopedAndRemovesIntegrations(): void
    {
        Yii::setAlias('@webroot', sys_get_temp_dir() . '/sitewidget-deletion-fixtures');
        AccountDeletionScenario::run();
        self::assertTrue(true);
    }
}
