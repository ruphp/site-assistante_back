#!/usr/bin/env python3
"""Exact allowlist for the standard interactive-onboarding release."""
import importlib.util
import pathlib

spec = importlib.util.spec_from_file_location('guarded_release', pathlib.Path(__file__).with_name('help-source-release.py'))
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)
release.MANIFEST = 'interactive-manifest.json'
release.FILES = [
    'src/Presentation/Http/Controller/api/OnboardingController.php',
    'src/Modules/Onboarding/Domain/CompletionCondition.php',
    'src/Modules/Onboarding/Infrastructure/YiiActiveRecord/OnboardingRecord.php',
    'src/Modules/Onboarding/Infrastructure/YiiActiveRecord/OnboardingStepRecord.php',
    'src/Presentation/Http/Controller/manager/OnboardingController.php',
    'src/Presentation/Http/View/manager/onboarding/form.php',
    'src/Presentation/Http/View/manager/onboarding/steps.php',
    'migrations/m261206_000001_interactive_onboarding.php',
    'migrations/data/shopsbox-interactive-first-steps-20261206.json',
    'web/static/lib.css',
    'web/static/lib.js',
]
if __name__ == '__main__':
    release.main()
