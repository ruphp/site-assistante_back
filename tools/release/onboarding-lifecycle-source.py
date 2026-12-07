#!/usr/bin/env python3
"""Generic ordinary SDK lifecycle, capability flag and one additive migration."""
import importlib.util
import pathlib

spec = importlib.util.spec_from_file_location('guarded', pathlib.Path(__file__).with_name('help-source-release.py'))
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)
release.MANIFEST = 'onboarding-lifecycle-manifest.json'
release.FILES = [
    'web/static/lib.js',
    'migrations/m261207_000001_onboarding_before_step.php',
    'src/Modules/Onboarding/Infrastructure/YiiActiveRecord/OnboardingRecord.php',
    'src/Presentation/Http/Controller/api/OnboardingController.php',
    'src/Presentation/Http/Controller/manager/OnboardingController.php',
    'src/Presentation/Http/View/manager/onboarding/form.php',
    'web/static/lib.css',
]
if __name__ == '__main__':
    release.main()
