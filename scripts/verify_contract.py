import os,sys,hashlib,json,re,collections,pathlib
root=pathlib.Path.cwd()
raw=pathlib.Path(sys.argv[1]).read_bytes()
live=json.loads(raw)
f=json.loads((root/'spec/operations.json').read_text())
assert hashlib.sha256(raw).hexdigest()==f['sha256']
print(f['source'],f['sha256'])
routes={(x.get('verb',x.get('method')),x['path']):x for x in f['operations']}
methods=(root/'src/Api/Operations.php').read_text()
totals=collections.Counter()
for path,items in live['paths'].items():
 for verb,op in items.items():
  route=routes.pop((verb.upper(),path))
  oid=op['operationId']
  assert route['id']==oid
  name=oid.split('-')[0]+''.join(part.title() for part in oid.split('-')[1:])
  assert methods.count('public function '+name+'(')==1,name
  args=op.get('parameters',[])
  assert set(route['query'])=={p['name'] for p in args if p['in']=='query'}
  assert set(route['ids'])=={p['name'] for p in args if p['in']=='path'}
  js=op.get('requestBody',{}).get('content',{}).get('application/json',{}).get('schema',{})
  assert set(route['body'])==set(js.get('properties',{}))
  assert set(route['required'])==set(js.get('required',[]))|{p['name'] for p in args if p['in']=='query' and p.get('required')}
  assert str(route['status']) in op['responses'] and 200<=route['status']<300
  totals[verb]+=1
  print(verb.upper(),path,name,route['status'],'OK')
assert not routes and sum(totals.values())==len(f['operations'])==177
print('paths',len(live['paths']),'operations',sum(totals.values()),dict(totals),'OK')
