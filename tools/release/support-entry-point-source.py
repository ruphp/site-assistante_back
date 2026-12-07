#!/usr/bin/env python3
"""Standard SDK and ordinary support-card usage controls only."""
import importlib.util
import pathlib

spec = importlib.util.spec_from_file_location('guarded', pathlib.Path(__file__).with_name('help-source-release.py'))
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)
release.MANIFEST = 'support-entry-point-manifest.json'
release.FILES = [
    'src/Modules/Support/Presentation/Http/View/manager/entry-points.php',
    'src/Modules/Support/Application/UseCase/StartSupportConversationUseCase.php',
    'web/static/lib.css',
    'web/static/lib.js',
]
if __name__ == '__main__':
    release.main()
