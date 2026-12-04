import importlib.util
import json
import pathlib
import tempfile
import unittest
from unittest import mock

spec=importlib.util.spec_from_file_location('operations_release',pathlib.Path(__file__).resolve().parents[2]/'tools/release/operations-help-source.py')
wrapper=importlib.util.module_from_spec(spec);spec.loader.exec_module(wrapper)

class OperationsSourceTest(unittest.TestCase):
    def setUp(self):
        self.temp=tempfile.TemporaryDirectory();self.root=pathlib.Path(self.temp.name)
        self.release=wrapper.configured_release();r=self.release
        r.ROOT=self.root/'production';r.STAGE=self.root/'stage';r.ROOT.mkdir();r.STAGE.mkdir()
        self.catalog=r.ROOT/r.FILES[0];self.catalog.parent.mkdir(parents=True);self.catalog.write_bytes(b'original\r\n');self.catalog.chmod(0o640)
        rows=[]
        for name in r.FILES:
            file=r.STAGE/name;file.parent.mkdir(parents=True,exist_ok=True);file.write_bytes(('new '+name).encode())
            rows.append({'file':name,'beforeSha256':r.digest(r.ROOT/name),'afterSha256':r.digest(file)})
        target=r.STAGE/'tools/release'/r.MANIFEST;target.parent.mkdir(parents=True);target.write_text(json.dumps({'version':1,'files':rows}))
        self.database=self.root/'database';self.database.write_bytes(b'test backup');self.database.chmod(0o600)
    def tearDown(self):self.temp.cleanup()
    def testCheckApplyAndRollbackOnlyTwoFiles(self):
        r=self.release;self.assertEqual(2,len(r.check()));self.assertFalse((self.root/'backup').exists())
        with mock.patch.object(r.os,'chown'):
            r.apply(self.root/'backup',self.database);r.rollback(self.root/'backup')
        self.assertEqual(b'original\r\n',self.catalog.read_bytes());self.assertEqual(0o640,self.catalog.stat().st_mode&0o777)
        self.assertFalse((r.ROOT/r.FILES[1]).exists())
    def testChangedBaselineRefusesBeforeBackup(self):
        self.catalog.write_bytes(b'someone else')
        with self.assertRaises(RuntimeError):self.release.apply(self.root/'backup',self.database)
        self.assertFalse((self.root/'backup').exists())
    def testUnexpectedNewDestinationRefuses(self):
        target=self.release.ROOT/self.release.FILES[1];target.parent.mkdir(parents=True);target.write_bytes(b'existing')
        with self.assertRaises(RuntimeError):self.release.check()
    def testChangedStageRefuses(self):
        (self.release.STAGE/self.release.FILES[0]).write_bytes(b'wrong stage')
        with self.assertRaises(RuntimeError):self.release.check()
    def testChangedReadOnlyDependencyRefuses(self):
        r=self.release;manifest=r.STAGE/'tools/release'/r.MANIFEST;data=json.loads(manifest.read_text())
        data['dependencies']=[{'file':'dependency.php','sha256':'a'*64}];manifest.write_text(json.dumps(data))
        (r.ROOT/'dependency.php').write_bytes(b'changed dependency')
        with self.assertRaises(RuntimeError):r.check()
    def testRollbackDoesNotOverwriteLaterEdit(self):
        r=self.release
        with mock.patch.object(r.os,'chown'):
            r.apply(self.root/'backup',self.database);self.catalog.write_bytes(b'new user edit')
            with self.assertRaises(RuntimeError):r.rollback(self.root/'backup')
        self.assertEqual(b'new user edit',self.catalog.read_bytes())

if __name__=='__main__':unittest.main()
