<?php
// Deterministic connector regression tests. HTTP, WP-Cron and storage are test doubles;
// no network, database, credentials or installed WordPress site is accessed.
// Run: php wordpress/tests/ai-pro-max.php
namespace {
    if (PHP_SAPI !== 'cli') { exit; }
    define('ABSPATH', __DIR__.'/');
    define('NEWPRESS_AI_URL', 'https://newpress.example');
    define('NEWPRESS_AI_TOKEN', str_repeat('t',40));
    class WP_Error {
        private $code; private $message;
        function __construct($code,$message) { $this->code=$code; $this->message=$message; }
        function get_error_code() { return $this->code; }
        function get_error_message() { return $this->message; }
    }
    function is_wp_error($value) { return $value instanceof WP_Error; }
    function wp_slash($value) { return is_array($value)?array_map('wp_slash',$value):(is_string($value)?addslashes($value):$value); }
    function wp_unslash($value) { return is_array($value)?array_map('wp_unslash',$value):(is_string($value)?stripslashes($value):$value); }
    function sanitize_text_field($text) { return trim(strip_tags($text)); }
    function sanitize_textarea_field($text) { return trim(strip_tags($text)); }
    function sanitize_title($text) { return trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/','-',$text)),'-'); }
}
namespace NewPress\AIProMax {
    function check($ok,$message) { if (!$ok) { throw new \RuntimeException($message); } }
    function reset_test($type='post') {
        $GLOBALS['qa']=['posts'=>[1=>(object)['ID'=>1,'post_type'=>$type,'post_status'=>'publish','post_title'=>'Original title','post_content'=>'Original content','post_excerpt'=>'','post_name'=>'original-title']], 'meta'=>[], 'terms'=>[], 'cron'=>[], 'http'=>[], 'writes'=>0, 'term_writes'=>0, 'clock'=>1700000000, 'uuid'=>0, 'auto'=>true, 'schedule_ok'=>true, 'http_handler'=>null, 'write_handler'=>null, 'categories'=>[(object)['term_id'=>7,'name'=>'Category']], 'hooks'=>[]];
        unset($GLOBALS['np_ai_writing']);
    }
    function time() { return $GLOBALS['qa']['clock']; }
    function add_action($hook,$callback,$priority=10,$args=1) { $GLOBALS['qa']['hooks'][$hook][]=[$callback,$args]; }
    function add_filter($hook,$callback,$priority=10,$args=1) { add_action($hook,$callback,$priority,$args); }
    function get_post($id) { return isset($GLOBALS['qa']['posts'][$id])?clone $GLOBALS['qa']['posts'][$id]:null; }
    function clean_post_cache($id) {}
    function get_post_meta($id,$key,$single=true) { return $GLOBALS['qa']['meta'][$id][$key]??''; }
    function add_post_meta($id,$key,$value,$unique=false) {
        if ($unique && isset($GLOBALS['qa']['meta'][$id][$key])) { return false; }
        $GLOBALS['qa']['meta'][$id][$key]=\wp_unslash($value); return true;
    }
    function update_post_meta($id,$key,$value,$prev='') {
        // Match the core metadata API's SQL condition on the serialized previous value.
        if ($prev!=='' && get_post_meta($id,$key)!==$prev) { return false; }
        $GLOBALS['qa']['meta'][$id][$key]=\wp_unslash($value); return true;
    }
    function get_option($key,$default=false) {
        if ($key==='np_ai_types') { return ['post','product','book']; }
        if ($key==='np_ai_auto') { return $GLOBALS['qa']['auto']; }
        if (strpos($key,'default_')===0) { return 1; }
        return $default;
    }
    function get_post_types($args=[],$output='names') { return ['post'=>'post','product'=>'product','book'=>'book']; }
    function get_object_taxonomies($type,$output) {
        $names=['post'=>['category','post_tag'],'product'=>['product_cat','product_tag'],'book'=>['genre','book_tag']][$type];
        return [$names[0]=>(object)['public'=>true,'hierarchical'=>true],$names[1]=>(object)['public'=>true,'hierarchical'=>false]];
    }
    function wp_get_object_terms($id,$tax,$args=[]) { return $GLOBALS['qa']['terms'][$id][$tax]??[]; }
    function has_term($term,$tax,$post) { return (bool)wp_get_object_terms($post->ID,$tax); }
    function get_terms($args) { return $GLOBALS['qa']['categories']; }
    function term_exists($term,$tax) { return $term===7?['term_id'=>7]:null; }
    function wp_is_post_revision($id) { return false; }
    function wp_generate_uuid4() { return sprintf('00000000-0000-4000-8000-%012d',++$GLOBALS['qa']['uuid']); }
    function wp_json_encode($data,$flags=0,$depth=512) { return json_encode($data,$flags,$depth); }
    function wp_parse_url($url,$component=-1) { return parse_url($url,$component); }
    function home_url() { return 'https://wordpress.example/blog'; }
    function wp_html_excerpt($text,$length,$more) {
        $text=trim(preg_replace('/[\r\n\t ]+/',' ',strip_tags($text)));
        preg_match('/\A.{0,'.(int)$length.'}/us',$text,$match);
        $excerpt=preg_replace('/&[^;\s]{0,6}$/','',$match[0]??'');
        return $text!==$excerpt?trim($excerpt).$more:$excerpt;
    }
    function wp_strip_all_tags($text) { return strip_tags($text); }
    function cron_key($hook,$args) { return $hook.'/'.serialize($args); }
    function wp_next_scheduled($hook,$args) { return $GLOBALS['qa']['cron'][cron_key($hook,$args)]??false; }
    function wp_schedule_single_event($when,$hook,$args,$error=false) {
        if (!$GLOBALS['qa']['schedule_ok']) { return new \WP_Error('schedule_event_false','blocked'); }
        if (wp_next_scheduled($hook,$args)) { return new \WP_Error('duplicate_event','duplicate'); }
        $GLOBALS['qa']['cron'][cron_key($hook,$args)]=$when; return true;
    }
    function wp_unschedule_event($when,$hook,$args) { unset($GLOBALS['qa']['cron'][cron_key($hook,$args)]); return true; }
    function wp_clear_scheduled_hook($hook,$args) { unset($GLOBALS['qa']['cron'][cron_key($hook,$args)]); return true; }
    function wp_safe_remote_request($url,$args) {
        $GLOBALS['qa']['http'][]=[$url,$args];
        check($args['timeout']===12 && $args['redirection']===0 && $args['limit_response_size']===65536,'unbounded HTTP request');
        $result=$GLOBALS['qa']['http_handler']?$GLOBALS['qa']['http_handler']($url,$args):['status'=>'succeeded','result'=>['Excerpt'=>'AI summary','Tags'=>['AI'],'Slug'=>'generated-slug','CategoryID'=>7]];
        return \is_wp_error($result)?$result:['response'=>['code'=>200],'body'=>wp_json_encode($result)];
    }
    function wp_remote_retrieve_response_code($response) { return $response['response']['code']; }
    function wp_remote_retrieve_body($response) { return $response['body']; }
    function wp_update_post($update,$error=false) {
        $GLOBALS['qa']['writes']++;
        if ($GLOBALS['qa']['write_handler']) { $GLOBALS['qa']['write_handler'](); }
        $update=\wp_unslash($update);
        foreach ($update as $key=>$value) { if ($key!=='ID') { $GLOBALS['qa']['posts'][$update['ID']]->$key=$value; } }
        return $update['ID'];
    }
    function wp_set_object_terms($id,$terms,$tax) { $GLOBALS['qa']['term_writes']++; $GLOBALS['qa']['terms'][$id][$tax]=$terms; return $terms; }
    function current_job() { return get_post_meta(1,'_np_ai_job'); }
    function dispatch() {
        $job=current_job();
        $GLOBALS['qa']['clock']=max(time(),$job['next']??time());
        wp_clear_scheduled_hook('np_ai_dispatch',job_args(1,$job));
        tick(1,$job['rev'],$job['request']??'');
    }
    reset_test();
    require dirname(__DIR__).'/newpress-ai-pro-max/newpress-ai-pro-max.php';

