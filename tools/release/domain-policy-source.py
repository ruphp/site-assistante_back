#!/usr/bin/env python3
"""Explicit domain and subdomain matching in the ordinary SDK and backend."""
import importlib.util
import pathlib

spec = importlib.util.spec_from_file_location('guarded', pathlib.Path(__file__).with_name('help-source-release.py'))
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)
release.MANIFEST = 'domain-policy-manifest.json'
release.FILES = [
    'src/Presentation/Http/View/manager/panel/settings.php',
    'src/Domain/Assistant/AssistantClient.php',
    'src/Application/Assistant/AssistantAccessGuard.php',
    'web/static/lib.js',
]
if __name__ == '__main__':
    release.main()
