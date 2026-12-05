#!/usr/bin/env python3
"""Source-only widget delivery; no database, profile, session or SDK migration."""
import importlib.util
import pathlib

def configured_release():
    path=pathlib.Path(__file__).with_name('help-source-release.py')
    spec=importlib.util.spec_from_file_location('provider_widget_source',path)
    release=importlib.util.module_from_spec(spec);spec.loader.exec_module(release)
    release.FILES=['config/web.php','src/Presentation/Http/Controller/api/HelpWidgetController.php','config/help-widget-builds.php','web/static/sitewidget-widget/f172980e8ed0f744e84036a7db8b19953d85e9a9cdb366ed2bc4a0e121c20b63.js']
    release.MANIFEST='provider-widget-manifest.json'
    return release

if __name__=='__main__':configured_release().main()
