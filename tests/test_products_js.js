const fs=require('fs');
const src=fs.readFileSync(require('path').join(__dirname,'..','blocksy-child-techstore','assets','js','products-admin.js'),'utf8');
function mkrow(status,qty){const st={name:'p[1][stock_status]',value:status},q={name:'p[1][qty]',value:qty};
 const row={attrs:{},setAttribute(k,v){this.attrs[k]=v},getAttribute(k){return this.attrs[k]||null},classList:{add(){}},querySelector(s){return s.includes('stock_status')?st:s.includes('[qty]')?q:null},querySelectorAll(){return[]}};
 st.closest=q.closest=()=>row; return {row,st,q};}
let handlers={};
const form={addEventListener(t,f){handlers[t]=handlers[t]||[];handlers[t].push(f)},querySelector(){return null},querySelectorAll(){return[]}};
global.window={tsProducts:{rates:{},msg:{}},tsPriceCalc:null,sessionStorage:{getItem(){return null},setItem(){},removeItem(){}},setTimeout};
global.document={getElementById(id){return id==='ts-products-wrap'?{classList:{toggle(){},contains(){return false}}}:id==='ts-products-form'?form:null},body:{classList:{toggle(){}}},addEventListener(){}};
eval(src);
function fire(el,type){handlers[type].forEach(h=>h({target:el,type}))}
function t(n,ok){console.log((ok?'ok   ':'FAIL ')+n);if(!ok)process.exitCode=1}
let a=mkrow('instock','');a.st.value='outofstock';fire(a.st,'change');t('epuizat -> qty 0',a.q.value==='0');
a=mkrow('outofstock','0');a.st.value='instock';fire(a.st,'change');t('in stoc cu 0 -> qty gol',a.q.value==='');
a=mkrow('instock','5');a.st.value='instock';fire(a.st,'change');t('in stoc cu 5 pastreaza 5',a.q.value==='5');
a=mkrow('outofstock','0');a.q.value='7';fire(a.q,'change');t('qty 7 -> in stoc',a.st.value==='instock');
a=mkrow('instock','5');a.q.value='0';fire(a.q,'change');t('qty 0 -> epuizat',a.st.value==='outofstock');
a=mkrow('onbackorder','0');a.q.value='0';fire(a.q,'change');t('qty 0 pastreaza precomanda',a.st.value==='onbackorder');
a=mkrow('instock','5');a.st.value='onbackorder';fire(a.st,'change');t('precomanda -> qty 0',a.q.value==='0');
a=mkrow('instock','5');a.q.value='';fire(a.q,'change');t('qty gol nu schimba starea',a.st.value==='instock');
a=mkrow('instock','');a.st.value='outofstock';fire(a.st,'input');t('input (nu change) nu sincronizeaza',a.q.value==='');
t('rand marcat modificat',a.row.attrs['data-dirty']==='1');
