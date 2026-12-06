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

    return '<aside id="politicas-cookie-banner" role="region" aria-label="Preferências de cookies" style="position:fixed;z-index:99999;left:16px;right:16px;bottom:16px;max-width:760px;margin:auto;padding:18px;background:#fff;border:1px solid #bbb;border-radius:6px;box-shadow:0 2px 12px rgba(0,0,0,.2);color:#222">'
        . '<h3 style="margin-top:0">Preferências de cookies</h3>'
        . '<p>Cookies necessários são utilizados para o funcionamento do site. Escolha se permite cookies de análise e marketing. Consulte a <a href="' . $moduleUrl . '&policy=cookies">' . $title . '</a>.</p>'
        . '<form method="post" action="' . $moduleUrl . '" style="margin:0">'
        . '<input type="hidden" name="csrf_token" value="' . $csrfToken . '"><input type="hidden" name="action" value="save_cookie_consent">'
        . '<input type="hidden" name="necessary" value="1">'
        . '<label style="margin-right:16px"><input type="checkbox" checked disabled> Necessários</label>'
        . '<label style="margin-right:16px"><input type="checkbox" name="analytics" value="1"> Análise</label>'
        . '<label style="margin-right:16px"><input type="checkbox" name="marketing" value="1"> Marketing</label>'
        . '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">'
        . '<button class="btn btn-default" type="submit" name="cookie_preset" value="necessary">Recusar opcionais</button>'
        . '<button class="btn btn-primary" type="submit">Salvar preferências</button>'
        . '<button class="btn btn-success" type="submit" name="cookie_preset" value="all">Aceitar todos</button>'
        . '</div></form></aside>';
});
