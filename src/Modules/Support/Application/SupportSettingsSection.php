<?php

namespace app\Modules\Support\Application;

enum SupportSettingsSection: string
{
    case Branding = 'branding';
    case Messages = 'messages';
    case AutoOpen = 'auto-open';
    case Schedule = 'schedule';
    case Notifications = 'notifications';
}
