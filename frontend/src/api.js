const API=(import.meta.env.VITE_API_URL||'http://127.0.0.1:8000/api').replace(/\/$/,'');
export function saveToken(token){if(token)sessionStorage.setItem('hunaarteen_token',token);else sessionStorage.removeItem('hunaarteen_token');}
export async function request(path,options={}){
 const headers=new Headers(options.headers||{});const token=sessionStorage.getItem('hunaarteen_token');
 if(token)headers.set('Authorization','Bearer '+token);
 if(options.body&&!(options.body instanceof FormData)&&!headers.has('Content-Type'))headers.set('Content-Type','application/json');
 const response=await fetch(API+path,{...options,headers});const type=response.headers.get('content-type')||'';
 if(type.includes('application/json')){const data=await response.json();if(!response.ok||data.success===false)throw new Error(data.message||'Request failed.');return data;}
 if(!response.ok)throw new Error('Request failed with status '+response.status+'.');return response.blob();
}
export function json(method,body){return{method,body:JSON.stringify(body)};}
