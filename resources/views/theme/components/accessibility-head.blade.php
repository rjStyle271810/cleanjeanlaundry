@if(\App\Models\Setting::get('accessibility_tools_enabled', '1') === '1')
@php
    $a11yCssVer = file_exists(public_path('assets/plugins/pojo-accessibility/modules/legacy/assets/css/style.min.css'))
        ? filemtime(public_path('assets/plugins/pojo-accessibility/modules/legacy/assets/css/style.min.css'))
        : 1;
    $a11yThemeVer = file_exists(public_path('assets/plugins/pojo-accessibility/modules/legacy/assets/css/toolbar-theme.css'))
        ? filemtime(public_path('assets/plugins/pojo-accessibility/modules/legacy/assets/css/toolbar-theme.css'))
        : 1;
@endphp
<link rel="stylesheet" href="{{ asset('assets/plugins/pojo-accessibility/modules/legacy/assets/css/style.min.css') }}?v={{ $a11yCssVer }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/pojo-accessibility/modules/legacy/assets/css/toolbar-theme.css') }}?v={{ $a11yThemeVer }}">
<script>
(function(){try{var raw=localStorage.getItem('pojo-a11y');if(!raw)return;var d=JSON.parse(raw);if(!d||!d.variables||(d.variables.expires&&d.variables.expires<Date.now()))return;var apply=function(){if(!document.body)return false;var a=d.actions||{};for(var k in a){if(a[k]&&k!=='resize-plus'&&k!=='resize-minus')document.body.classList.add('pojo-a11y-'+k);}var fs=Number(d.variables.currentFontSize||100);if(fs!==100){document.body.classList.add('pojo-a11y-resize-font-'+fs);document.body.style.setProperty('--cj-a11y-scale',fs+'%');document.body.style.setProperty('--cj-a11y-heading-scale',(1.33*fs).toFixed(2)+'%');}return true;};if(!apply()){var obs=new MutationObserver(function(){if(apply())obs.disconnect();});obs.observe(document.documentElement,{childList:true,subtree:true});}}catch(e){}})();
</script>
@endif
