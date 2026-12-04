<?php

// Opt-in only. ShopsBox uses its existing key14 after approval, never a new account/project.
// Entries contain enabled, modules, exact canonical paths and explicit seeded content ID lists.
// Keep disabled until the narrow API/content release is approved.
return \app\Application\Help\HelpProfileFile::load($_ENV['SITEWIDGET_HELP_PROFILES_FILE'] ?? '',dirname(__DIR__));
