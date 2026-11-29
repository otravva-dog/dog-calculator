import urllib.request,urllib.error,urllib.parse,http.cookiejar,json,uuid,csv,io,subprocess
import os
from pathlib import Path
ORIGIN=os.environ.get('NUTRITION_ADMIN_TEST_URL','http://127.0.0.1:8800')
assert os.environ.get('NUTRITION_TESTING')=='1' and urllib.parse.urlparse(ORIGIN).hostname=='127.0.0.1','Synthetic localhost test only'
PRIVATE=os.environ['NUTRITION_TEST_PRIVATE']
ROOT=Path(__file__).resolve().parents[1]
BASE=ORIGIN+'/api/index.php?path='
class Client:
 def __init__(self):self.http=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()));self.csrf=None
 def request(self,path,method='GET',data=None,expect=200,headers=None,raw=False):
  h={'Content-Type':'application/json','Origin':ORIGIN,**(headers or {})}
  if self.csrf and 'X-CSRF-Token' not in h:h['X-CSRF-Token']=self.csrf
  req=urllib.request.Request(BASE+path,data=json.dumps(data,ensure_ascii=False).encode() if data is not None else None,method=method,headers=h)
  try:
   with self.http.open(req) as r:status=r.status;content=r.read()
  except urllib.error.HTTPError as e:status=e.code;content=e.read()
  assert status==expect,(path,status,expect,content[:300]);value=content if raw else json.loads(content) if content else None
  if isinstance(value,dict) and value.get('csrf'):self.csrf=value['csrf']
  return value

def login(name,password):
 c=Client();c.request('session');c.request('auth/login','POST',{'username':name,'password':password});return c
anon=Client();anon.request('session');anon.request('admin/catalog',expect=401)
normal=login('other-fixture','test-password-12345');assert not normal.request('session')['features']['catalogAdmin'];normal.request('admin/catalog',expect=403);normal.request('admin/catalog/preview','POST',{'kind':'csv','csv':'x'},expect=403)
a=login('legacy-fixture','1234');b=login('legacy-fixture','1234');assert a.request('session')['features']['catalogAdmin']
base=a.request('catalog');initial=len(base['items']);old=a.request('recipes')['recipes'];template=a.request('admin/catalog/template',raw=True);assert template.startswith(b'\xef\xbb\xbf');assert 'Название' in template.decode('utf-8-sig')
suffix=uuid.uuid4().hex[:7]
product={'key':'test_csv_'+suffix,'name':'Тест CSV '+suffix,'shortName':'Тестовая индейка','group':'Белок','category':'Индейка','kcal':'123,5','protein':'20,2','fat':'4,3','carbs':'0','icon':'turkey_thigh','processing':'Нагрев','temperature':'73','minutesMin':'60','minutesMax':'90','source':'Синтетические тестовые данные','micro_ca':'0,012'}
second={**product,'key':'test_csv_second_'+suffix,'name':'Тест CSV второй '+suffix,'category':'Говядина','icon':'beef_tenderloin','temperature':'62','minutesMin':'120','minutesMax':'120'}
headers={'key':'Код','name':'Название','shortName':'Короткое название','group':'Раздел','category':'Группа','kcal':'Ккал','protein':'Белки','fat':'Жиры','carbs':'Углеводы','icon':'Иконка','processing':'Обработка','temperature':'Температура','minutesMin':'Время от','minutesMax':'Время до','source':'Источник','micro_ca':'Кальций, г'}
def csv_text(rows):
 s=io.StringIO();s.write('\ufeff');writer=csv.writer(s,delimiter=';');writer.writerow([headers[k] for k in product]);writer.writerows([[row[k] for k in product] for row in rows]);return s.getvalue()
text=csv_text([product,second]);p=a.request('admin/catalog/preview','POST',{'kind':'csv','csv':text});assert p['canPublish'] and p['total']==2;assert len(a.request('catalog')['items'])==initial
bad=csv_text([product,{**second,'fat':'-2'}]);p=a.request('admin/catalog/preview','POST',{'kind':'csv','csv':bad});assert p['errors']==1 and not p['canPublish'];a.request('admin/catalog/publish','POST',{'csv':bad,'token':p['token']},expect=400);assert len(a.request('catalog')['items'])==initial
p=a.request('admin/catalog/preview','POST',{'kind':'csv','csv':text});a.request('admin/catalog/publish','POST',{'csv':text+'\n','token':p['token']},expect=409)
third={**product,'key':'test_manual_'+suffix,'name':'Тест карточка '+suffix};q=b.request('admin/catalog/preview','POST',{'kind':'product','product':third});b.request('admin/catalog/publish','POST',{'product':third,'token':q['token']},expect=201)
a.request('admin/catalog/publish','POST',{'csv':text,'token':p['token']},expect=409)
p=a.request('admin/catalog/preview','POST',{'kind':'csv','csv':text});created=a.request('admin/catalog/publish','POST',{'csv':text,'token':p['token']},expect=201);assert created['created']==2;a.request('admin/catalog/publish','POST',{'csv':text,'token':p['token']},expect=409)
dup=a.request('admin/catalog/preview','POST',{'kind':'csv','csv':text});assert dup['errors']==2 and not dup['canPublish']
current=a.request('catalog');assert len(current['items'])==initial+3 and current['version']!=base['version'];item=next(i for i in current['items'] if i['key']==product['key']);assert item['data']['kcal']==123.5 and item['ui']['cooking']['temperature']==73 and item['nutrients']['ca']==.012 and item['nutrients']['i'] is None
assert a.request('recipes')['recipes']==old
r=subprocess.run([os.environ.get('PHP_BIN','php'),str(ROOT/'tools/import-catalog.php'),'--private='+PRIVATE,'--apply'],capture_output=True,text=True);assert r.returncode==0,r.stderr;assert a.request('catalog')['version']==current['version']
a.request('admin/catalog/preview','POST',{'kind':'csv','csv':text},headers={'Origin':'http://evil.invalid'},expect=403);a.request('admin/catalog/preview','POST',{'kind':'csv','csv':text},headers={'X-CSRF-Token':'bad'},expect=403)
from pathlib import Path
if os.environ.get('NUTRITION_ARTIFACT_DIR'):
 Path(os.environ['NUTRITION_ARTIFACT_DIR']).mkdir(parents=True,exist_ok=True)
 Path(os.environ['NUTRITION_ARTIFACT_DIR'],'api-fixture.json').write_text(json.dumps({'item':item,'second':second,'initial':initial},ensure_ascii=False))
print('PASS MySQL admin/CSV: access, CSRF/Origin, preview without writes, all-or-nothing validation, file tampering, stale preview, duplicate keys/names, one-use commit, nutrient unknowns, existing recipe preservation, seed import preservation.')
