#!/usr/bin/env python3
"""Capture/compare the anonymous public key14 configuration; no chat/SMS/event calls."""
import argparse
import hashlib
import json
import os
import pathlib
import urllib.request

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs):
        raise RuntimeError('Unexpected public API redirect')

def configuration():
    request=urllib.request.Request('https://sitewidget.ru/api/configuration?publicKey=14&pathname=%2F',headers={'Origin':'https://shopsbox.ru','User-Agent':'SiteWidget-operations-release-check/1.0'})
    with urllib.request.build_opener(NoRedirect).open(request,timeout=25) as response:
        if response.status!=200:raise RuntimeError('Public configuration unavailable')
        raw=response.read(524289)
    if len(raw)>524288:raise RuntimeError('Oversized public configuration')
    value=json.loads(raw)
    if value.get('modules')!=['support'] or value.get('run')!=1:raise RuntimeError('Public widget is not support-only')
    return value

def main():
    os.umask(0o077)
    parser=argparse.ArgumentParser(description=__doc__);parser.add_argument('operation',choices=['capture','compare']);parser.add_argument('file',type=pathlib.Path);args=parser.parse_args()
    if args.file.resolve()!=args.file or not str(args.file).startswith('/srv/backups/sitewidget/'):raise RuntimeError('Canonical protected backup file required')
    current=configuration()
    if args.operation=='capture':
        with args.file.open('x',encoding='utf-8') as output:json.dump(current,output,ensure_ascii=False,indent=2)
        args.file.chmod(0o600)
    elif json.loads(args.file.read_text())!=current:raise RuntimeError('Public configuration changed')
    print('PASS: public support-only configuration; '+args.operation+'; SHA256 '+hashlib.sha256(json.dumps(current,sort_keys=True,separators=(',',':')).encode()).hexdigest())

if __name__=='__main__':main()
