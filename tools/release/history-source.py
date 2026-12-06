#!/usr/bin/env python3
import importlib.util,pathlib
spec=importlib.util.spec_from_file_location('guarded',pathlib.Path(__file__).with_name('help-source-release.py'))
release=importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)
release.MANIFEST='history-manifest.json'
release.FILES=['web/static/lib.js','web/static/lib.css']
if __name__=='__main__':release.main()