    $tests=[];
    foreach (['post','product','book'] as $type) {
        $tests['round trip '.$type]=function() use($type) {
            reset_test($type); queue(1,true); dispatch();
            check(current_job()['state']==='done','job did not finish');
            check(get_post(1)->post_excerpt==='AI summary' && get_post(1)->post_name==='generated-slug','metadata was not applied');
            check(wp_get_object_terms(1,taxonomy_for($type,true))===[7],'wrong category taxonomy');
            check(wp_get_object_terms(1,taxonomy_for($type,false))===['AI'],'wrong tag taxonomy');
            check(count($GLOBALS['qa']['cron'])===0,'completed job kept polling');
        };
    }
    $tests['duplicate cron cannot dispatch or apply twice']=function() {
        reset_test(); queue(1,true);
        $GLOBALS['qa']['http_handler']=function() {
            $job=current_job(); tick(1,$job['rev'],$job['request']);
            return ['status'=>'succeeded','result'=>['Excerpt'=>'Once']];
        };
        $GLOBALS['qa']['write_handler']=function() { $job=current_job(); tick(1,$job['rev'],$job['request']); };
        dispatch();
        check(count($GLOBALS['qa']['http'])===1 && $GLOBALS['qa']['writes']===1,'duplicate execution reached the provider or storage');
        check(current_job()['state']==='done','duplicate cron damaged final state');
    };
    $tests['superseded response cannot write']=function() {
        reset_test(); queue(1,true); $old=current_job();
        $GLOBALS['qa']['http_handler']=function() {
            $failed=current_job(); $failed['state']='failed'; $GLOBALS['qa']['meta'][1]['_np_ai_job']=$failed;
            queue(1,true);
            return ['status'=>'succeeded','result'=>['Excerpt'=>'Old response']];
        };
        dispatch();
        check($GLOBALS['qa']['writes']===0 && get_post(1)->post_excerpt==='','old worker wrote content');
        check(current_job()['state']==='queued' && current_job()['request']!==$old['request'],'old worker overwrote new request');
    };
    $tests['concurrent human edit is preserved']=function() {
        reset_test(); queue(1,true);
        $GLOBALS['qa']['http_handler']=function() {
            $GLOBALS['qa']['posts'][1]->post_excerpt='Human edit';
            return ['status'=>'succeeded','result'=>['Excerpt'=>'Late response']];
        };
        dispatch();
        check(current_job()['state']==='stale' && get_post(1)->post_excerpt==='Human edit' && $GLOBALS['qa']['writes']===0,'human edit overwritten');
    };
    $tests['malformed fields cause no partial writes']=function() {
        foreach ([['Tags'=>'not-an-array'],['Tags'=>[['nested']]],['Excerpt'=>[]],['CategoryID'=>['bad']],['Slug'=>12]] as $bad) {
            reset_test(); queue(1,true);
            $GLOBALS['qa']['http_handler']=function() use($bad) { return ['status'=>'succeeded','result'=>array_merge(['Excerpt'=>'Do not write'],$bad)]; };
            dispatch();
            check(current_job()['state']==='failed' && $GLOBALS['qa']['writes']===0 && $GLOBALS['qa']['term_writes']===0,'invalid payload partially applied');
        }
    };
    $tests['missing ticket stops polling']=function() {
        reset_test(); queue(1,true); $GLOBALS['qa']['http_handler']=function() { return ['status'=>'queued']; }; dispatch();
        check(current_job()['state']==='failed' && count($GLOBALS['qa']['cron'])===0,'missing ticket kept polling');
    };
    $tests['running poll may retain its ticket']=function() {
        reset_test(); queue(1,true);
        $GLOBALS['qa']['http_handler']=function($url,$args) { return $args['method']==='POST'?['status'=>'queued','ticket'=>str_repeat('a',64)]:['status'=>'running']; };
        dispatch(); dispatch();
        check(current_job()['state']==='queued' && current_job()['polls']===2 && current_job()['ticket']===str_repeat('a',64),'poll forgot its ticket');
        check($GLOBALS['qa']['http'][1][1]['method']==='GET','poll resubmitted the document');
    };
    $tests['acknowledgement follows a durable local result']=function() {
        reset_test(); queue(1,true);
        $GLOBALS['qa']['http_handler']=function($url,$args) {
            if (substr($url,-4)==='/ack') {
                check(current_job()['state']==='done' && get_post(1)->post_excerpt==='Saved before acknowledgement','result acknowledged before local save');
                return new \WP_Error('timeout','acknowledgement lost');
            }
            return $args['method']==='POST'?['status'=>'queued','ticket'=>str_repeat('a',64)]:['status'=>'succeeded','result'=>['Excerpt'=>'Saved before acknowledgement']];
        };
        dispatch(); dispatch();
        check(current_job()['state']==='done' && $GLOBALS['qa']['writes']===1 && count($GLOBALS['qa']['http'])===3 && count($GLOBALS['qa']['cron'])===0,'lost acknowledgement replayed the result');
    };
    $tests['removed category causes no partial writes']=function() {
        reset_test(); queue(1,true);
        $GLOBALS['qa']['http_handler']=function() { return ['status'=>'succeeded','result'=>['Excerpt'=>'Do not partially save','CategoryID'=>999]]; };
        dispatch();
        check(current_job()['state']==='failed' && $GLOBALS['qa']['writes']===0,'missing category allowed a partial write');
    };
    $tests['waiting has both time and poll limits']=function() {
        foreach (['polls','age'] as $limit) {
            reset_test(); queue(1,true);
            if ($limit==='polls') { $GLOBALS['qa']['meta'][1]['_np_ai_job']['polls']=JOB_MAX_POLLS; }
            else { $GLOBALS['qa']['clock']+=JOB_MAX_SECONDS; }
            dispatch();
            check(current_job()['state']==='failed' && count($GLOBALS['qa']['http'])===0 && count($GLOBALS['qa']['cron'])===0,'waiting limit ignored');
        }
    };
    $tests['transport retry keeps the exact request body']=function() {
        reset_test(); $GLOBALS['qa']['posts'][1]->post_content='Use C:\\notes\\file and "quotes"'; queue(1,true);
        $GLOBALS['qa']['http_handler']=function() { return new \WP_Error('timeout','Timeout'); };
        dispatch();
        $GLOBALS['qa']['categories'][0]->name='Renamed after lost response';
        dispatch(); dispatch();
        $calls=$GLOBALS['qa']['http'];
        check(count($calls)===3 && $calls[0][1]['body']===$calls[1][1]['body'] && $calls[1][1]['body']===$calls[2][1]['body'],'transport retry changed request fingerprint');
        check(current_job()['state']==='failed','transport failures were unbounded');
        check(json_decode($calls[0][1]['body'],true)['body']===get_post(1)->post_content,'metadata storage removed backslashes');
        $old=current_job(); queue(1,true);
        check(current_job()['request']!==$old['request'] && current_job()['attempt']===0,'manual retry reused failed ticket');
    };
    $tests['crashed network worker can recover']=function() {
        reset_test(); queue(1,true);
        $GLOBALS['qa']['meta'][1]['_np_ai_job']['state']='running';
        $GLOBALS['qa']['meta'][1]['_np_ai_job']['lease']=time()-1;
        dispatch();
        check(current_job()['state']==='done' && count($GLOBALS['qa']['http'])===1,'expired network worker did not recover');
    };
    $tests['crashed write requires manual review']=function() {
        reset_test(); queue(1,true);
        $GLOBALS['qa']['meta'][1]['_np_ai_job']['state']='applying';
        $GLOBALS['qa']['meta'][1]['_np_ai_job']['lease']=time()-1;
        dispatch();
        check(current_job()['state']==='failed' && $GLOBALS['qa']['writes']===0 && count($GLOBALS['qa']['http'])===0,'uncertain write replayed');
    };
    $tests['scheduler failure is visible']=function() {
        reset_test(); $GLOBALS['qa']['schedule_ok']=false; queue(1,true);
        check(current_job()['state']==='failed' && !empty(current_job()['error']),'initial scheduling failure hidden');
        reset_test(); queue(1,true); $GLOBALS['qa']['schedule_ok']=false; dispatch();
        check(current_job()['state']==='failed' && count($GLOBALS['qa']['http'])===0,'request made without a recovery event');
    };
    $tests['policy off stops automatic submission']=function() {
        reset_test(); $GLOBALS['qa']['meta'][1]['ai_pro_max']='off'; queue(1);
        check(current_job()==='','automatic opt out ignored');
        queue(1,true); check(current_job()['state']==='queued','explicit submission rejected');
    };
    $tests['dispatch requires the current request identity']=function() {
        reset_test(); $rev=revision(get_post(1));
        $GLOBALS['qa']['meta'][1]['_np_ai_job']=['rev'=>$rev,'state'=>'queued','attempt'=>0];
        tick(1,$rev,'');
        $rejected=false;
        try { tick(1,$rev); } catch (\ArgumentCountError $error) { $rejected=true; }
        check($rejected && current_job()['state']==='queued' && count($GLOBALS['qa']['http'])===0 && $GLOBALS['qa']['writes']===0,'retired event reached the provider or storage');
    };
    $tests['WordPress JSON and excerpt doubles preserve default semantics']=function() {
        check(wp_json_encode(['name'=>'中/文'])==='{"name":"\\u4e2d\\/\\u6587"}','JSON double changed WordPress default flags');
        check(wp_json_encode(['name'=>'中/文'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)==='{"name":"中/文"}','explicit JSON flags ignored');
        check(wp_html_excerpt('甲😀乙',2,'')==='甲😀','excerpt split a multibyte character');
    };
    $tests['bridge projection fits Unicode and encoded byte limits']=function() {
        foreach (['long-title','long-category','all-Unicode','escaped','control-characters'] as $scenario) {
            reset_test();
            $GLOBALS['qa']['posts'][1]->post_title=str_repeat('😀',241);
            $GLOBALS['qa']['categories']=[(object)['term_id'=>7,'name'=>str_repeat('中',81)]];
            if (in_array($scenario,['all-Unicode','escaped','control-characters'],true)) {
                $GLOBALS['qa']['categories']=[];
                for ($i=1;$i<=100;$i++) {
                    $name=$scenario==='all-Unicode'?str_repeat('😀中',34):str_repeat('"',200);
                    $GLOBALS['qa']['categories'][]=(object)['term_id'=>$i,'name'=>$name];
                }
                $GLOBALS['qa']['posts'][1]->post_content=str_repeat($scenario==='control-characters'?"\x01":($scenario==='escaped'?'"':'😀'),5500);
            }
            $before=serialize([$GLOBALS['qa']['posts'],$GLOBALS['qa']['categories']]);
            $GLOBALS['qa']['http_handler']=function($url,$args) use($scenario) {
                check(is_string($args['body']) && strlen($args['body'])<=49152,'request exceeds bridge JSON limit: '.$scenario);
                $doc=json_decode($args['body'],true);
                check(preg_match_all('/./us',$doc['title'])===240,'title projection is not bounded by characters');
                check(strlen($doc['body'])<=24000 && preg_match('//u',$doc['body'])===1,'body projection violates UTF-8/byte bounds');
                check(count($doc['categories'])===count($GLOBALS['qa']['categories']),'projection dropped category identities');
                foreach ($doc['categories'] as $index=>$category) {
                    check($category['id']===$GLOBALS['qa']['categories'][$index]->term_id,'projection changed category identity');
                    check(strlen($category['name'])<=240 && $category['name']!=='' && preg_match('//u',$category['name'])===1,'category projection violates UTF-8/byte bounds');
                }
                if ($scenario==='long-title'||$scenario==='long-category') {
                    check($doc['categories'][0]['name']===str_repeat('中',80),'byte truncation did not retain the full valid prefix');
                }
                return new \WP_Error('timeout','capture');
            };
            queue(1,true); dispatch();
            check(count($GLOBALS['qa']['http'])===1,'valid bounded projection was not submitted: '.$scenario);
            check(serialize([$GLOBALS['qa']['posts'],$GLOBALS['qa']['categories']])===$before,'AI projection changed local content');
        }
    };
    $tests['bounded projection remains frozen across transport retries']=function() {
        reset_test();
        $GLOBALS['qa']['posts'][1]->post_title=str_repeat('😀',300);
        $GLOBALS['qa']['categories'][0]->name=str_repeat('中',100);
        queue(1,true);
        $GLOBALS['qa']['http_handler']=function() { return new \WP_Error('timeout','retry'); };
        dispatch();
        $first=current_job()['document'];
        $GLOBALS['qa']['categories'][0]->name='Changed label';
        dispatch();
        check(current_job()['document']===$first,'frozen projection changed during retry');
        check($GLOBALS['qa']['http'][0][1]['body']===$GLOBALS['qa']['http'][1][1]['body'],'bounded request bytes changed during retry');
    };
    $tests['old oversized frozen request fails without rewriting or HTTP']=function() {
        reset_test(); queue(1,true);
        $old=['title'=>str_repeat('x',60000),'attempt'=>current_job()['request']];
        $GLOBALS['qa']['meta'][1]['_np_ai_job']['document']=$old;
        dispatch();
        check(current_job()['state']==='failed' && !empty(current_job()['error']),'oversized frozen request lacks visible terminal failure');
        check(current_job()['document']===$old && count($GLOBALS['qa']['http'])===0,'old frozen request was rewritten or sent');
        check(count($GLOBALS['qa']['cron'])===0,'invalid frozen request kept polling');
    };
    $tests['encoding failure never sends a false request body']=function() {
        reset_test(); queue(1,true);
        $GLOBALS['qa']['meta'][1]['_np_ai_job']['document']=['value'=>INF];
        dispatch();
        check(current_job()['state']==='failed' && !empty(current_job()['error']),'encoding failure was not visible');
        check(count($GLOBALS['qa']['http'])===0 && count($GLOBALS['qa']['cron'])===0,'encoding failure sent or rescheduled a request');
    };
    $tests['invalid UTF-8 projection fails before claiming or sending']=function() {
        reset_test(); $GLOBALS['qa']['posts'][1]->post_title="invalid\xff";
        queue(1,true); dispatch();
        check(current_job()['state']==='failed' && !empty(current_job()['error']),'invalid UTF-8 projection lacks visible failure');
        check(count($GLOBALS['qa']['http'])===0 && count($GLOBALS['qa']['cron'])===0,'invalid projection reached HTTP or kept polling');
    };
    $tests['projection trims outer whitespace before applying character limits']=function() {
        reset_test();
        $GLOBALS['qa']['posts'][1]->post_title=str_repeat(' ',300).'😀 Real title '.str_repeat(' ',300);
        $GLOBALS['qa']['categories'][0]->name=str_repeat(' ',300).'😀 Category '.str_repeat(' ',300);
        $before=serialize([$GLOBALS['qa']['posts'],$GLOBALS['qa']['categories']]);
        $GLOBALS['qa']['http_handler']=function($url,$args) {
            $doc=json_decode($args['body'],true);
            check($doc['title']==='😀 Real title' && $doc['categories'][0]['name']==='😀 Category','leading whitespace displaced meaningful text');
            return new \WP_Error('timeout','capture');
        };
        queue(1,true); dispatch();
        check(count($GLOBALS['qa']['http'])===1 && serialize([$GLOBALS['qa']['posts'],$GLOBALS['qa']['categories']])===$before,'whitespace projection changed local content or failed');
    };
    $tests['empty projected title or category fails before HTTP']=function() {
        foreach (['title','category'] as $field) {
            reset_test();
            if ($field==='title') { $GLOBALS['qa']['posts'][1]->post_title=" \t\n "; }
            else { $GLOBALS['qa']['categories'][0]->name=" \t\n "; }
            queue(1,true); dispatch();
            check(current_job()['state']==='failed' && !empty(current_job()['error']),'empty projection lacks visible failure');
            check(count($GLOBALS['qa']['http'])===0 && count($GLOBALS['qa']['cron'])===0,'empty projection reached HTTP or kept polling');
        }
    };
    $tests['Unicode whitespace matches bridge trimming before projection']=function() {
        $spaces=["\u{3000}","\u{00A0}","\t\n\v\f\r \u{0085}\u{00A0}\u{1680}\u{2000}\u{2001}\u{2002}\u{2003}\u{2004}\u{2005}\u{2006}\u{2007}\u{2008}\u{2009}\u{200A}\u{2028}\u{2029}\u{202F}\u{205F}\u{3000}"];
        foreach ($spaces as $space) {
            reset_test();
            $GLOBALS['qa']['posts'][1]->post_title=str_repeat($space,300).'😀 Real title'.$space;
            $GLOBALS['qa']['categories'][0]->name=str_repeat($space,300).'😀 Category'.$space;
            $before=serialize([$GLOBALS['qa']['posts'],$GLOBALS['qa']['categories']]);
            $GLOBALS['qa']['http_handler']=function($url,$args) {
                $doc=json_decode($args['body'],true);
                check($doc['title']==='😀 Real title' && $doc['categories'][0]['name']==='😀 Category','Unicode whitespace displaced meaningful text');
                return new \WP_Error('timeout','capture');
            };
            queue(1,true); dispatch();
            check(count($GLOBALS['qa']['http'])===1 && serialize([$GLOBALS['qa']['posts'],$GLOBALS['qa']['categories']])===$before,'Unicode projection changed source content or was not sent');
            foreach (['title','category'] as $field) {
                reset_test();
                if ($field==='title') { $GLOBALS['qa']['posts'][1]->post_title=str_repeat($space,300); }
                else { $GLOBALS['qa']['categories'][0]->name=str_repeat($space,300); }
                queue(1,true); dispatch();
                check(current_job()['state']==='failed' && !empty(current_job()['error']),'Unicode-only projection lacks visible failure');
                check(count($GLOBALS['qa']['http'])===0 && count($GLOBALS['qa']['cron'])===0,'Unicode-only projection reached HTTP or kept polling');
            }
        }
        check(bridge_text("\u{200B}title\u{FEFF}",null,null,true)==="\u{200B}title\u{FEFF}",'projection trimmed characters outside Unicode White_Space');
    };
    foreach ($tests as $name=>$test) { $test(); echo "PASS $name\n"; }
    echo count($tests)." connector regression tests passed\n";
}
