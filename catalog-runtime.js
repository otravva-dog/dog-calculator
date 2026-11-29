/* Online product catalog; the bundled catalog remains available offline. */
const CatalogRuntime={
 version:null,published:new Map(),activeKeys:new Set(),running:null,
 cacheKey:'nutrition_catalog_v1:'+new URL('.',document.baseURI).pathname,
 validItem(item){const d=item?.data,u=item?.ui,c=u?.cooking;return item?.kind==='raw_food'&&/^[a-z][a-z0-9_]{0,79}$/.test(item.key)&&typeof d?.name==='string'&&d.name.length>0&&d.name.length<=400&&['kcal','p','f','c'].every(k=>Number.isFinite(d[k])&&d[k]>=0&&d[k]<=1000)&&(!u||(['protein','plants','extras'].includes(u.group)&&typeof u.category==='string'&&u.category.length<=140&&Object.hasOwn(FOOD_SPRITES,u.icon)&&typeof u.shortName==='string'&&u.shortName.length<=400&&(!c||(['heat','serve'].includes(c.processing)&&typeof c.note==='string'&&c.note.length<=2000&&(c.processing==='serve'||Number.isFinite(c.temperature)&&c.temperature>=50&&c.temperature<=100&&Number.isFinite(c.min)&&c.min>=1&&Number.isFinite(c.max)&&c.max>=c.min&&c.max<=2880)))));},
 register(item,publish=true){
  if(!this.validItem(item))return false;const key=item.key,u=item.ui;
  if(publish)this.published.set(key,structuredClone(item));catalog[key]={...structuredClone(item.data),...(u?{ui:structuredClone(u)}:{}),...(item.revision?{catalogRevision:item.revision}:{})};
  if(u){for(const list of [proteinKeys,plantKeys]){const belongs=u.group==='protein'?list===proteinKeys:u.group==='plants'?list===plantKeys:false;const index=list.indexOf(key);if(belongs&&index<0)list.push(key);else if(!belongs&&index>=0)list.splice(index,1);}let group=PRODUCT_GROUPS.find(g=>g[0]===u.category);if(!group){group=[u.category,[]];PRODUCT_GROUPS.push(group);}for(const g of PRODUCT_GROUPS)if(g!==group){const i=g[1].indexOf(key);if(i>=0)g[1].splice(i,1);}if(!group[1].includes(key))group[1].push(key);SHORT_PRODUCT_NAMES[key]=u.shortName;FOOD_SPRITES[key]=[...FOOD_SPRITES[u.icon]];}
  if(item.nutrients&&typeof item.nutrients==='object'&&!Array.isArray(item.nutrients)){const values={};for(const [code,value]of Object.entries(item.nutrients))if(/^[a-z][a-z0-9]{0,15}$/.test(code)&&(value===null||Number.isFinite(value)&&value>=0&&value<=1e8))values[code]=value;MICRO_DATA[key]={values};}
  return true;
 },
 registerSnapshots(recipeState){for(const row of recipeState.rows)if(row?.product&&this.validItem(row.product)&&row.product.key===row.key&&!Object.hasOwn(catalog,row.key))this.register(row.product,false);return true;},
 activate(recipeState){
  for(const key of this.activeKeys){const current=this.published.get(key);if(current)this.register(current,false);}this.activeKeys.clear();
  for(const row of recipeState.rows)if(row.product&&row.product.key===row.key&&this.validItem(row.product)){this.register(row.product,false);this.activeKeys.add(row.key);}
  this.fruits();
 },
 fruits(){if(typeof fruitKeys==='undefined')return;for(const [key,d]of Object.entries(catalog)){if(d.ui?.fruit&&!fruitKeys.includes(key))fruitKeys.push(key);}},
 snapshot(recipeState){
  this.activate(recipeState);for(const row of recipeState.rows){if(row.product)continue;const d=catalog[row.key];if(!d)continue;const category=PRODUCT_GROUPS.find(g=>g[1].includes(row.key))?.[0]||'Продукты';const spec=cookingSpec(row,recipeState),icon=d.ui?.icon||row.key;
   const ui=d.ui||{shortName:shortProductName(row.key),group:proteinKeys.includes(row.key)?'protein':['oil','wakame'].includes(row.key)?'extras':'plants',category,icon,fruit:fruitKeys.includes(row.key),...(spec?{cooking:{processing:spec.temp===null?'serve':'heat',temperature:spec.temp,min:spec.min,max:spec.max,note:spec.note||''}}:{})};
   row.product={kind:'raw_food',key:row.key,name:d.name,data:Object.fromEntries(['name','kcal','p','f','c','sourceNote'].filter(k=>d[k]!==undefined).map(k=>[k,d[k]])),ui:structuredClone(ui),nutrients:structuredClone(MICRO_DATA[row.key]?.values||{}),revision:d.catalogRevision||'bundled-33'};
  }
 },
 async refresh(){
  if(!/^https?:$/.test(location.protocol))return false;if(this.running)return this.running;
  this.running=(async()=>{const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),4000);try{const url=new URL('api/index.php',document.baseURI);url.searchParams.set('path','catalog');const response=await fetch(url,{credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!response.ok)return false;const data=await response.json();if(data.schemaVersion!==1||!Array.isArray(data.items)||data.items.length>5000)return false;const items=data.items.filter(i=>i.kind==='raw_food');if(!items.every(i=>this.validItem(i)))return false;if(this.version===data.version)return false;for(const item of items)this.register(item);this.version=data.version;try{localStorage.setItem(this.cacheKey,JSON.stringify({version:this.version,items}));}catch{}if(typeof onCatalogChanged==='function')onCatalogChanged();return true;}catch{return false;}finally{clearTimeout(timer);}})();try{return await this.running;}finally{this.running=null;}
 },
 restore(){for(const [key,d]of Object.entries(catalog))this.published.set(key,{kind:'raw_food',key,name:d.name,data:structuredClone(d),nutrients:structuredClone(MICRO_DATA[key]?.values||{})});try{const data=JSON.parse(localStorage.getItem(this.cacheKey)||'null');if(data&&Array.isArray(data.items)&&data.items.length<=5000&&data.items.every(i=>this.validItem(i))){for(const item of data.items)this.register(item);this.version=data.version;}}catch{}}
};
CatalogRuntime.restore();CatalogRuntime.ready=CatalogRuntime.refresh();
window.addEventListener('focus',()=>CatalogRuntime.refresh());
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible')CatalogRuntime.refresh();});
