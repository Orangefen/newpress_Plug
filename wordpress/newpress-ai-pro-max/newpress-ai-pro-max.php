<?php
/**
 * Plugin Name: NewPress AI Pro Max Connector
 * Description: 为文章、WooCommerce 商品和已选公开内容类型排队补全元数据。
 * Version: 1.1.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
namespace NewPress\AIProMax;
if (!defined('ABSPATH')) { exit; }

const JOB_LEASE_SECONDS = 90;
const JOB_MAX_SECONDS = 86400;
const JOB_MAX_POLLS = 360;
const BRIDGE_REQUEST_BYTES = 49152;

function types() {
    return array_values(array_intersect((array) get_option('np_ai_types', ['post','product']), get_post_types(['public'=>true], 'names')));
}
function taxonomy_for($type, $hierarchical) {
    $preferred = $type === 'product' ? ($hierarchical ? 'product_cat' : 'product_tag') : ($hierarchical ? 'category' : 'post_tag');
    $taxonomies = get_object_taxonomies($type, 'objects');
    if (isset($taxonomies[$preferred])) { return $preferred; }
    foreach ($taxonomies as $name=>$tax) { if ($tax->public && (bool)$tax->hierarchical === $hierarchical && $name !== 'post_format') { return $name; } }
    return '';
}
function connection_url() {
    if (!defined('NEWPRESS_AI_URL') || !is_string(NEWPRESS_AI_URL) || !defined('NEWPRESS_AI_TOKEN') || !is_string(NEWPRESS_AI_TOKEN) || strlen(NEWPRESS_AI_TOKEN)<32 || strlen(NEWPRESS_AI_TOKEN)>256 || preg_match('/[\x00-\x20\x7f]/',NEWPRESS_AI_TOKEN)) { return new \WP_Error('pairing','请配置 NewPress 地址与 32 至 256 字符的配对凭据'); }
    $parts = wp_parse_url(NEWPRESS_AI_URL);
    if (!$parts || ($parts['scheme']??'')!=='https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['path']??'',['','/'],true)) { return new \WP_Error('scheme','配对地址需要使用 HTTPS 根地址，例如 https://example.com'); }
    return rtrim(NEWPRESS_AI_URL,'/').'/api/v1/ai-pro-max/bridge';
}
function client($method, $path, $body=null) {
    $url = connection_url();
    if (is_wp_error($url)) { return $url; }
    $args=['method'=>$method,'timeout'=>12,'redirection'=>0,'limit_response_size'=>65536,'headers'=>['Authorization'=>'Bearer '.NEWPRESS_AI_TOKEN,'Content-Type'=>'application/json']];
    if ($body!==null) {
        $encoded=bridge_json($body);
        if (is_wp_error($encoded)) { return $encoded; }
        if (strlen($encoded)>BRIDGE_REQUEST_BYTES) { return new \WP_Error('request_size','补全请求超过 48 KiB，请检查内容后重新提交'); }
        $args['body']=$encoded;
    }
    $response=wp_safe_remote_request($url.$path,$args);
    if (is_wp_error($response)) { return $response; }
    $code=wp_remote_retrieve_response_code($response);
    if ($code<200 || $code>=300) { return new \WP_Error('request','NewPress HTTP '.$code); }
    $result=json_decode(wp_remote_retrieve_body($response),true);
    return is_array($result) ? $result : new \WP_Error('format','无法读取 NewPress 结果');
}
function bridge_json($value) {
    $encoded=wp_json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    return is_string($encoded) ? $encoded : new \WP_Error('encoding','无法编码补全请求，请检查内容字符后重新提交');
}
function bridge_text($value,$characters=null,$bytes=null,$trim=false) {
    if (!is_string($value) || preg_match('//u',$value)!==1) { return new \WP_Error('encoding','补全内容包含无效的 UTF-8 字符，请检查后重新提交'); }
    if ($trim) {
        // Match Go strings.TrimSpace / Unicode White_Space, including NBSP and
        // ideographic space. PHP trim() only removes its ASCII character list.
        $space='[\x{0009}-\x{000D}\x{0020}\x{0085}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}]';
        $value=preg_replace('/\A'.$space.'+|'.$space.'+\z/u','',$value);
        if ($value===null) { return new \WP_Error('encoding','无法截取补全内容，请检查内容字符后重新提交'); }
    }
    if ($characters!==null) {
        if (preg_match('/\A.{0,'.(int)$characters.'}/us',$value,$match)!==1) { return new \WP_Error('encoding','无法截取补全内容，请检查内容字符后重新提交'); }
        $value=$match[0];
    }
    if ($bytes!==null && strlen($value)>$bytes) {
        $value=substr($value,0,$bytes);
        while (preg_match('//u',$value)!==1) { $value=substr($value,0,-1); }
    }
    return $value;
}
function bridge_document($post,$rev,$request) {
    $title=bridge_text($post->post_title,240,null,true);
    $body=bridge_text(wp_html_excerpt(wp_strip_all_tags($post->post_content),5500,''));
    if (is_wp_error($title)) { return $title; }
    if (is_wp_error($body)) { return $body; }
    if ($title==='') { return new \WP_Error('content','请先填写标题，再提交 AI 补全'); }
    $cats=taxonomy_for($post->post_type,true); $categories=[];
    if ($cats) {
        $terms=get_terms(['taxonomy'=>$cats,'hide_empty'=>false,'number'=>100]);
        if (is_wp_error($terms)) { return new \WP_Error('categories','无法读取候选分类，请检查后重试'); }
        foreach ($terms as $term) {
            $name=bridge_text($term->name,null,240,true);
            if (is_wp_error($name)) { return $name; }
            if ($name==='') { return new \WP_Error('categories','候选分类名称为空，请检查后重新提交'); }
            $categories[]=['id'=>$term->term_id,'name'=>$name];
        }
    }
    $document=['site'=>home_url(),'type'=>$post->post_type,'status'=>$post->post_status,'attempt'=>$request,'title'=>$title,'body'=>$body,'id'=>$post->ID,'revision'=>$rev,'categories'=>$categories,'fields'=>fields($post)];
    $encoded=bridge_json($document);
    if (is_wp_error($encoded) || strlen($encoded)<=BRIDGE_REQUEST_BYTES) { return is_wp_error($encoded)?$encoded:$document; }

    // Escaped control characters can expand even a short UTF-8 string. Leave
    // room for category identities and measure the encoded request, not runes.
    $low=0; $high=preg_match_all('/./us',$body);
    if ($high===false) { return new \WP_Error('encoding','无法截取补全正文，请检查内容字符后重新提交'); }
    while ($low<$high) {
        $middle=intdiv($low+$high+1,2);
        $candidate=bridge_text($body,$middle);
        $encoded=bridge_json($candidate);
        if (is_wp_error($encoded)) { return $encoded; }
        if (strlen($encoded)<=24*1024) { $low=$middle; } else { $high=$middle-1; }
    }
    $document['body']=bridge_text($body,$low);
    // Preserve every category ID; only shorten the labels in the AI projection.
    // Four bytes leave room for at least one whole Unicode character per label.
    $low=4; $high=240; $fitted=null;
    while ($low<=$high) {
        $middle=intdiv($low+$high,2);
        $candidate=$document;
        foreach ($categories as $index=>$category) { $candidate['categories'][$index]['name']=bridge_text($category['name'],null,$middle); }
        $encoded=bridge_json($candidate);
        if (is_wp_error($encoded)) { return $encoded; }
        if (strlen($encoded)<=BRIDGE_REQUEST_BYTES) { $fitted=$candidate; $low=$middle+1; } else { $high=$middle-1; }
    }
    return $fitted!==null ? $fitted : new \WP_Error('request_size','补全请求超过 48 KiB，请检查内容后重新提交');
}
function revision($post) {
    $terms=[];
    foreach ([false,true] as $hierarchical) {
        $tax=taxonomy_for($post->post_type,$hierarchical);
        if ($tax) { $terms[$tax]=wp_get_object_terms($post->ID,$tax,['fields'=>'ids','orderby'=>'term_id']); }
    }
    return hash('sha256',wp_json_encode([$post->post_status,$post->post_title,$post->post_content,$post->post_excerpt,$post->post_name,get_post_meta($post->ID,'ai_pro_max',true),$terms]));
}
function fields($post) {
    $wanted=[];
    if (trim($post->post_excerpt)==='') { $wanted[]='excerpt'; }
    if (!$post->post_name || $post->post_name===sanitize_title($post->post_title)) { $wanted[]='slug'; }
    $tags=taxonomy_for($post->post_type,false); $cats=taxonomy_for($post->post_type,true);
    if ($tags && !has_term('',$tags,$post)) { $wanted[]='tags'; }
    $ids=$cats ? wp_get_object_terms($post->ID,$cats,['fields'=>'ids']) : [];
    $default=(int)get_option($post->post_type==='product'?'default_product_cat':'default_category');
    if ($cats && !is_wp_error($ids) && (!$ids || (count($ids)===1 && (int)$ids[0]===$default))) { $wanted[]='categoryID'; }
    return $wanted;
}

// Compare-and-swap guards every transition, including responses from old workers.
function save_job($id, $job, $before) {
    if (is_array($before) && $before) { return update_post_meta($id,'_np_ai_job',wp_slash($job),$before); }
    return add_post_meta($id,'_np_ai_job',wp_slash($job),true);
}
function job_args($id, $job) { return [$id,$job['rev'],$job['request']]; }
function schedule_tick($id, $job, $when) {
    $args = job_args($id,$job);
    $next = wp_next_scheduled('np_ai_dispatch',$args);
    if ($next && $next <= $when) { return true; }
    if ($next) { wp_unschedule_event($next,'np_ai_dispatch',$args); }
    $ok = wp_schedule_single_event($when,'np_ai_dispatch',$args,true);
    return $ok === true || (is_wp_error($ok) && $ok->get_error_code()==='duplicate_event' && wp_next_scheduled('np_ai_dispatch',$args));
}
function finish_job($id, $before, $job) {
    unset($job['owner'],$job['lease']);
    $job['updated'] = time();
    if (!save_job($id,$job,$before)) { return false; }
    if ($job['state']==='queued') {
        if (!schedule_tick($id,$job,$job['next'])) {
            $failed=$job; $failed['state']='failed'; $failed['error']='无法安排 WP-Cron，请检查站点计划任务后重试';
            save_job($id,$failed,$job);
        }
    } else { wp_clear_scheduled_hook('np_ai_dispatch',job_args($id,$job)); }
    return true;
}
function queue($id,$force=false) {
    $post=get_post($id);
    if (!$post || !in_array($post->post_type,types(),true) || !in_array($post->post_status,['publish','pending','draft'],true) || wp_is_post_revision($id)) { return; }
    $policy=get_post_meta($id,'ai_pro_max',true);
    if (!$force && ($post->post_status!=='publish'||$policy==='off'||($policy!=='on'&&!get_option('np_ai_auto',false)))) { return; }
    if (!fields($post)) { return; }
    $rev=revision($post);$old=get_post_meta($id,'_np_ai_job',true);
    if (is_array($old) && ($old['rev']??'')===$rev && (!$force || !in_array($old['state']??'',['failed','stale'],true))) { return; }
    // A new user request gets a new ticket. All transport retries retain this ID.
    $job = ['rev'=>$rev,'state'=>'queued','attempt'=>0,'polls'=>0,'started'=>time(),'next'=>time()+1,'request'=>wp_generate_uuid4()];
    if (!save_job($id,$job,$old)) { return; }
    if (is_array($old) && isset($old['rev'],$old['request'])) { wp_clear_scheduled_hook('np_ai_dispatch',job_args($id,$old)); }
    if (!schedule_tick($id,$job,$job['next'])) {
        $failed=$job; $failed['state']='failed'; $failed['error']='无法安排 WP-Cron，请检查站点计划任务后重试';
        save_job($id,$failed,$job);
    }
}
function tick($id,$rev,$request) {
    clean_post_cache($id);
    $post=get_post($id);$job=get_post_meta($id,'_np_ai_job',true);
    if (!$post || !is_array($job) || !is_string($request) || $request==='' || !isset($job['request'],$job['started'],$job['polls'],$job['attempt'],$job['next']) || ($job['rev']??'')!==$rev || $job['request']!==$request || !in_array($job['state']??'',['queued','running','applying'],true)) { return; }
    $now=time();
    if (($job['lease']??0)>$now) { schedule_tick($id,$job,$job['lease']+1); return; }
    if ($job['state']==='applying') {
        $failed=$job; $failed['state']='failed'; $failed['error']='上次写入中断，请核对已保存字段后重试';
        finish_job($id,$job,$failed); return;
    }
    if (!in_array($post->post_type,types(),true) || !in_array($post->post_status,['publish','pending','draft'],true) || revision($post)!==$rev) {
        $stale=$job; $stale['state']='stale'; $stale['error']='内容或处理规则已变更，请从当前版本重新提交';
        finish_job($id,$job,$stale); return;
    }
    if ($job['next']>$now) { schedule_tick($id,$job,$job['next']); return; }
    $claimed=$job;
    $claimed['started']=$job['started'];
    $claimed['polls']=(int)$job['polls'];
    $claimed['attempt']=(int)$job['attempt']+($job['state']==='running'?1:0);
    if ($now-$claimed['started']>=JOB_MAX_SECONDS || $claimed['polls']>=JOB_MAX_POLLS || $claimed['attempt']>=3) {
        $claimed['state']='failed'; $claimed['error']='任务等待或恢复次数已达上限，请检查 NewPress 队列后手动重试';
        finish_job($id,$job,$claimed); return;
    }
    $claimed['state']='running'; $claimed['owner']=wp_generate_uuid4(); $claimed['lease']=$now+JOB_LEASE_SECONDS; $claimed['polls']++;
    if (empty($claimed['ticket']) && !isset($claimed['document'])) {
        // Freeze the body as well as the request ID so a lost POST response is safe to retry.
        $document=bridge_document($post,$rev,$claimed['request']);
        if (is_wp_error($document)) {
            $failed=$job; $failed['state']='failed'; $failed['error']=$document->get_error_message();
            finish_job($id,$job,$failed); return;
        }
        $claimed['document']=$document;
    }
    if (!save_job($id,$claimed,$job)) { return; }
    if (!schedule_tick($id,$claimed,$claimed['lease']+1)) {
        $failed=$claimed; $failed['state']='failed'; $failed['error']='无法安排恢复检查，请检查 WP-Cron 后重试';
        finish_job($id,$claimed,$failed); return;
    }
    $job=$claimed;
    if (empty($job['ticket'])) {
        $result=client('POST','',$job['document']);
    } else { $result=client('GET','/'.rawurlencode($job['ticket'])); }
    clean_post_cache($id);
    if (get_post_meta($id,'_np_ai_job',true)!==$claimed) { return; }
    if (is_wp_error($result)) {
        $job['error']=$result->get_error_message();
        if (in_array($result->get_error_code(),['encoding','request_size'],true) || ++$job['attempt']>=3) { $job['state']='failed'; }
    }
    elseif (($result['status']??'')==='succeeded') {
        $current=get_post($id);
        if (!$current || !in_array($current->post_type,types(),true) || revision($current)!==$rev) { $job['state']='stale'; $job['error']='内容已变更，结果未回填'; }
        elseif (!isset($result['result']) || !is_array($result['result'])) { $job['state']='failed'; $job['error']='NewPress 返回了无效的补全结果'; }
        else {
            // A crashed write is never replayed automatically: it may have saved some fields.
            $applying=$claimed; $applying['state']='applying'; $applying['lease']=time()+JOB_LEASE_SECONDS;
            if (!save_job($id,$applying,$claimed)) { return; }
            $claimed=$applying;
            $applied=apply_result($current,$result['result']);
            $job['state']=is_wp_error($applied)?'failed':'done';
            if (is_wp_error($applied)) { $job['error']=$applied->get_error_message(); } else { unset($job['error']); }
        }
    } elseif (in_array($result['status']??'',['queued','running'],true)) {
        $ticket=$result['ticket']??($job['ticket']??'');
        if (!is_string($ticket) || !preg_match('/^[a-f0-9]{64}$/D',$ticket) || (isset($job['ticket']) && $job['ticket']!==$ticket)) { $job['state']='failed'; $job['error']='NewPress 未返回有效的任务凭据'; }
        else { $job['ticket']=$ticket; $job['attempt']=0; unset($job['error']); }
    } else { $job['state']='failed';$job['error']=is_string($result['problem']??null)?sanitize_text_field($result['problem']):'请检查 NewPress 处理记录'; }
    if ($job['state']==='running') { $job['state']='queued'; $job['next']=time()+60*(1+$job['attempt']); }
    if (finish_job($id,$claimed,$job) && $job['state']!=='queued' && !empty($job['ticket']) && !is_wp_error($result) && ($result['status']??'')==='succeeded') {
        // The local outcome is durable before releasing the upstream queue slot.
        // A lost acknowledgement never causes the local write to be repeated.
        client('POST','/'.rawurlencode($job['ticket']).'/ack');
    }
}
function apply_result($post,$result) {
    // Validate the whole response before the first local write.
    if (!is_array($result)) { return new \WP_Error('format','补全结果格式无效'); }
    foreach (['Excerpt','Slug'] as $key) {
        if (array_key_exists($key,$result) && !is_string($result[$key])) { return new \WP_Error('format','补全结果字段格式无效'); }
    }
    if (isset($result['Tags']) && (!is_array($result['Tags']) || count($result['Tags'])>8 || count(array_filter($result['Tags'],'is_string'))!==count($result['Tags']))) { return new \WP_Error('format','补全标签格式无效'); }
    if (isset($result['CategoryID']) && (!is_int($result['CategoryID']) || $result['CategoryID']<0)) { return new \WP_Error('format','补全分类格式无效'); }
    $wanted=fields($post);$update=['ID'=>$post->ID];
    $category_tax=taxonomy_for($post->post_type,true);$category_id=(int)($result['CategoryID']??0);
    if ($category_tax && in_array('categoryID',$wanted,true) && $category_id) {
        $exists=term_exists($category_id,$category_tax);
        if (is_wp_error($exists) || !$exists) { return new \WP_Error('category','建议分类已不可用，请重新提交当前内容'); }
    }
    if (in_array('excerpt',$wanted,true)&&!empty($result['Excerpt'])) { $update['post_excerpt']=sanitize_textarea_field($result['Excerpt']); }
    if (in_array('slug',$wanted,true)&&!empty($result['Slug'])) { $update['post_name']=sanitize_title($result['Slug']); }
    $previous=$GLOBALS['np_ai_writing']??null;
    $GLOBALS['np_ai_writing']=$post->ID;
    try {
        if (count($update)>1 && is_wp_error(wp_update_post(wp_slash($update),true))) { return new \WP_Error('write','正文元数据保存失败，请核对字段后重试'); }
        $tax=taxonomy_for($post->post_type,false);
        if ($tax && in_array('tags',$wanted,true) && !empty($result['Tags']) && is_wp_error(wp_set_object_terms($post->ID,array_map('sanitize_text_field',$result['Tags']),$tax))) { return new \WP_Error('write','标签保存失败，请核对已保存字段后重试'); }
        $tax=taxonomy_for($post->post_type,true);$term=(int)($result['CategoryID']??0);
        if ($tax && in_array('categoryID',$wanted,true) && $term) {
            $exists=term_exists($term,$tax);
            if (is_wp_error($exists) || !$exists || is_wp_error(wp_set_object_terms($post->ID,[$term],$tax))) { return new \WP_Error('write','分类已变化或保存失败，请核对已保存字段后重试'); }
        }
    } catch (\Throwable $e) { return new \WP_Error('write','写入被中断，请核对已保存字段后重试'); }
    finally { if ($previous===null) { unset($GLOBALS['np_ai_writing']); } else { $GLOBALS['np_ai_writing']=$previous; } }
    return true;
}
add_action('np_ai_dispatch',__NAMESPACE__.'\tick',10,3);
add_action('wp_after_insert_post',function($id) { if (($GLOBALS['np_ai_writing']??0)!==$id) {queue($id);} });
add_action('init',function(){ foreach(types() as $type){register_post_meta($type,'ai_pro_max',['type'=>'string','single'=>true,'show_in_rest'=>true,'sanitize_callback'=>function($v){return in_array($v,['on','off','inherit'],true)?$v:'inherit';},'auth_callback'=>function($allowed,$key,$id){return current_user_can('edit_post',$id);}]);} });
function on_policy_change($meta_id,$id,$key) { if ($key==='ai_pro_max') { queue($id); } }
add_action('added_post_meta',__NAMESPACE__.'\on_policy_change',10,3);
add_action('updated_post_meta',__NAMESPACE__.'\on_policy_change',10,3);
add_action('rest_api_init',function(){foreach(types() as $type){add_action('rest_after_insert_'.$type,function($post){queue($post->ID);});}});
function row_actions($actions,$post) {
    if (in_array($post->post_type,types(),true)&&current_user_can('edit_post',$post->ID)) {
        $job=get_post_meta($post->ID,'_np_ai_job',true);$label=['queued'=>'已排队','running'=>'处理中','applying'=>'正在回填','failed'=>'重试','stale'=>'内容已变更','done'=>'已完成'];
        $url=wp_nonce_url(admin_url('admin-post.php?action=np_ai_queue&id='.$post->ID),'np_ai_'.$post->ID);
        $actions['np_ai']='<a href="'.esc_url($url).'" title="'.esc_attr($job['error']??'补全当前内容缺失的字段').'">AI 补全'.(isset($label[$job['state']??''])?' · '.$label[$job['state']]:'').'</a>';
    } return $actions;
}
add_filter('post_row_actions',__NAMESPACE__.'\row_actions',10,2);add_filter('page_row_actions',__NAMESPACE__.'\row_actions',10,2);
add_action('admin_post_np_ai_queue',function(){ $id=absint($_GET['id']??0);check_admin_referer('np_ai_'.$id);if(!current_user_can('edit_post',$id)){wp_die('权限不足','',['response'=>403]);}queue($id,true);wp_safe_redirect(wp_get_referer()?:admin_url());exit; });
add_action('admin_init',function(){register_setting('np_ai','np_ai_types',['type'=>'array','sanitize_callback'=>function($v){return array_values(array_intersect(array_map('sanitize_key',(array)$v),array_keys(get_post_types(['public'=>true]))));}]);register_setting('np_ai','np_ai_auto',['type'=>'boolean','sanitize_callback'=>'rest_sanitize_boolean']);});
add_action('admin_menu',function(){add_options_page('AI Pro Max','AI Pro Max','manage_options','np-ai-pro-max',function(){ ?>
<div class="wrap"><h1>AI Pro Max</h1><p>在 wp-config.php 配置 NEWPRESS_AI_URL 和 NEWPRESS_AI_TOKEN，与 NewPress 主站配对。</p>
<?php $connection=connection_url(); if(is_wp_error($connection)){ ?><p><?php echo esc_html($connection->get_error_message()); ?></p><?php } ?>
<form method="post" action="options.php"><?php settings_fields('np_ai'); ?>
<input type="hidden" name="np_ai_auto" value="0"><p><label><input type="checkbox" name="np_ai_auto" value="1" <?php checked(get_option('np_ai_auto',false)); ?>> 发布时自动补全</label></p><fieldset><legend>内容类型</legend><input type="hidden" name="np_ai_types[]" value=""><?php foreach(get_post_types(['public'=>true],'objects') as $type) {if($type->name==='attachment'){continue;} ?><label><input type="checkbox" name="np_ai_types[]" value="<?php echo esc_attr($type->name); ?>" <?php checked(in_array($type->name,types(),true)); ?>> <?php echo esc_html($type->label); ?></label> <?php } ?></fieldset><?php submit_button(); ?></form></div>
<?php });});


add_action('add_meta_boxes', function () {
    foreach (types() as $type) {
        add_meta_box('np-ai-policy', 'AI Pro Max', __NAMESPACE__.'\\render_policy', $type, 'side');
    }
});
function render_policy($post) {
    wp_nonce_field('np_ai_policy_'.$post->ID, '_np_ai_policy_nonce');
    $policy = get_post_meta($post->ID, 'ai_pro_max', true) ?: 'inherit';
    echo '<label for="np-ai-policy-field">发布时的 AI 处理</label> <select id="np-ai-policy-field" name="np_ai_policy">';
    foreach (['inherit'=>'跟随站点规则', 'on'=>'运行补全', 'off'=>'跳过这篇内容'] as $key=>$label) {
        echo '<option value="'.esc_attr($key).'" '.selected($policy,$key,false).'>'.esc_html($label).'</option>';
    }
    echo '</select>';
    $job=get_post_meta($post->ID,'_np_ai_job',true);
    if (is_array($job) && !empty($job['error'])) { echo '<p>'.esc_html($job['error']).'</p>'; }
}
add_action('save_post', function ($id, $post) {
    if (wp_is_post_autosave($id) || wp_is_post_revision($id) || !in_array($post->post_type,types(),true) || !current_user_can('edit_post',$id)) { return; }
    $nonce = $_POST['_np_ai_policy_nonce'] ?? null;
    $policy = $_POST['np_ai_policy'] ?? null;
    if (is_string($nonce) && wp_verify_nonce(wp_unslash($nonce),'np_ai_policy_'.$id) && in_array($policy,['on','off','inherit'],true)) {
        update_post_meta($id,'ai_pro_max',$policy);
    }
}, 10, 2);
