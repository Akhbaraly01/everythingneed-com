<?php
require __DIR__.'/vendor/autoload.php';
$app=require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$pools=[
'bookings'=>['bookings','id'],'chat_messages'=>['chat_messages','id'],'need_requests'=>['need_requests','id'],'orders'=>['orders','id'],'support_tickets'=>['support_tickets','id'],'vendor_withdrawals'=>['vendor_withdrawals','id'],'users'=>['users','id'],'vendors'=>['vendors','id'],'building_service_bookings'=>['building_service_bookings','id'],'service_workers'=>['service_workers','id'],'categories'=>['categories','slug'],'user_certificates'=>['user_certificates','certificate_number'],'user_certificate_ids'=>['user_certificates','id'],'companies'=>['companies','slug'],'need_items'=>['need_items','id'],'need_item_slugs'=>['need_items','slug'],'need_categories'=>['need_categories','slug'],'flights'=>['flights','id'],'flight_orders_pnr'=>['flight_orders','pnr'],'flight_orders'=>['flight_orders','id'],'restaurants'=>['restaurants','id'],'food_orders'=>['food_orders','id'],'cms_forms'=>['cms_forms','slug'],'aid_requests'=>['aid_requests','id'],'consultations'=>['consultations','id'],'doctors'=>['doctors','id'],'lab_tests'=>['lab_tests','id'],'lab_bookings'=>['lab_bookings','id'],'medicines'=>['medicines','id'],'healthcare_centers'=>['healthcare_centers','id'],'specialties'=>['doctors','specialization'],'hotels'=>['hotels','id'],'hotel_rooms'=>['hotel_rooms','id'],'hotel_reservations'=>['hotel_reservations','id'],'job_posts'=>['job_posts','id'],'job_applications'=>['job_applications','id'],'worker_profiles'=>['worker_profiles','id'],'courses'=>['courses','id'],'course_lessons'=>['course_lessons','id'],'quizzes'=>['quizzes','id'],'chat_conversations'=>['chat_conversations','id'],'need_cost_guides'=>['need_cost_guides','slug'],'cms_pages'=>['cms_pages','slug'],'medicine_orders'=>['medicine_orders','id'],'products_slugs'=>['products','slug'],'products_ids'=>['products','id'],'properties'=>['properties','id'],'rides'=>['rides','id'],'vehicles'=>['vehicle_listings','id'],'task_posts'=>['task_posts','id'],'tickets'=>['tickets','id'],'vendor_orders'=>['vendor_orders','id'],'vendor_services'=>['vendor_services','id'],'service_definitions'=>['service_definitions','id'],'wallet_transactions'=>['wallet_transactions','id'],'geo_names'=>['geo_cities','name'],'geo_codes'=>['geo_countries','code'],'reset_tokens'=>['password_reset_tokens','token']
];
$out=[];
foreach($pools as $name=>[$table,$col]){
 if(!preg_match('/^[a-z_]+$/',$table)||!preg_match('/^[a-z_]+$/',$col)) continue;
 $exists=Illuminate\Support\Facades\DB::select("select 1 from information_schema.columns where table_schema='public' and table_name=? and column_name=? limit 1",[$table,$col]);
 if(!$exists){$out[$name]=[];continue;}
 $order=($col==='id'?'id':$col);
 $rows=Illuminate\Support\Facades\DB::select("select $col as v from $table where $col is not null order by $order limit 3");
 $out[$name]=array_values(array_map(fn($r)=>(string)$r->v,$rows));
}
file_put_contents(__DIR__.'/tmp_param_values.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo 'pools '.count($out).' nonempty '.count(array_filter($out))."\n";
