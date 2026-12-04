"""Run on the VPS after READY/apply. Synthetic help context only; cleanup is separate."""
import hashlib
import json
import pathlib
import urllib.error
import urllib.parse
import urllib.request
import uuid

token=pathlib.Path('/srv/apps/shopsbox/backend/var/private/sitewidget-help-token').read_text().strip()
base='https://sitewidget.ru'
actor={'publicKey':14,'profile':'shopsbox-owner','userId':'ef000000-0000-4000-8000-000000000001','storeId':'ef000000-0000-4000-8000-000000000002'}
paths=['/owner','/owner/store/settings','/owner/products','/owner/products/new','/owner/products/edit','/owner/media','/owner/store/pages','/owner/store/appearance','/owner/store/publication','/owner/inventory','/owner/buyers','/owner/notifications','/owner/exchange']
expected={'/owner/inventory':(50,38,15),'/owner/buyers':(51,39,16),'/owner/notifications':(52,40,17),'/owner/exchange':(53,41,18)}

def request(path,body=None,expected_status=200):
    headers={'Content-Type':'application/json'}
    if body is not None:headers['Authorization']='Bearer '+token
    req=urllib.request.Request(base+path,data=None if body is None else json.dumps(body,separators=(',',':')).encode(),headers=headers)
    try:
        with urllib.request.urlopen(req,timeout=25) as response:status=response.status;raw=response.read(524289)
    except urllib.error.HTTPError as error:status=error.code;raw=error.read(524289)
    if status!=expected_status:raise RuntimeError('Unexpected status '+str(status)+' at '+path.split('?')[0])
    if len(raw)>524288:raise RuntimeError('Oversized catalog/history')
    return json.loads(raw) if status==200 else None

catalogs={}
for path in paths:
    value=request('/api/help/catalog?'+urllib.parse.urlencode({'publicKey':14,'pathname':path}))
    assert set(value)=={'version','pathname','categories','articles','hints','tours'}
    assert value['version']==1 and value['pathname']==path and value['articles'] and value['tours']
    assert len(value['tours'])==(2 if path=='/owner' else 1)
    catalogs[path]=value

def snapshot(path,user=None):return request('/api/help/progress-read',{**actor,'pathname':path,**({'userId':user} if user else {})})

def send(path,event):return request('/api/help/event',{**actor,'pathname':path,'event':event})

steps=0
for path,(article,hint,tour_id) in expected.items():
    catalog=catalogs[path]
    assert [a['id'] for a in catalog['articles']]==[article] and [h['id'] for h in catalog['hints']]==[hint]
    tour=catalog['tours'][0];assert tour['id']==tour_id and tour['screen'] is None
    revision=hashlib.sha256(json.dumps([{k:s[k] for k in ['id','selector','position']} for s in tour['steps']],separators=(',',':')).encode()).hexdigest()
    state=snapshot(path);row=state['tours'][0];assert row['stateVersion']==0 and row['revision']==revision
    def event(kind,step,version):return {'eventId':str(uuid.uuid4()),'event':kind,'objectId':tour_id,'stepId':step,'revision':revision,'expectedStateVersion':version}
    ack=send(path,event('tour_started',tour['steps'][0]['id'],row['stateVersion']))
    stale=event('tour_started',tour['steps'][0]['id'],0)
    request('/api/help/event',{**actor,'pathname':path,'event':stale},409)
    for step in tour['steps']:
        ack=send(path,event('tour_step_viewed',step['id'],ack['progress']['tours'][0]['stateVersion']));steps+=1
    assert snapshot(path)['tours'][0]['stepId']==tour['steps'][-1]['id']
    final=event('tour_completed',tour['steps'][-1]['id'],ack['progress']['tours'][0]['stateVersion'])
    complete=send(path,final);assert complete==send(path,final) and snapshot(path)['tours'][0]['completed'] is True
    other=snapshot(path,'ef000000-0000-4000-8000-000000000003');assert other['contextKey']!=state['contextKey'] and other['tours'][0]['stateVersion']==0
    opened={'eventId':str(uuid.uuid4()),'event':'article_opened','objectId':article,'stepId':None,'revision':None,'expectedStateVersion':None}
    assert send(path,opened)['progress']['articles'][0]['lastViewedAt'] is not None
assert steps==21
print('PASS13livecatalogs/new4IDs,21steps/persistentcompletion/idempotency/stale409/userisolation/article receipts; synthetic context only.')
