#!/usr/bin/env python3
"""Ordinary support contact flow, with no migration or customer settings writes."""
import importlib.util
import pathlib

spec = importlib.util.spec_from_file_location('guarded', pathlib.Path(__file__).with_name('help-source-release.py'))
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)
release.MANIFEST = 'voluntary-contacts-manifest.json'
# The public SDK is copied last, once the endpoint and response contract are present.
release.FILES = [
    'web/static/lib.js',
    'src/Modules/Support/Domain/SupportConversation.php',
    'src/Modules/Support/Infrastructure/YiiSupportConversationRepository.php',
    'src/Presentation/Http/Controller/api/SupportController.php',
    'src/Modules/Support/Application/Dto/SupportWidgetStateResponse.php',
    'src/Modules/Support/Application/UseCase/ManageSupportSettingsUseCase.php',
    'src/Modules/Support/Presentation/Http/View/manager/_settings-schedule.php',
    'config/web.php',
    'web/static/lib.css',
]
if __name__ == '__main__':
    release.main()
