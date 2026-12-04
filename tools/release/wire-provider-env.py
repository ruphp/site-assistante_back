import hashlib
import os
import pathlib
import tempfile
root=pathlib.Path('/srv/apps/sitewidget')
backup=pathlib.Path('/srv/backups/sitewidget/shopsbox-help-20261204-live')
file=root/'.env'
before=(backup/'env.before').read_bytes()
if file.read_bytes()!=before:
    raise RuntimeError('Private environment changed since backup')
for key in [b'SITEWIDGET_HELP_GATEWAY_CREDENTIALS_FILE',b'SITEWIDGET_HELP_PROFILES_FILE']:
    if key in before:
        raise RuntimeError('Existing help environment requires review')
after=before+b'\nSITEWIDGET_HELP_GATEWAY_CREDENTIALS_FILE=/var/www/sitewidget/runtime/private/help-gateway-credentials.json\nSITEWIDGET_HELP_PROFILES_FILE=/var/www/sitewidget/runtime/private/shopsbox-owner-help.json\n'
stat=file.stat()
fd,temp=tempfile.mkstemp(prefix='.help-env-',dir=root)
try:
    with os.fdopen(fd,'wb') as output:
        output.write(after);output.flush();os.fsync(output.fileno())
    os.chmod(temp,stat.st_mode&0o777);os.chown(temp,stat.st_uid,stat.st_gid)
    if file.read_bytes()!=before:
        raise RuntimeError('Private environment concurrently changed')
    os.replace(temp,file)
finally:
    if os.path.exists(temp):os.unlink(temp)
(backup/'env.after.sha256').write_text(hashlib.sha256(after).hexdigest()+'\n')
print('Only two nonsecret help file paths appended; original bytes/mode/owner retained.')
