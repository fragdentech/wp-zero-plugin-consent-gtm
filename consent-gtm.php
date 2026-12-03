<?php
defined( 'ABSPATH' ) || exit;

/**
 * Zero-plugin DSGVO / TDDDG § 25 consent-gated Google Tag Manager loader.
 *
 * - Never connects to googletagmanager.com until the visitor explicitly clicks Accept.
 * - Equally prominent Accept / Reject buttons (no dark patterns), 180-day TTL in localStorage.
 * - Exposes window.ftOpenCookieSettings() so the footer link can reopen preferences anytime.
 */
function ft_gtm_id() {
	if ( defined( 'FRAGDENTECH_GTM_ID' ) && is_string( FRAGDENTECH_GTM_ID ) ) {
		return trim( FRAGDENTECH_GTM_ID );
	}
	return ''; // Define FRAGDENTECH_GTM_ID in wp-config.php (e.g. 'GTM-XXXXXXX').
}

function ft_print_consent_and_gtm() {
	$gtm_id = ft_gtm_id();
	if ( $gtm_id === '' || ! preg_match( '/^GTM-[A-Z0-9]+$/i', $gtm_id ) ) {
		return;
	}
	$is_en       = function_exists( 'ft_effective_lang' ) && ft_effective_lang() === 'en';
	$privacy_url = function_exists( 'ft_legal_url' ) ? ft_legal_url( 'privacy' ) : home_url( $is_en ? '/en/privacy/' : '/datenschutz/' );
	$gtm_js      = wp_json_encode( $gtm_id );

	$aria_label  = $is_en ? 'Cookie preferences' : 'Cookie-Einstellungen';
	$text        = $is_en
		? 'We use optional analytics cookies (Google Tag Manager) to measure which guides help most. All browser tools work 100% locally without cookies.'
		: 'Wir nutzen optionale Analyse-Cookies (Google Tag Manager), um zu sehen, welche Guides am meisten helfen. Alle Browser-Tools laufen 100 % lokal ohne Cookies.';
	$privacy_lbl = $is_en ? 'Privacy Policy' : 'Datenschutz';
	$btn_reject  = $is_en ? 'Reject all' : 'Ablehnen';
	$btn_accept  = $is_en ? 'Accept' : 'Akzeptieren';
	?>
<style>
.ft-consent{position:fixed;left:16px;right:16px;bottom:16px;max-width:780px;margin:0 auto;z-index:9999;background:var(--surface,#fff);color:var(--text,#111827);border:1px solid var(--border,#d1d5db);border-radius:12px;padding:14px 18px;box-shadow:0 12px 32px rgba(0,0,0,.18);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 18px;font-size:.9rem;line-height:1.45}
.ft-consent[hidden]{display:none}
.ft-consent-copy{flex:1 1 360px;margin:0;color:var(--muted,#4b5563)}
.ft-consent-copy a{color:var(--text,#111827);text-decoration:underline;text-underline-offset:2px}
.ft-consent-actions{display:flex;flex-wrap:wrap;gap:8px;flex:0 0 auto}
.ft-consent-btn{appearance:none;border:1px solid var(--border,#9ca3af);background:transparent;color:var(--text,#111827);border-radius:8px;padding:8px 14px;font:inherit;font-weight:600;cursor:pointer;line-height:1.2}
.ft-consent-btn:hover,.ft-consent-btn:focus-visible{border-color:var(--text,#111827);outline:2px solid var(--accent,#2563eb);outline-offset:1px}
.ft-consent-btn--accept{background:var(--text,#111827);color:var(--bg,#fff);border-color:var(--text,#111827)}
.ft-consent-btn--accept:hover{opacity:.92}
</style>
<div id="ft-consent-banner" class="ft-consent" role="region" aria-label="<?php echo esc_attr( $aria_label ); ?>" hidden>
	<p class="ft-consent-copy"><?php echo esc_html( $text ); ?> <a href="<?php echo esc_url( $privacy_url ); ?>"><?php echo esc_html( $privacy_lbl ); ?></a>.</p>
	<div class="ft-consent-actions">
		<button type="button" class="ft-consent-btn" data-ft-consent="denied"><?php echo esc_html( $btn_reject ); ?></button>
		<button type="button" class="ft-consent-btn ft-consent-btn--accept" data-ft-consent="granted"><?php echo esc_html( $btn_accept ); ?></button>
	</div>
</div>
<script>
(function(){
	var KEY='ft_consent_v1',TTL_MS=180*24*60*60*1000,id=<?php echo $gtm_js; // phpcs: safe JSON string. ?>,loaded=false;
	var banner=document.getElementById('ft-consent-banner');
	window.dataLayer=window.dataLayer||[];
	window.gtag=window.gtag||function(){window.dataLayer.push(arguments);};
	window.gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied'});

	function readChoice(){
		try{
			var raw=window.localStorage.getItem(KEY);
			if(!raw){return null;}
			var obj=JSON.parse(raw);
			if(!obj||typeof obj.v!=='string'||typeof obj.ts!=='number'){return null;}
			if(Date.now()-obj.ts>TTL_MS){window.localStorage.removeItem(KEY);return null;}
			return obj.v;
		}catch(e){return null;}
	}
	function saveChoice(val){
		try{window.localStorage.setItem(KEY,JSON.stringify({v:val,ts:Date.now()}));}catch(e){}
	}
	function clearGaCookies(){
		try{
			document.cookie.split(';').forEach(function(c){
				var name=c.split('=')[0].trim();
				if(/^(_ga|_gid|_gat)/.test(name)){
					document.cookie=name+'=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/;SameSite=Lax';
					document.cookie=name+'=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/;domain=.'+location.hostname+';SameSite=Lax';
				}
			});
		}catch(e){}
	}
	function loadGtm(){
		if(loaded){return;}
		loaded=true;
		window.gtag('consent','update',{analytics_storage:'granted'});
		window.dataLayer.push({'gtm.start':new Date().getTime(),event:'gtm.js'});
		var s=document.createElement('script');
		s.async=true;
		s.src='https://www.googletagmanager.com/gtm.js?id='+encodeURIComponent(id);
		document.head.appendChild(s);
	}
	function scheduleGtm(){
		if(/[?&]gtm_debug=/.test(window.location.search)){loadGtm();return;}
		['pointerdown','keydown','scroll','touchstart'].forEach(function(ev){
			window.addEventListener(ev,loadGtm,{once:true,passive:true});
		});
		if('requestIdleCallback' in window){
			window.requestIdleCallback(loadGtm,{timeout:3500});
		}else{
			window.addEventListener('load',function(){window.setTimeout(loadGtm,2500);},{once:true});
		}
	}
	function hideBanner(){if(banner){banner.hidden=true;}}
	function showBanner(){if(banner){banner.hidden=false;}}

	window.ftOpenCookieSettings=function(ev){
		if(ev&&ev.preventDefault){ev.preventDefault();}
		showBanner();
		if(banner){
			var firstBtn=banner.querySelector('button');
			if(firstBtn){firstBtn.focus();}
		}
	};

	if(banner){
		banner.addEventListener('click',function(ev){
			var btn=ev.target&&ev.target.closest?ev.target.closest('[data-ft-consent]'):null;
			if(!btn){return;}
			var choice=btn.getAttribute('data-ft-consent');
			saveChoice(choice);
			hideBanner();
			if(choice==='granted'){
				loadGtm();
			}else{
				window.gtag('consent','update',{analytics_storage:'denied'});
				clearGaCookies();
			}
		});
	}

	document.addEventListener('click',function(ev){
		var trg=ev.target&&ev.target.closest?ev.target.closest('[data-ft-cookie-settings]'):null;
		if(trg){window.ftOpenCookieSettings(ev);}
	});

	var saved=readChoice();
	if(saved==='granted'){
		scheduleGtm();
	}else if(saved!=='denied'){
		showBanner();
	}
})();
</script>
	<?php
}
add_action( 'wp_footer', 'ft_print_consent_and_gtm', 90 );
