<?php

if (!defined('WHMCS')) {
    exit('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

const POLITICAS_VERSION = '1.1.0';

function politicas_config()
{
    return array(
        'name' => 'Políticas e LGPD',
        'description' => 'Gerenciamento de políticas, preferências de cookies e solicitações LGPD.',
        'author' => 'Launcher',
        'version' => POLITICAS_VERSION,
        'language' => 'portuguese-br',
        'fields' => array(),
    );
}

function politicas_activate()
{
    try {
        politicas_ensure_schema();
        politicas_seed_documents();
    } catch (Exception $exception) {
        return array(
            'status' => 'error',
            'description' => 'Não foi possível instalar as tabelas do addon: ' . $exception->getMessage(),
        );
    }

    return array(
        'status' => 'success',
        'description' => 'Addon ativado. Revise e publique os textos das políticas antes de usá-los.',
    );
}

function politicas_deactivate()
{
    return array(
        'status' => 'success',
        'description' => 'Addon desativado. Os registros e textos foram preservados.',
    );
}

function politicas_upgrade($vars)
{
    try {
        politicas_ensure_schema();
        politicas_seed_documents();
    } catch (Exception $exception) {
        return array(
            'status' => 'error',
            'description' => 'Não foi possível atualizar as tabelas do addon: ' . $exception->getMessage(),
        );
    }

    return array(
        'status' => 'success',
        'description' => 'Estrutura do addon verificada e atualizada.',
    );
}

function politicas_ensure_schema()
{
    $schema = Capsule::schema();

    if (!$schema->hasTable('mod_politicas_documents')) {
        $schema->create('mod_politicas_documents', function ($table) {
            $table->increments('id');
            $table->string('slug', 32)->unique();
            $table->string('page_slug', 32)->unique();
            $table->string('title', 191);
            $table->string('version', 32);
            $table->longText('content');
            $table->timestamps();
        });
    }

    if (!$schema->hasColumn('mod_politicas_documents', 'page_slug')) {
        $schema->table('mod_politicas_documents', function ($table) {
            $table->string('page_slug', 32)->nullable()->unique();
        });
    }

    $documents = Capsule::table('mod_politicas_documents')->whereNull('page_slug')->get(array('id', 'slug'));
    foreach ($documents as $document) {
        Capsule::table('mod_politicas_documents')->where('id', $document->id)->update(array(
            'page_slug' => $document->slug,
        ));
    }

    if (!$schema->hasTable('mod_politicas_consents')) {
        $schema->create('mod_politicas_consents', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('client_id')->nullable()->index();
            $table->char('visitor_hash', 64)->nullable()->index();
            $table->string('consent_type', 40);
            $table->string('version', 32);
            $table->boolean('accepted');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    if (!$schema->hasTable('mod_politicas_removal_requests')) {
        $schema->create('mod_politicas_removal_requests', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('client_id')->index();
            $table->text('request_details')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }
}

function politicas_seed_documents()
{
    $documents = array(
        'privacy' => array(
            'title' => 'Política de Privacidade',
            'content' => 'Configure aqui a política de privacidade da sua empresa. Informe, entre outros pontos, quais dados são tratados, as finalidades, bases legais, compartilhamentos, prazos de retenção e como exercer os direitos do titular. Este texto inicial não é uma política jurídica pronta.',
        ),
        'terms' => array(
            'title' => 'Termos de Uso',
            'content' => 'Configure aqui os termos de uso aplicáveis aos seus serviços. Revise este conteúdo para refletir sua operação e obter orientação jurídica quando necessário.',
        ),
        'cookies' => array(
            'title' => 'Política de Cookies',
            'content' => 'Descreva aqui os cookies e tecnologias utilizados no seu site, suas finalidades, duração e como gerenciar preferências. O banner deste addon registra preferências, mas não bloqueia scripts ou cookies de terceiros.',
        ),
    );

    foreach ($documents as $slug => $document) {
        $exists = Capsule::table('mod_politicas_documents')->where('slug', $slug)->exists();
        if (!$exists) {
            Capsule::table('mod_politicas_documents')->insert(array(
                'slug' => $slug,
                'page_slug' => $slug,
                'title' => $document['title'],
                'version' => '1.0',
                'content' => $document['content'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
    }
}

function politicas_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function politicas_csrf_token()
{
    if (empty($_SESSION['mod_politicas_csrf'])) {
        $_SESSION['mod_politicas_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['mod_politicas_csrf'];
}

function politicas_csrf_is_valid()
{
    return isset($_POST['csrf_token'], $_SESSION['mod_politicas_csrf'])
        && is_string($_POST['csrf_token'])
        && is_string($_SESSION['mod_politicas_csrf'])
        && hash_equals($_SESSION['mod_politicas_csrf'], $_POST['csrf_token']);
}

function politicas_redirect_client()
{
    header('Location: index.php?m=politicas');
    exit;
}

function politicas_store_consent($clientId, $visitorHash, $type, $version, $accepted)
{
    Capsule::table('mod_politicas_consents')->insert(array(
        'client_id' => $clientId ? (int) $clientId : null,
        'visitor_hash' => $visitorHash,
        'consent_type' => $type,
        'version' => $version,
        'accepted' => $accepted ? 1 : 0,
        'created_at' => date('Y-m-d H:i:s'),
    ));
}

function politicas_visitor_identity()
{
    $visitorId = isset($_COOKIE['politicas_visitor']) ? $_COOKIE['politicas_visitor'] : '';
    if (!is_string($visitorId) || !preg_match('/^[a-f0-9]{64}$/', $visitorId)) {
        $visitorId = bin2hex(random_bytes(32));
    }

    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    setcookie('politicas_visitor', $visitorId, array(
        'expires' => time() + (365 * 24 * 60 * 60),
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    $_COOKIE['politicas_visitor'] = $visitorId;

    return hash('sha256', $visitorId);
}

function politicas_set_cookie_choice($choice)
{
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    setcookie('politicas_cookie_choice', $choice, array(
        'expires' => time() + (365 * 24 * 60 * 60),
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    $_COOKIE['politicas_cookie_choice'] = $choice;
}

function politicas_clientarea($vars)
{
    politicas_ensure_schema();

    $documents = Capsule::table('mod_politicas_documents')->orderBy('id')->get();
    $documentMap = array();
    $pageDocuments = array();
    foreach ($documents as $document) {
        $displayContent = $document->content;
        for ($decodePass = 0; $decodePass < 3; $decodePass++) {
            $decodedContent = html_entity_decode($displayContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($decodedContent === $displayContent) {
                break;
            }
            $displayContent = $decodedContent;
        }
        $document->display_content = $displayContent;
        $documentMap[$document->slug] = $document;
        if (!empty($document->page_slug)) {
            $pageDocuments[$document->page_slug] = $document;
        }
    }

    $policySlug = isset($_GET['policy']) && is_string($_GET['policy']) ? $_GET['policy'] : '';
    $selectedDocument = $policySlug !== '' && isset($pageDocuments[$policySlug])
        ? $pageDocuments[$policySlug]
        : null;
    $policyNotFound = $policySlug !== '' && !$selectedDocument;

    $message = '';
    $messageType = 'success';
    $loggedIn = !empty($_SESSION['uid']);
    $cookieChoice = isset($_COOKIE['politicas_cookie_choice']) && is_string($_COOKIE['politicas_cookie_choice'])
        ? explode(',', $_COOKIE['politicas_cookie_choice'])
        : array();
    $cookieChoice = array_intersect($cookieChoice, array('necessary', 'analytics', 'marketing'));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!politicas_csrf_is_valid()) {
            $message = 'Sua sessão expirou ou o formulário é inválido. Atualize a página e tente novamente.';
            $messageType = 'danger';
        } else {
            $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

            if ($action === 'save_cookie_consent') {
                $preset = isset($_POST['cookie_preset']) ? $_POST['cookie_preset'] : '';
                if ($preset === 'all') {
                    $analytics = true;
                    $marketing = true;
                } elseif ($preset === 'necessary') {
                    $analytics = false;
                    $marketing = false;
                } else {
                    $analytics = isset($_POST['analytics']) && $_POST['analytics'] === '1';
                    $marketing = isset($_POST['marketing']) && $_POST['marketing'] === '1';
                }

                $cookieDocument = isset($documentMap['cookies']) ? $documentMap['cookies'] : null;
                if ($cookieDocument) {
                    $clientId = $loggedIn ? (int) $_SESSION['uid'] : null;
                    $visitorHash = $loggedIn ? null : politicas_visitor_identity();
                    politicas_store_consent($clientId, $visitorHash, 'cookie_necessary', $cookieDocument->version, true);
                    politicas_store_consent($clientId, $visitorHash, 'cookie_analytics', $cookieDocument->version, $analytics);
                    politicas_store_consent($clientId, $visitorHash, 'cookie_marketing', $cookieDocument->version, $marketing);
                    $choice = 'necessary';
                    if ($analytics) {
                        $choice .= ',analytics';
                    }
                    if ($marketing) {
                        $choice .= ',marketing';
                    }
                    politicas_set_cookie_choice($choice);
                }
                $_SESSION['mod_politicas_flash'] = 'Preferências de cookies salvas.';
                politicas_redirect_client();
            } elseif ($action === 'accept_policies') {
                if (!$loggedIn) {
                    $message = 'Entre na sua conta para registrar o aceite dos termos e a ciência da política de privacidade.';
                    $messageType = 'danger';
                } elseif (empty($_POST['privacy_ack']) || empty($_POST['terms_accept'])) {
                    $message = 'Confirme a leitura da política de privacidade e aceite os termos para continuar.';
                    $messageType = 'danger';
                } elseif (!isset($documentMap['privacy'], $documentMap['terms'])) {
                    $message = 'As políticas ainda não estão configuradas. Contate o suporte.';
                    $messageType = 'danger';
                } else {
                    politicas_store_consent((int) $_SESSION['uid'], null, 'privacy_ack', $documentMap['privacy']->version, true);
                    politicas_store_consent((int) $_SESSION['uid'], null, 'terms_acceptance', $documentMap['terms']->version, true);
                    $_SESSION['mod_politicas_flash'] = 'Registro de leitura e aceite salvo.';
                    politicas_redirect_client();
                }
            } elseif ($action === 'request_removal') {
                if (!$loggedIn) {
                    $message = 'Entre na sua conta para solicitar a remoção dos seus dados.';
                    $messageType = 'danger';
                } else {
                    $details = isset($_POST['request_details']) && is_string($_POST['request_details'])
                        ? trim($_POST['request_details'])
                        : '';
                    if (strlen($details) > 4000) {
                        $message = 'Os detalhes da solicitação devem ter no máximo 4.000 caracteres.';
                        $messageType = 'danger';
                    } else {
                        Capsule::table('mod_politicas_removal_requests')->insert(array(
                            'client_id' => (int) $_SESSION['uid'],
                            'request_details' => $details !== '' ? $details : null,
                            'status' => 'pending',
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ));
                        $_SESSION['mod_politicas_flash'] = 'Sua solicitação foi registrada para análise da equipe.';
                        politicas_redirect_client();
                    }
                }
            }
        }
    }

    if (!empty($_SESSION['mod_politicas_flash'])) {
        $message = $_SESSION['mod_politicas_flash'];
        unset($_SESSION['mod_politicas_flash']);
    }

    $requests = array();
    if ($loggedIn) {
        $requests = Capsule::table('mod_politicas_removal_requests')
            ->where('client_id', (int) $_SESSION['uid'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
    }

    return array(
        'pagetitle' => $selectedDocument ? $selectedDocument->title : 'Políticas e Privacidade',
        'breadcrumb' => $selectedDocument
            ? array(
                'index.php?m=politicas' => 'Políticas e Privacidade',
                'index.php?m=politicas&policy=' . rawurlencode($selectedDocument->page_slug) => $selectedDocument->title,
            )
            : array('index.php?m=politicas' => 'Políticas e Privacidade'),
        'templatefile' => 'clientarea',
        'requirelogin' => false,
        'forcessl' => true,
        'vars' => array(
            'documents' => $pageDocuments,
            'selectedDocument' => $selectedDocument,
            'policyNotFound' => $policyNotFound,
            'message' => $message,
            'messageType' => $messageType,
            'loggedIn' => $loggedIn,
            'requests' => $requests,
            'cookieAnalytics' => in_array('analytics', $cookieChoice, true),
            'cookieMarketing' => in_array('marketing', $cookieChoice, true),
            'csrfToken' => politicas_escape(politicas_csrf_token()),
            'moduleLink' => $vars['modulelink'],
        ),
    );
}

function politicas_output($vars)
{
    politicas_ensure_schema();

    $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? $_GET['tab'] : 'documents';
    $allowedTabs = array('documents', 'consents', 'requests');
    if (!in_array($tab, $allowedTabs, true)) {
        $tab = 'documents';
    }

    $notice = '';
    $noticeType = 'success';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!politicas_csrf_is_valid()) {
            $notice = 'Sessão expirada ou token inválido. Atualize a página e tente novamente.';
            $noticeType = 'danger';
        } else {
            $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
            if ($action === 'save_document') {
                $documentId = isset($_POST['document_id']) ? (int) $_POST['document_id'] : 0;
                $pageSlug = isset($_POST['page_slug']) && is_string($_POST['page_slug']) ? trim($_POST['page_slug']) : '';
                $title = isset($_POST['title']) && is_string($_POST['title']) ? trim($_POST['title']) : '';
                $version = isset($_POST['version']) && is_string($_POST['version']) ? trim($_POST['version']) : '';
                $content = isset($_POST['content']) && is_string($_POST['content']) ? trim($_POST['content']) : '';
                if ($documentId < 1 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $pageSlug) || strlen($pageSlug) > 32) {
                    $notice = 'Informe um slug válido, usando letras minúsculas, números e hífens (máximo de 32 caracteres).';
                    $noticeType = 'danger';
                } elseif ($title === '' || strlen($title) > 191 || $version === '' || strlen($version) > 32 || strlen($content) > 100000) {
                    $notice = 'Informe um título e uma versão (máximo de 32 caracteres). O conteúdo pode ter até 100.000 caracteres.';
                    $noticeType = 'danger';
                } elseif (!Capsule::table('mod_politicas_documents')->where('id', $documentId)->exists()) {
                    $notice = 'Política não encontrada.';
                    $noticeType = 'danger';
                } elseif (Capsule::table('mod_politicas_documents')->where('page_slug', $pageSlug)->where('id', '<>', $documentId)->exists()) {
                    $notice = 'Este slug já está sendo usado por outra política.';
                    $noticeType = 'danger';
                } else {
                    Capsule::table('mod_politicas_documents')->where('id', $documentId)->update(array(
                        'page_slug' => $pageSlug,
                        'title' => $title,
                        'version' => $version,
                        'content' => $content,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                    $notice = 'Política atualizada.';
                }
            } elseif ($action === 'update_request') {
                $requestId = isset($_POST['request_id']) ? (int) $_POST['request_id'] : 0;
                $status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
                $adminNote = isset($_POST['admin_note']) && is_string($_POST['admin_note']) ? trim($_POST['admin_note']) : '';
                $validStatuses = array('pending', 'in_review', 'approved', 'rejected', 'completed');
                if ($requestId < 1 || !in_array($status, $validStatuses, true) || strlen($adminNote) > 4000) {
                    $notice = 'Dados inválidos para atualizar a solicitação.';
                    $noticeType = 'danger';
                } else {
                    Capsule::table('mod_politicas_removal_requests')->where('id', $requestId)->update(array(
                        'status' => $status,
                        'admin_note' => $adminNote !== '' ? $adminNote : null,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                    $notice = 'Solicitação atualizada. A remoção de dados não é executada automaticamente por este addon.';
                }
            }
        }
    }

    $moduleLink = isset($vars['modulelink']) ? $vars['modulelink'] : 'addonmodules.php?module=politicas';
    $csrf = politicas_escape(politicas_csrf_token());
    echo '<div class="container-fluid">';
    echo '<h2>Políticas e LGPD</h2>';
    echo '<p>Gerencie os textos, consulte registros e analise solicitações de titulares.</p>';
    echo '<ul class="nav nav-tabs">';
    $tabs = array('documents' => 'Políticas', 'consents' => 'Consentimentos', 'requests' => 'Remoção de dados');
    foreach ($tabs as $tabKey => $label) {
        $active = $tab === $tabKey ? ' class="active"' : '';
        echo '<li' . $active . '><a href="' . politicas_escape($moduleLink) . '&tab=' . politicas_escape($tabKey) . '">' . politicas_escape($label) . '</a></li>';
    }
    echo '</ul>';
    if ($notice !== '') {
        echo '<div class="alert alert-' . politicas_escape($noticeType) . '">' . politicas_escape($notice) . '</div>';
    }

    if ($tab === 'documents') {
        $documents = Capsule::table('mod_politicas_documents')->orderBy('id')->get();
        foreach ($documents as $document) {
            echo '<form method="post" action="' . politicas_escape($moduleLink) . '&tab=documents" class="panel panel-default" style="margin-top:20px">';
            echo '<div class="panel-heading"><strong>' . politicas_escape($document->title) . '</strong></div><div class="panel-body">';
            echo '<input type="hidden" name="csrf_token" value="' . $csrf . '">';
            echo '<input type="hidden" name="action" value="save_document">';
            echo '<input type="hidden" name="document_id" value="' . (int) $document->id . '">';
            echo '<div class="row"><div class="col-md-4"><label>Slug da página</label><input class="form-control" name="page_slug" maxlength="32" pattern="[a-z0-9]+(-[a-z0-9]+)*" required value="' . politicas_escape($document->page_slug) . '"><p class="help-block">URL: index.php?m=politicas&amp;policy=' . politicas_escape($document->page_slug) . '</p></div>';
            echo '<div class="col-md-5"><label>Título</label><input class="form-control" name="title" maxlength="191" required value="' . politicas_escape($document->title) . '"></div>';
            echo '<div class="col-md-3"><label>Versão</label><input class="form-control" name="version" maxlength="32" required value="' . politicas_escape($document->version) . '"></div></div>';
            echo '<div style="margin-top:12px"><label>Conteúdo (texto simples)</label><textarea class="form-control" name="content" rows="8" maxlength="100000">' . politicas_escape($document->content) . '</textarea></div>';
            echo '<p class="help-block">Ao alterar o conteúdo de forma material, atualize a versão para que novos registros de aceite identifiquem o texto aplicável.</p>';
            echo '<button class="btn btn-primary" type="submit">Salvar política</button>';
            echo '</div></form>';
        }
    } elseif ($tab === 'consents') {
        $consents = Capsule::table('mod_politicas_consents')
            ->leftJoin('tblclients', 'mod_politicas_consents.client_id', '=', 'tblclients.id')
            ->select('mod_politicas_consents.*', 'tblclients.firstname', 'tblclients.lastname')
            ->orderBy('mod_politicas_consents.created_at', 'desc')
            ->limit(100)
            ->get();
        echo '<div class="table-responsive" style="margin-top:20px"><table class="table table-striped"><thead><tr><th>Data</th><th>Cliente</th><th>Tipo</th><th>Versão</th><th>Resultado</th></tr></thead><tbody>';
        foreach ($consents as $consent) {
            $clientName = $consent->client_id
                ? trim($consent->firstname . ' ' . $consent->lastname) . ' (#' . (int) $consent->client_id . ')'
                : 'Visitante';
            echo '<tr><td>' . politicas_escape($consent->created_at) . '</td><td>' . politicas_escape($clientName) . '</td><td>' . politicas_escape($consent->consent_type) . '</td><td>' . politicas_escape($consent->version) . '</td><td>' . ($consent->accepted ? 'Aceito' : 'Recusado') . '</td></tr>';
        }
        echo '</tbody></table></div><p>Exibindo até 100 registros recentes. Endereços IP não são armazenados por este addon.</p>';
    } else {
        $requests = Capsule::table('mod_politicas_removal_requests')
            ->join('tblclients', 'mod_politicas_removal_requests.client_id', '=', 'tblclients.id')
            ->select('mod_politicas_removal_requests.*', 'tblclients.firstname', 'tblclients.lastname', 'tblclients.email')
            ->orderBy('mod_politicas_removal_requests.created_at', 'desc')
            ->limit(100)
            ->get();
        foreach ($requests as $request) {
            echo '<form method="post" action="' . politicas_escape($moduleLink) . '&tab=requests" class="panel panel-default" style="margin-top:20px">';
            echo '<div class="panel-heading"><strong>Solicitação #' . (int) $request->id . '</strong> — ' . politicas_escape(trim($request->firstname . ' ' . $request->lastname)) . ' (#' . (int) $request->client_id . ', ' . politicas_escape($request->email) . ')</div>';
            echo '<div class="panel-body"><p><strong>Recebida:</strong> ' . politicas_escape($request->created_at) . ' &nbsp; <strong>Detalhes:</strong> ' . nl2br(politicas_escape($request->request_details)) . '</p>';
            echo '<input type="hidden" name="csrf_token" value="' . $csrf . '"><input type="hidden" name="action" value="update_request"><input type="hidden" name="request_id" value="' . (int) $request->id . '">';
            echo '<div class="row"><div class="col-md-4"><label>Status</label><select class="form-control" name="status">';
            $statuses = array('pending' => 'Pendente', 'in_review' => 'Em análise', 'approved' => 'Aprovada', 'rejected' => 'Rejeitada', 'completed' => 'Concluída');
            foreach ($statuses as $statusKey => $statusLabel) {
                $selected = $request->status === $statusKey ? ' selected' : '';
                echo '<option value="' . politicas_escape($statusKey) . '"' . $selected . '>' . politicas_escape($statusLabel) . '</option>';
            }
            echo '</select></div><div class="col-md-8"><label>Nota interna</label><input class="form-control" name="admin_note" maxlength="4000" value="' . politicas_escape($request->admin_note) . '"></div></div>';
            echo '<p class="help-block">A decisão e qualquer exclusão devem ser executadas pela equipe conforme obrigações de retenção e validação de identidade; este addon não apaga contas nem dados.</p>';
            echo '<button class="btn btn-primary" type="submit">Atualizar solicitação</button></div></form>';
        }
        if (count($requests) === 0) {
            echo '<p style="margin-top:20px">Nenhuma solicitação registrada.</p>';
        }
    }
    echo '</div>';
}
