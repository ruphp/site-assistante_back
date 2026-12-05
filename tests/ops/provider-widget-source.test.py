import importlib.util
import json
import pathlib
import tempfile
import unittest
from unittest import mock

spec=importlib.util.spec_from_file_location('provider_widget_release',pathlib.Path(__file__).resolve().parents[2]/'tools/release/provider-widget-source.py')
wrapper=importlib.util.module_from_spec(spec);spec.loader.exec_module(wrapper)

class WidgetSourceTest(unittest.TestCase):
    def setUp(self):
        self.temp=tempfile.TemporaryDirectory();self.root=pathlib.Path(self.temp.name);self.r=wrapper.configured_release()
        self.r.ROOT=self.root/'production';self.r.STAGE=self.root/'stage';self.r.ROOT.mkdir();self.r.STAGE.mkdir()
        self.old=self.r.ROOT/'config/web.php';self.old.parent.mkdir();self.old.write_bytes(b'old routes\r\n')
        rows=[]
        for name in self.r.FILES:
            file=self.r.STAGE/name;file.parent.mkdir(parents=True,exist_ok=True);file.write_bytes(('new '+name).encode());rows.append({'file':name,'beforeSha256':self.r.digest(self.r.ROOT/name),'afterSha256':self.r.digest(file)})
        self.manifest=self.r.STAGE/'tools/release'/self.r.MANIFEST;self.manifest.parent.mkdir(parents=True);self.manifest.write_text(json.dumps({'version':1,'requiresDatabaseBackup':False,'files':rows}))
    def tearDown(self):self.temp.cleanup()
    def testSourceOnlyApplyRollbackDoesNotNeedOrAccessDatabase(self):
        with mock.patch.object(self.r.os,'chown'):
            self.r.apply(self.root/'backup',None);self.r.rollback(self.root/'backup')
        self.assertEqual(b'old routes\r\n',self.old.read_bytes())
        for name in self.r.FILES[1:]:self.assertFalse((self.r.ROOT/name).exists())
    def testDefaultDatabaseGuardIsUnchanged(self):
        data=json.loads(self.manifest.read_text());del data['requiresDatabaseBackup'];self.manifest.write_text(json.dumps(data))
        with self.assertRaises(RuntimeError):self.r.apply(self.root/'backup',None)
    def testLaterRouteChangeRefusesBeforeAnyBackup(self):
        self.old.write_bytes(b'new owner routes')
        with self.assertRaises(RuntimeError):self.r.apply(self.root/'backup',None)
        self.assertFalse((self.root/'backup').exists())
    def testTamperedStageAssetRefuses(self):
        (self.r.STAGE/self.r.FILES[-1]).write_bytes(b'bad asset')
        with self.assertRaises(RuntimeError):self.r.check()

if __name__=='__main__':unittest.main()
