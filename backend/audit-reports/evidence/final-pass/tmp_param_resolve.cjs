const fs=require('fs');
const v=require('./tmp_param_values.json');
const routes=fs.readFileSync('tmp_param_uris.txt','utf8').trim().split(/\r?\n/).filter(Boolean);
const skip=new Set(['/email/verify/{id}/{hash}','/stripe/payment/{id}','/flights/boarding-pass/{pnr}','/flights/confirmation/{booking}','/forms/{slug}','/healthcare/appointments/{id}','/needs/cost-guides/{slug}','/admin/payouts/{id}','/reset-password/{token}']);
const map={
'/account/bookings/{id}':['building_service_bookings'],'/account/messages/{id}':['chat_messages'],'/account/needs/{id}':['need_requests'],'/account/orders/{id}':['food_orders'],'/account/support/{id}':['tickets'],
'/admin/orders/{id}':['food_orders'],'/admin/payouts/{id}':['wallets'],'/admin/support/{id}':['tickets'],'/admin/users/{id}':['users'],'/admin/vendors/{id}':['vendors'],
'/building-services/bookings/{id}':['building_service_bookings'],'/building-services/workers/{id}':['service_workers'],
'/categories/{key}':['categories'],'/certificates/verify/{code}':['user_certificates'],'/companies/{slug}':['companies'],
'/deals/{id}':['need_items'],'/deals/{slug}':['need_item_slugs'],'/deals/category/{slug}':['need_categories'],
'/experts/{id}':['users'],'/experts/{id}/book':['users'],
'/flights/{id}':['flights'],'/flights/boarding-pass/{pnr}':['flight_orders_pnr'],'/flights/book/{flight}':['flights'],'/flights/confirmation/{booking}':['flight_orders'],
'/food/{id}':['restaurants'],'/food/orders/{id}':['food_orders'],'/forms/{slug}':['cms_forms'],
'/healthcare/aid/{id}':['aid_requests'],'/healthcare/appointments/{id}':['consultations'],'/healthcare/labs/{id}':['lab_tests'],'/healthcare/labs/{id}/book':['lab_tests'],'/healthcare/labs/bookings/{id}':['lab_bookings'],'/healthcare/pharmacy/products/{id}':['medicines'],'/healthcare/providers/{id}':['doctors'],'/healthcare/specialty/{specialty}':['specialties'],
'/hotels/bookings/{id}':['hotel_reservations'],'/jobs/applications/{id}':['job_applications'],'/job-seekers/request/{worker}':['worker_profiles'],
'/learn/categories/{slug}':['categories'],'/learn/certificates/{id}':['user_certificate_ids'],'/learn/certificates/{id}/download':['user_certificate_ids'],'/learn/courses/{courseId}/lessons/{lessonId}':['courses','course_lessons'],'/learn/courses/{courseId}/quiz':['courses'],'/learn/courses/{courseId}/quiz/{quizId}':['courses','quizzes'],'/learn/instructors/{id}':['users'],'/learn/watch/{id}':['course_lessons'],
'/messages/{id}':['chat_conversations'],'/needs/{category}/{id}':['need_categories','need_requests'],'/needs/{slug}':['need_categories'],'/needs/cost-guides/{slug}':['need_cost_guides'],'/needs/requests/{id}':['need_requests'],
'/p/{slug}':['cms_pages'],'/pharmacy/orders/{id}':['medicine_orders'],'/pharmacy/orders/{id}/confirmation':['medicine_orders'],'/pharmacy/products/{id}':['medicines'],'/products/{slug}':['products_slugs'],'/products/{slug}/reviews':['products_slugs'],'/products/{slug}/vendor':['products_slugs'],
'/properties/{id}':['properties'],'/properties/{id}/inquiry':['properties'],'/reset-password/{token}':['reset_tokens'],'/services/{id}':['service_definitions'],'/stores/{id}':['vendors'],
'/tasks/{id}':['task_posts'],'/tasks/{id}/submit':['task_posts'],'/taxa/{group}':['categories'],'/taxa/{group}/{category}':['categories','categories'],'/taxa/{group}/{category}/{name}':['geo_codes','categories','geo_names'],'/tickets/{id}':['tickets'],'/transportation/tracking/{id}':['rides'],
'/vehicles/{id}':['vehicles'],'/vehicles/{id}/enquiry':['vehicles'],'/vehicles/{id}/inspection':['vehicles'],'/vendor/orders/{id}':['food_orders'],'/vendor/products/{id}/edit':['products_ids'],'/vendor/services/{id}/edit':['service_definitions'],'/wallet/transactions/{id}':['wallets']
};
const prefixRules=[
[/^\/healthcare\/doctors\//,['doctors']],[/^\/hotels\//,['hotels']],[/^\/jobs\//,['job_posts']],[/^\/job-seekers\//,['worker_profiles']],[/^\/learn\/courses\//,['courses']],[/^\/learn\//,['courses']],[/^\/needs\/my-needs\//,['need_requests']],[/^\/orders\//,['orders']],[/^\/real-estate\//,['properties']],[/^\/vendors\//,['vendors']],[/^\/food\//,['restaurants']]
];
const generic=['users','orders','products_ids','need_requests','service_definitions','vendors','courses','hotels','doctors','job_posts','tickets','properties'];
const genericSlug=['products_slugs','need_categories','categories','vendors','companies','need_item_slugs','cms_pages'];
function poolsFor(uri){
 if(map[uri])return map[uri];
 for(const [re,p] of prefixRules)if(re.test(uri))return p;
 const names=[...uri.matchAll(/\{(\w+)\}/g)].map(m=>m[1]);
 return names.map(n=>/slug|key|code|pnr|token|specialty|flight|booking|worker|flight/i.test(n)?(n==='slug'?genericSlug[0]:generic[0]):generic[0]);
}
const resolved=[];const unresolved=[];const skipped=[];
for(const uri of routes){
 if(skip.has(uri)){skipped.push(uri);continue;}
 const names=[...uri.matchAll(/\{(\w+)\}/g)].map(m=>m[1]);
 const pools=poolsFor(uri);
 let out=uri;let ok=true;
 names.forEach((name,i)=>{
  const pool=pools[i]||pools[0]||'users';
  const arr=v[pool]||[];
  if(!arr.length){ok=false;return;}
  let value=String(arr[0]);
  if(uri.startsWith('/taxa/'))value=value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
  out=out.replace('{'+name+'}',encodeURIComponent(value).replace(/'/g,'%27'));
 });
 if(!ok){unresolved.push(uri+' -> '+JSON.stringify(pools));continue;}
 resolved.push(out);
}
fs.writeFileSync('tmp_param_resolved.txt',resolved.join('\n')+'\n');
console.log('routes',routes.length,'resolved',resolved.length,'skipped',skipped.length,'unresolved',unresolved.length);
if(unresolved.length)console.log('UNRESOLVED\n'+unresolved.join('\n'));
if(skipped.length)console.log('SKIPPED '+skipped.join(' '));
console.log('SAMPLE\n'+resolved.slice(0,20).join('\n'));
