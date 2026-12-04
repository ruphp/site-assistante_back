import hashlib
import importlib.util
import json
import pathlib
import tempfile
import unittest
from unittest import mock

spec=importlib.util.spec_from_file_location('profile_rollback',pathlib.Path(__file__).resolve().parents[2]/'tools/release/operations-help-restore-profile.py')
rollback=importlib.util.module_from_spec(spec);spec.loader.exec_module(rollback)

class ProfileRollbackTest(unittest.TestCase):
    def setUp(self):
        self.temp=tempfile.TemporaryDirectory();root=pathlib.Path(self.temp.name)
        rollback.PROFILE=root/'profile.json';rollback.RECEIPT_ROOT=root/'receipt';rollback.RECEIPT_ROOT.mkdir()
        before=b'{"oldIds":[1,2]}';after=b'{"oldIds":[1,2],"newIds":[3,4]}'
        (rollback.RECEIPT_ROOT/'profile.before.json').write_bytes(before);rollback.PROFILE.write_bytes(after);rollback.PROFILE.chmod(0o640)
        (rollback.RECEIPT_ROOT/'receipt.committed.json').write_text(json.dumps({'profileBeforeSha256':hashlib.sha256(before).hexdigest(),'profileAfterSha256':hashlib.sha256(after).hexdigest()}))
    def tearDown(self):self.temp.cleanup()
    def testCheckThenRestoreExactOriginalBytesAndMode(self):
        self.assertIn('no writes',rollback.restore());self.assertIn(b'newIds',rollback.PROFILE.read_bytes())
        with mock.patch.object(rollback.os,'chown'):rollback.restore(True)
        self.assertEqual(b'{"oldIds":[1,2]}',rollback.PROFILE.read_bytes());self.assertEqual(0o640,rollback.PROFILE.stat().st_mode&0o777)
        self.assertEqual('Already restored',rollback.restore(True))
    def testLaterEditIsNeverOverwritten(self):
        rollback.PROFILE.write_bytes(b'new owner edit')
        with self.assertRaises(RuntimeError):rollback.restore(True)
        self.assertEqual(b'new owner edit',rollback.PROFILE.read_bytes())

if __name__=='__main__':unittest.main()
