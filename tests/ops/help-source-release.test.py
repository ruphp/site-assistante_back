import importlib.util
import json
import os
import pathlib
import tempfile
import unittest
from unittest import mock

spec = importlib.util.spec_from_file_location('help_release', pathlib.Path(__file__).resolve().parents[2] / 'tools/release/help-source-release.py')
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)

class SourceReleaseTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.root = pathlib.Path(self.temp.name)
        release.ROOT = self.root / 'production'
        release.STAGE = self.root / 'stage'
        release.ROOT.mkdir()
        release.STAGE.mkdir()
        (release.ROOT / 'config').mkdir()
        (release.ROOT / 'config/web.php').write_bytes(b'original\r\n')
        (release.ROOT / 'config/web.php').chmod(0o640)
        rows = []
        for name in release.FILES:
            target = release.STAGE / name
            target.parent.mkdir(parents=True, exist_ok=True)
            target.write_bytes(('candidate ' + name).encode())
            rows.append({'file': name, 'beforeSha256': release.digest(release.ROOT / name), 'afterSha256': release.digest(target)})
        manifest = release.STAGE / 'tools/release/shopsbox-help-manifest.json'
        manifest.parent.mkdir(parents=True)
        manifest.write_text(json.dumps({'version': 1, 'files': rows}))
        self.database = self.root / 'database-backup'
        self.database.write_bytes(b'test backup only')
        self.database.chmod(0o600)

    def tearDown(self):
        self.temp.cleanup()

    def testCheckDoesNotWriteAndApplyRollbackPreservesBytesAndMode(self):
        before = sorted(str(p) for p in release.ROOT.rglob('*'))
        release.check()
        self.assertEqual(before, sorted(str(p) for p in release.ROOT.rglob('*')))
        with mock.patch.object(release.os, 'chown'):
            release.apply(self.root / 'backup', self.database)
            release.rollback(self.root / 'backup')
        self.assertEqual(b'original\r\n', (release.ROOT / 'config/web.php').read_bytes())
        self.assertEqual(0o640, (release.ROOT / 'config/web.php').stat().st_mode & 0o777)
        self.assertFalse((release.ROOT / 'config/help-profiles.php').exists())

    def testChangedProductionStopsBeforeBackupOrWrites(self):
        (release.ROOT / 'config/web.php').write_bytes(b'changed by somebody else')
        with self.assertRaises(RuntimeError):
            release.apply(self.root / 'backup', self.database)
        self.assertFalse((self.root / 'backup').exists())

    def testChangedStageIsRejected(self):
        (release.STAGE / 'config/web.php').write_bytes(b'wrong stage')
        with self.assertRaises(RuntimeError):
            release.check()

    def testRollbackRefusesLaterEdits(self):
        with mock.patch.object(release.os, 'chown'):
            release.apply(self.root / 'backup', self.database)
            (release.ROOT / 'config/web.php').write_bytes(b'later work')
            with self.assertRaises(RuntimeError):
                release.rollback(self.root / 'backup')
        self.assertEqual(b'later work', (release.ROOT / 'config/web.php').read_bytes())

    def testSymlinkDestinationIsRejected(self):
        (release.ROOT / 'config/help-profiles.php').symlink_to(self.database)
        with self.assertRaises(RuntimeError):
            release.check()

if __name__ == '__main__':
    unittest.main()
