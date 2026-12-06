<?php

if (!defined('WHMCS')) {
    exit('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

add_hook('ClientAreaPrimaryNavbar', 1, function ($primaryNavbar) {
    $primaryNavbar->addChild('politicasWhmcs', array(
        'name' => 'politicasWhmcs',
        'label' => 'Políticas e Privacidade',
        'uri' => 'index.php?m=politicas',
        'order' => 99,
    ));
});

add_hook('ClientAreaFooterOutput', 1, function ($vars) {
    if (!Capsule::schema()->hasTable('mod_politicas_documents')) {
        return '';
    }

    $choice = isset($_COOKIE['politicas_cookie_choice']) && is_string($_COOKIE['politicas_cookie_choice'])
        ? $_COOKIE['politicas_cookie_choice']
        : '';
    if ($choice !== '') {
        return '';
    }

    $document = Capsule::table('mod_politicas_documents')->where('slug', 'cookies')->first();
    if (!$document) {
        return '';
    }

    if (empty($_SESSION['mod_politicas_csrf'])) {
        $_SESSION['mod_politicas_csrf'] = bin2hex(random_bytes(32));
    }
    $csrfToken = htmlspecialchars($_SESSION['mod_politicas_csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $moduleUrl = 'index.php?m=politicas';
    $title = htmlspecialchars($document->title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $pageSlug = isset($document->page_slug) && $document->page_slug !== ''
        ? $document->page_slug
        : $document->slug;
    $policyUrl = htmlspecialchars($moduleUrl . '&policy=' . rawurlencode($pageSlug), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<aside id="politicas-cookie-banner" role="region" aria-label="Preferências de cookies" style="position:fixed;z-index:99999;left:auto;right:16px;bottom:16px;width:calc(100vw - 32px);max-width:420px;box-sizing:border-box;padding:16px;background:#fff;border:1px solid #bbb;border-radius:6px;box-shadow:0 2px 12px rgba(0,0,0,.2);color:#222;font-size:14px;line-height:1.45">'
        . '<div id="politicas-cookie-banner-content">'
        . '<h3 style="font-size:20px;line-height:1.25;margin:0 0 8px">Preferências de cookies</h3>'
        . '<p style="font-size:14px;line-height:1.45;margin:0 0 12px">Cookies necessários são utilizados para o funcionamento do site. Escolha se permite cookies de análise e marketing. Consulte a <a href="' . $policyUrl . '">' . $title . '</a>.</p>'
        . '<form method="post" action="' . $moduleUrl . '" style="margin:0">'
        . '<input type="hidden" name="csrf_token" value="' . $csrfToken . '"><input type="hidden" name="action" value="save_cookie_consent">'
        . '<input type="hidden" name="necessary" value="1">'
        . '<label style="margin-right:16px"><input type="checkbox" checked disabled> Necessários</label>'
        . '<label style="margin-right:16px"><input type="checkbox" name="analytics" value="1"> Análise</label>'
        . '<label style="margin-right:16px"><input type="checkbox" name="marketing" value="1"> Marketing</label>'
        . '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">'
        . '<button class="btn btn-default" type="submit" name="cookie_preset" value="necessary" style="font-size:13px;padding:7px 10px;white-space:nowrap">Recusar opcionais</button>'
        . '<button class="btn btn-primary" type="submit" style="font-size:13px;padding:7px 10px;white-space:nowrap">Salvar</button>'
        . '<button class="btn btn-success" type="submit" name="cookie_preset" value="all" style="font-size:13px;padding:7px 10px;white-space:nowrap">Aceitar todos</button>'
        . '</div></form></div>'
        . '<button id="politicas-cookie-banner-reopen" class="btn btn-default" type="button" aria-expanded="true" style="display:none">Gerenciar cookies</button>'
        . '</aside>'
        . '<script>(function(){'
        . 'var banner=document.getElementById("politicas-cookie-banner");'
        . 'var content=document.getElementById("politicas-cookie-banner-content");'
        . 'var reopen=document.getElementById("politicas-cookie-banner-reopen");'
        . 'if(!banner||!content||!reopen){return;}'
        . 'var timer;'
        . 'function stopAutoMinimize(){window.clearTimeout(timer);window.removeEventListener("scroll",onScroll);}'
        . 'function minimize(){content.style.display="none";reopen.style.display="inline-block";banner.style.width="auto";banner.style.padding="8px 12px";reopen.setAttribute("aria-expanded","false");stopAutoMinimize();}'
        . 'function onScroll(){if((window.pageYOffset||document.documentElement.scrollTop)>120){minimize();}}'
        . 'function reopenBanner(){stopAutoMinimize();content.style.display="block";reopen.style.display="none";banner.style.width="calc(100vw - 32px)";banner.style.padding="16px";reopen.setAttribute("aria-expanded","true");}'
        . 'timer=window.setTimeout(minimize,12000);'
        . 'window.addEventListener("scroll",onScroll,{passive:true});'
        . 'reopen.addEventListener("click",reopenBanner);'
        . '})();</script>';
});
