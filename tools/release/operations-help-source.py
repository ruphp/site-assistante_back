#!/usr/bin/env python3
"""Configure the tested source-only release procedure for exactly two operations files."""
import importlib.util
import pathlib

def configured_release():
    script = pathlib.Path(__file__).with_name('help-source-release.py')
    spec = importlib.util.spec_from_file_location('operations_help_source_base', script)
    release = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(release)
    release.FILES = ['src/Application/Help/PublicHelpCatalog.php', 'migrations/data/shopsbox-owner-operations-help-20261204.php']
    release.MANIFEST = 'shopsbox-operations-help-manifest.json'
    return release

if __name__ == '__main__':
    configured_release().main()
