import hashlib
import json
import pathlib
import urllib.error
import urllib.parse
import urllib.request
import uuid

BASE='https://sitewidget.ru'
token=pathlib.Path('/srv/apps/shopsbox/backend/var/private/sitewidget-help-token').read_text().strip()
actor={'publicKey':14,'profile':'shopsbox-owner','pathname':'/owner','userId':'f0000000-0000-4000-8000-000000000001','storeId':'f0000000-0000-4000-8000-000000000002'}
def request(path,body=None,auth=None,expected=200):
    headers={'Content-Type':'application/json'}
    if auth is not None:headers['Authorization']='Bearer '+auth
    req=urllib.request.Request(BASE+path,data=None if body is None else json.dumps(body,separators=(',',':')).encode(),headers=headers)
    try:
        with urllib.request.urlopen(req,timeout=25) as response:status=response.status;data=response.read(524289)
    except urllib.error.HTTPError as error:status=error.code;data=error.read(524289)
    if status!=expected:raise RuntimeError('Unexpected API status '+str(status)+' for '+path.split('?')[0])
    if len(data)>524288:raise RuntimeError('Oversized response')
    return json.loads(data) if status==200 else None

paths=['/owner','/owner/store/settings','/owner/products','/owner/products/new','/owner/products/edit','/owner/media','/owner/store/pages','/owner/store/appearance','/owner/store/publication']
catalogs={}
for path in paths:
    value=request('/api/help/catalog?'+urllib.parse.urlencode({'publicKey':14,'pathname':path}))
    assert value['version']==1 and value['pathname']==path and value['articles'] and value['tours']
    assert set(value)=={'version','pathname','categories','articles','hints','tours'}
    catalogs[path]=value
request('/api/help/catalog?publicKey=14&pathname=%2Funknown',expected=400)
request('/api/help/catalog?publicKey=14&pathname=%2Fowner&userId=x',expected=400)
snapshot=request('/api/help/progress-read',actor,token)
request('/api/help/progress-read',actor,expected=401)
request('/api/help/progress-read',actor,'b'*64,expected=401)
tour=next(t for t in catalogs['/owner']['tours'] if t['id']==5)
row=next(t for t in snapshot['tours'] if t['id']==5)
revision=hashlib.sha256(json.dumps([{k:s[k] for k in ['id','selector','position']} for s in tour['steps']],separators=(',',':')).encode()).hexdigest()
assert row['revision']==revision and row['stateVersion']==0
def event(kind,step,state,expected=200):
    payload={'eventId':str(uuid.uuid4()),'event':kind,'objectId':5,'stepId':step,'revision':revision,'expectedStateVersion':state}
    return request('/api/help/event',{**actor,'event':payload},token,expected)
first=event('tour_started',tour['steps'][0]['id'],0)
event('tour_step_viewed',tour['steps'][0]['id'],first['progress']['tours'][0]['stateVersion'] if first['progress']['tours'][0]['id']==5 else next(t for t in first['progress']['tours'] if t['id']==5)['stateVersion'])
saved=request('/api/help/progress-read',actor,token)
assert next(t for t in saved['tours'] if t['id']==5)['stepId']==tour['steps'][0]['id']
event('tour_started',tour['steps'][0]['id'],0,409)
other=request('/api/help/progress-read',{**actor,'userId':'f0000000-0000-4000-8000-000000000003'},token)
assert other['contextKey']!=saved['contextKey'] and all(t['stateVersion']==0 for t in other['tours'])
article=catalogs['/owner']['articles'][0]['id']
receipt={'eventId':str(uuid.uuid4()),'event':'article_opened','objectId':article,'stepId':None,'revision':None,'expectedStateVersion':None}
ack=request('/api/help/event',{**actor,'event':receipt},token)
assert next(a for a in ack['progress']['articles'] if a['id']==article)['lastViewedAt'] is not None
assert request('/api/help/event',{**actor,'event':receipt},token)==ack
print('PASS: 9 live catalogs/schema, strict parameters, missing/wrong bearer, persistent resume, actor isolation, stale409, article receipt/idempotency; introId5.')
