# SiteWidget Provider-Owned Delivery

The customer's owner cabinet loads one script from SiteWidget, not a locally
copied SDK or client-owned help engine. Stable entry: https://sitewidget.ru/widget.js.
Version-pinned QA/rollback entry: same URL with ?v=an-approved-SHA256. Stable uses
ETag revalidation and no SRI; pinned uses immutable cache and may use SRI. Both
return public CORS, JavaScript MIME, nosniff and no-referrer. Files must match the
approved SHA before serving; unknown/tampered assets fail closed.

Frontend source0a42b664041deb10a34274c9369e19ea75c4c211, artifact255074bytes,
SHA256f172980e8ed0f744e84036a7db8b19953d85e9a9cdb366ed2bc4a0e121c20b63.
The script owns boot, native launcher/frame/tabs, rendering, lifecycle guards,
direct provider catalog and integration with existing host help buttons. The
host provides markup/canonical context and a minimal authenticated identity
bridge for progress; UI/tour logic is not deployed into ShopsBox. Canvas, auth
pages and unrelated public pages are excluded.

Build source graph excludes the legacy API, support and analytics modules.
Native widget/touch/privacy/history/CSP/abort/BFCache tests passed320/390/1440;
old anonymous/account suites passed. Typecheck has66 pre-existing project
diagnostics and zero in widget/adapters. Native assets/components are reused;
the existing legacy /static/lib.js binary is not rebuilt or replaced.

Backend delivery: seven new unit cases plus existing suite38tests337assertions
passed with isolated SQLite and temporary asset fixtures. Four source-release
tests plus11 existing release tests passed. This deployment changes no database,
schema, profile, credentials, quotas, plans or article/tour/history records.

## Narrow Apply

Payload: config/web.php (one route only), HelpWidgetController.php,
config/help-widget-builds.php and the one approved JS artifact under
web/static/sitewidget-widget/SHA.js. The manifest pins before/after hashes and
read-only guards for the existing lib.js and Cors behavior. No nginx change.
Compiled JS is an immutable release artifact, not an unrelated binary in Git.
The production Cors dependency has CRLF bytes SHA b5ae196c1cf4bf9c2732383109e5d67475461de3788508cebd1f8ccc80c9685f;
its normalized content matches Git SHA9032ea22a8b4e15a9a1544783b44ef7b4f9ff61c7b97c9acc027068c1dcb2b3e.
The manifest guards the actual bytes. That dependency is not rewritten.

Use provider-widget-source.py check, create a protected source rollback backup
and snapshot protected file/public-config hashes, then apply-source with its
unique backup directory. This explicitly source-only manifest needs no new DB
dump because it performs no SQL/migrations/seed. Other manifests retain the
existing database-backup requirement. The route is published last; failed copy
restores only the approved payload. Rollback refuses post-release edits.

Before customer activation, verify stable/pinned body hashes and MIME/CORS/cache,
ETag304 and HEAD, invalid versions/query/post rejection, old lib.js hash,
public support-only configuration and private file hashes. Then return provider
READY with the exact artifact and coordinate the two-file host tag/CSP release
against its latest production commit. Do not claim live integration from mocks.

Interactive completion conditions, first-owner practical tour auto-start,
spotlight and removal of redundant success explanations are queued AFTER this
embed correction, not included in the payload.
