#!/usr/bin/env python3
import importlib.util
import pathlib
spec=importlib.util.spec_from_file_location('guarded',pathlib.Path(__file__).with_name('help-source-release.py'))
release=importlib.util.module_from_spec(spec);spec.loader.exec_module(release)
release.MANIFEST='common-features-manifest.json'
release.FILES=[
    'web/static/lib.js',
    'migrations/m261207_000002_onboarding_invitation.php',
    'src/Modules/Support/Domain/SupportEntryPoint.php',
    'src/Modules/Support/Application/UseCase/StartSupportConversationUseCase.php',
    'src/Modules/Support/Infrastructure/YiiSupportConversationRepository.php',
    'src/Modules/Support/Presentation/Http/View/manager/entry-points.php',
    'src/Presentation/Http/View/manager/panel/instructions.php',
    'src/Modules/Onboarding/Infrastructure/YiiActiveRecord/OnboardingRecord.php',
    'src/Presentation/Http/Controller/api/OnboardingController.php',
    'src/Presentation/Http/Controller/manager/OnboardingController.php',
    'src/Presentation/Http/View/manager/onboarding/form.php',
    'web/static/lib.css',
]
if __name__=='__main__':release.main()
