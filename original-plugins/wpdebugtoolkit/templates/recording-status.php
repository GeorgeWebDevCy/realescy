<?php
/**
 * Standalone recording status page.
 *
 * Rendered by Recording_URL_Handler when a guest visits a shareable recording URL.
 * Self-contained HTML with inline CSS/JS - no WordPress theme dependencies.
 *
 * Variables available:
 *   $error          - Error message (empty if no error)
 *   $duration       - Recording duration in seconds
 *   $allow_download - Whether to show download button after completion
 *   $token          - Token for building the download URL
 *
 * @package DebugToolkit
 */

defined( 'ABSPATH' ) || exit;

$download_base_url = $allow_download && $token
	? add_query_arg( [ 'wpdt-record' => '1', 'secret' => $token, 'download' => '1' ], home_url( '/' ) )
	: '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Query Recording</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#0c1729;display:flex;align-items:center;justify-content:center;min-height:100vh;color:#f5f8fc}
.card{background:#1e2a3a;border-radius:12px;box-shadow:0 4px 24px rgba(0,0,0,.4);padding:2rem;max-width:560px;width:94%;text-align:center}
h1{font-size:1.2rem;margin-bottom:.5rem;font-weight:600;color:#f5f8fc}
p{color:#8fa0b3;font-size:.85rem;line-height:1.5;margin-bottom:.75rem}
.header-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem}
.timer{font-size:1.8rem;font-weight:700;color:#d62b7f;font-variant-numeric:tabular-nums}
.progress{height:4px;background:#3a4a5f;border-radius:2px;overflow:hidden;margin-bottom:1.25rem}
.progress-bar{height:100%;background:linear-gradient(90deg,#d62b7f,#e8609c);transition:width .5s linear;border-radius:2px}
.status{display:inline-block;padding:.3rem .7rem;border-radius:16px;font-size:.75rem;font-weight:500}
.status-recording{background:rgba(214,43,127,.15);color:#e8609c}
.status-complete{background:rgba(46,125,50,.15);color:#66bb6a}
.status-error{background:rgba(198,40,40,.15);color:#ef5350}

/* Terminal */
.terminal{background:#0c1729;border:1px solid #3a4a5f;border-radius:8px;margin:1rem 0;text-align:left;overflow:hidden}
.terminal-header{background:#162033;padding:.4rem .75rem;display:flex;align-items:center;gap:.4rem;border-bottom:1px solid #3a4a5f}
.terminal-dot{width:8px;height:8px;border-radius:50%}
.terminal-dot-red{background:#ff5f57}
.terminal-dot-yellow{background:#febc2e}
.terminal-dot-green{background:#28c840}
.terminal-title{font-size:.65rem;color:#8fa0b3;margin-left:.5rem;font-family:monospace}
.terminal-body{padding:.5rem;height:240px;overflow-y:auto;scroll-behavior:smooth}
.terminal-body::-webkit-scrollbar{width:4px}
.terminal-body::-webkit-scrollbar-track{background:#0c1729}
.terminal-body::-webkit-scrollbar-thumb{background:#3a4a5f;border-radius:2px}
.query-line{font-family:"SF Mono",Monaco,Consolas,"Courier New",monospace;font-size:.7rem;line-height:1.6;padding:.15rem .25rem;border-radius:3px;opacity:0;animation:fadeIn .3s ease-out forwards;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.query-line:hover{background:#1e2a3a}
@keyframes fadeIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.ql-time{color:#8fa0b3;margin-right:.5rem}
.ql-type-select{color:#7dd3fc}
.ql-type-insert{color:#86efac}
.ql-type-update{color:#fbbf24}
.ql-type-delete{color:#fca5a5}
.ql-sql{color:#8fa0b3}
.ql-ms{color:#5a6a7f;margin-left:.5rem}
.ql-slow{color:#ef5350}
.terminal-disclaimer{font-size:.7rem;color:#8fa0b3;margin-top:.25rem;font-style:italic;text-align:center}

/* Download section */
#download-section{display:none;margin-top:1rem}
.format-buttons{display:flex;gap:.5rem;justify-content:center;margin-top:.75rem}
.btn{display:inline-flex;align-items:center;gap:.4rem;padding:.5rem 1.2rem;background:#d62b7f;color:#fff;border:none;border-radius:8px;font-size:.8rem;font-weight:500;cursor:pointer;text-decoration:none;transition:all .2s}
.btn:hover{background:#b82369;transform:translateY(-1px)}
.btn-outline{background:transparent;border:1px solid #3a4a5f;color:#8fa0b3}
.btn-outline:hover{background:#162033;border-color:#d62b7f;color:#e8609c}
.btn-icon{width:14px;height:14px}
.complete-msg{color:#66bb6a;font-size:.85rem;font-weight:500;margin-bottom:.5rem}
.nav-links{margin-top:1rem;display:flex;gap:.5rem;justify-content:center}
</style>
</head>
<body>
<div class="card">
<?php if ( $error ) : ?>
    <h1>Recording Unavailable</h1>
    <p><?php echo esc_html( $error ); ?></p>
    <span class="status status-error">Error</span>
<?php else : ?>
    <div class="header-row">
        <div>
            <h1 id="title">Recording in Progress</h1>
        </div>
        <div class="timer" id="countdown"><?php echo esc_html( $duration ); ?>s</div>
    </div>
    <div class="progress"><div class="progress-bar" id="progress" style="width:100%"></div></div>
    <span class="status status-recording" id="status-badge">Recording</span>

    <div class="terminal">
        <div class="terminal-header">
            <span class="terminal-dot terminal-dot-red"></span>
            <span class="terminal-dot terminal-dot-yellow"></span>
            <span class="terminal-dot terminal-dot-green"></span>
            <span class="terminal-title">query-log</span>
        </div>
        <div class="terminal-body" id="terminal"></div>
    </div>
    <p class="terminal-disclaimer">The queries shown above are simulated for illustration. Your actual recorded queries will be available in the download.</p>

    <div class="nav-links">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-outline" target="_blank">Visit Frontend</a>
        <a href="<?php echo esc_url( admin_url() ); ?>" class="btn btn-outline" target="_blank">Go to WP Admin</a>
    </div>

    <div id="download-section">
        <p class="complete-msg">Recording complete. The query log has been captured.</p>
        <?php if ( $allow_download && $token ) : ?>
        <p style="color:#8fa0b3;font-size:.75rem;margin-bottom:.5rem">Choose a download format:</p>
        <div class="format-buttons">
            <a class="btn btn-outline" id="dl-json" href="<?php echo esc_url( $download_base_url . '&format=json' ); ?>">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M8 13h2"/><path d="M8 17h2"/><path d="M14 13h2"/><path d="M14 17h2"/></svg>
                JSON
            </a>
            <a class="btn btn-outline" id="dl-csv" href="<?php echo esc_url( $download_base_url . '&format=csv' ); ?>">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
                CSV
            </a>
            <a class="btn btn-outline" id="dl-tsv" href="<?php echo esc_url( $download_base_url . '&format=tsv' ); ?>">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="10" y1="13" x2="10" y2="17"/><line x1="8" y1="13" x2="16" y2="13"/></svg>
                TSV
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script>
    (function(){
        var total=<?php echo (int) $duration; ?>;
        var remaining=total;
        var el=document.getElementById('countdown');
        var bar=document.getElementById('progress');
        var title=document.getElementById('title');
        var badge=document.getElementById('status-badge');
        var dlSection=document.getElementById('download-section');
        var terminal=document.getElementById('terminal');
        var running=true;

        // Simulated query stubs
        var tables=['wp_options','wp_posts','wp_postmeta','wp_users','wp_usermeta','wp_terms','wp_term_taxonomy','wp_term_relationships','wp_comments','wp_commentmeta','wp_links'];
        var selectTemplates=[
            'SELECT option_value FROM {t} WHERE option_name = %s LIMIT 1',
            'SELECT * FROM {t} WHERE ID = %d',
            'SELECT {t}.* FROM {t} WHERE post_status = %s ORDER BY post_date DESC LIMIT 10',
            'SELECT COUNT(*) FROM {t} WHERE post_type = %s AND post_status = %s',
            'SELECT meta_value FROM {t} WHERE post_id = %d AND meta_key = %s',
            'SELECT * FROM {t} WHERE user_id = %d ORDER BY umeta_id',
            'SELECT t.*, tt.* FROM {t} INNER JOIN wp_term_taxonomy AS tt ON t.term_id = tt.term_id WHERE tt.taxonomy = %s',
            'SELECT SQL_CALC_FOUND_ROWS {t}.ID FROM {t} WHERE 1=1 AND post_type = %s LIMIT 0, 20',
            'SELECT DISTINCT meta_key FROM {t} ORDER BY meta_key',
            'SELECT option_name, option_value FROM {t} WHERE autoload = %s'
        ];
        var insertTemplates=[
            'INSERT INTO {t} (option_name, option_value, autoload) VALUES (%s, %s, %s)',
            'INSERT INTO {t} (post_author, post_content, post_title, post_status) VALUES (%d, %s, %s, %s)',
        ];
        var updateTemplates=[
            'UPDATE {t} SET option_value = %s WHERE option_name = %s',
            'UPDATE {t} SET post_modified = %s, post_modified_gmt = %s WHERE ID = %d',
            'UPDATE {t} SET meta_value = %s WHERE meta_id = %d',
        ];
        var deleteTemplates=[
            'DELETE FROM {t} WHERE option_name LIKE %s',
            'DELETE FROM {t} WHERE comment_approved = %s AND comment_date_gmt < %s',
        ];

        function pick(arr){return arr[Math.floor(Math.random()*arr.length)]}

        function genQuery(){
            var r=Math.random();
            var type,sql,templates;
            if(r<0.6){type='SELECT';templates=selectTemplates}
            else if(r<0.78){type='INSERT';templates=insertTemplates}
            else if(r<0.93){type='UPDATE';templates=updateTemplates}
            else{type='DELETE';templates=deleteTemplates}
            var table=pick(tables);
            sql=pick(templates).replace('{t}',table);
            var time=type==='SELECT'?Math.random()*0.008+0.0001:Math.random()*0.02+0.001;
            var slow=time>0.01;
            return{type:type,sql:sql,time:time,slow:slow};
        }

        function formatMs(t){
            if(t<0.001)return Math.round(t*1000000)+'µs';
            if(t<1)return (t*1000).toFixed(2)+'ms';
            return t.toFixed(3)+'s';
        }

        function getTimeStr(){
            var d=new Date();
            return d.toTimeString().split(' ')[0]+'.'+String(d.getMilliseconds()).padStart(3,'0');
        }

        function addLine(){
            if(!running)return;
            var q=genQuery();
            var div=document.createElement('div');
            div.className='query-line';
            var typeClass='ql-type-'+q.type.toLowerCase();
            div.innerHTML='<span class="ql-time">'+getTimeStr()+'</span>'
                +'<span class="'+typeClass+'">'+q.type+'</span> '
                +'<span class="ql-sql">'+q.sql+'</span>'
                +'<span class="'+(q.slow?'ql-slow':'ql-ms')+'"> '+formatMs(q.time)+'</span>';
            terminal.appendChild(div);

            // Keep max 50 lines
            while(terminal.children.length>50){terminal.removeChild(terminal.firstChild)}
            terminal.scrollTop=terminal.scrollHeight;
        }

        // Start adding lines at random intervals
        function scheduleNext(){
            if(!running)return;
            var delay=300+Math.random()*800;
            setTimeout(function(){
                addLine();
                scheduleNext();
            },delay);
        }
        // Add a few initial lines
        for(var i=0;i<5;i++){addLine()}
        scheduleNext();

        // Countdown
        var interval=setInterval(function(){
            remaining--;
            if(remaining<=0){
                clearInterval(interval);
                running=false;
                el.textContent='Done';
                bar.style.width='0%';
                title.textContent='Recording Complete';
                badge.textContent='Complete';
                badge.className='status status-complete';
                dlSection.style.display='block';
            } else {
                var m=Math.floor(remaining/60);
                var s=remaining%60;
                el.textContent=m>0?(m+':'+String(s).padStart(2,'0')):remaining+'s';
                bar.style.width=Math.round((remaining/total)*100)+'%';
            }
        },1000);
    })();
    </script>
<?php endif; ?>
</div>
</body>
</html>
