<?php
/**
 * Pre-recording countdown page (3-2-1).
 *
 * Rendered by Recording_URL_Handler before starting the actual recording.
 * Shows a brief countdown so the visitor can prepare, then auto-redirects
 * to the recording trigger URL.
 *
 * Variables available:
 *   $duration - Recording duration in seconds
 *   $token    - Token for building the redirect URL
 *
 * @package DebugToolkit
 */

defined( 'ABSPATH' ) || exit;

$redirect_url = add_query_arg(
    [
        'wpdt-record' => '1',
        'secret'      => $token,
        'go'          => '1',
    ],
    home_url( '/' )
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Query Recording - Get Ready</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#0c1729;display:flex;align-items:center;justify-content:center;min-height:100vh;color:#f5f8fc}
.card{background:#1e2a3a;border-radius:12px;box-shadow:0 4px 24px rgba(0,0,0,.4);padding:2.5rem;max-width:420px;width:90%;text-align:center}
h1{font-size:1.25rem;margin-bottom:.75rem;font-weight:600;color:#f5f8fc}
p{color:#8fa0b3;font-size:.9rem;line-height:1.5;margin-bottom:1rem}
.timer{font-size:3.5rem;font-weight:700;color:#d62b7f;margin:1.5rem 0;font-variant-numeric:tabular-nums;transition:transform .2s}
.timer.pulse{animation:pulse .4s ease-out}
@keyframes pulse{0%{transform:scale(1.3)}100%{transform:scale(1)}}
.progress{height:6px;background:#3a4a5f;border-radius:3px;overflow:hidden;margin-bottom:1.5rem}
.progress-bar{height:100%;background:linear-gradient(90deg,#d62b7f,#e8609c);transition:width .8s ease-in-out;border-radius:3px}
.status{display:inline-block;padding:.35rem .75rem;border-radius:20px;font-size:.8rem;font-weight:500}
.status-preparing{background:rgba(214,43,127,.15);color:#e8609c}
.info{color:#8fa0b3;font-size:.8rem;margin-top:1rem}
</style>
</head>
<body>
<div class="card">
    <h1>Get Ready</h1>
    <p>Recording will capture queries for <?php echo esc_html( $duration ); ?>s</p>
    <div class="timer" id="countdown">3</div>
    <div class="progress"><div class="progress-bar" id="progress" style="width:100%"></div></div>
    <span class="status status-preparing" id="status-badge">Preparing</span>
    <p class="info">You'll be redirected when recording starts</p>
</div>
<script>
(function(){
    var remaining=3;
    var el=document.getElementById('countdown');
    var bar=document.getElementById('progress');
    var badge=document.getElementById('status-badge');
    var interval=setInterval(function(){
        remaining--;
        if(remaining<=0){
            clearInterval(interval);
            el.textContent='Go!';
            el.classList.add('pulse');
            bar.style.width='0%';
            badge.textContent='Starting...';
            setTimeout(function(){
                window.location.href=<?php echo wp_json_encode( $redirect_url ); ?>;
            },400);
        } else {
            el.textContent=remaining;
            el.classList.remove('pulse');
            void el.offsetWidth;
            el.classList.add('pulse');
            bar.style.width=Math.round((remaining/3)*100)+'%';
        }
    },1000);
})();
</script>
</body>
</html>
