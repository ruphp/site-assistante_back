<?php

namespace app\Modules\Support\Application\Contract;

use app\Modules\Support\Application\SupportSettingsSection;
use app\Modules\Support\Domain\SupportSettings;

interface SupportSettingsEditorRepositoryInterface extends SupportSettingsRepositoryInterface
{
    public function saveSection(SupportSettings $settings, SupportSettingsSection $section): bool;
}
