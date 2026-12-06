<div class="container">
    <h1>Políticas e Privacidade</h1>

    {if $message}
        <div class="alert alert-{$messageType|escape}">{$message|escape}</div>
    {/if}

    <ul class="nav nav-tabs" role="tablist">
        {foreach from=$documents item=document}
            <li role="presentation">
                <a href="{$moduleLink|escape}&amp;policy={$document.slug|escape}">{$document.title|escape}</a>
            </li>
        {/foreach}
    </ul>

    {foreach from=$documents item=document}
        <section id="policy-{$document.slug|escape}" style="margin:24px 0">
            <h2>{$document.title|escape} <small>versão {$document.version|escape}</small></h2>
            <div class="well" style="white-space:normal">{$document.content|escape|nl2br}</div>
        </section>
    {/foreach}

    {if $loggedIn}
        <section style="margin:32px 0">
            <h2>Preferências de cookies</h2>
            <p>Você pode alterar sua escolha a qualquer momento. A alteração registra novas preferências, mas não bloqueia sozinha cookies ou scripts de terceiros.</p>
            <form method="post" action="{$moduleLink|escape}">
                <input type="hidden" name="csrf_token" value="{$csrfToken|escape}">
                <input type="hidden" name="action" value="save_cookie_consent">
                <input type="hidden" name="necessary" value="1">
                <div class="checkbox"><label><input type="checkbox" checked disabled> Necessários</label></div>
                <div class="checkbox"><label><input type="checkbox" name="analytics" value="1"{if $cookieAnalytics} checked{/if}> Análise</label></div>
                <div class="checkbox"><label><input type="checkbox" name="marketing" value="1"{if $cookieMarketing} checked{/if}> Marketing</label></div>
                <button class="btn btn-default" type="submit">Salvar preferências</button>
            </form>
        </section>

        <section style="margin:32px 0">
            <h2>Registro de leitura e aceite</h2>
            <p>O registro identifica as versões consultadas. A confirmação de leitura da política de privacidade não substitui a definição de uma base legal adequada para cada tratamento.</p>
            <form method="post" action="{$moduleLink|escape}">
                <input type="hidden" name="csrf_token" value="{$csrfToken|escape}">
                <input type="hidden" name="action" value="accept_policies">
                <div class="checkbox"><label><input type="checkbox" name="privacy_ack" value="1" required> Confirmo que li a Política de Privacidade.</label></div>
                <div class="checkbox"><label><input type="checkbox" name="terms_accept" value="1" required> Li e aceito os Termos de Uso.</label></div>
                <button class="btn btn-primary" type="submit">Registrar</button>
            </form>
        </section>

        <section style="margin:32px 0">
            <h2>Solicitar remoção de dados</h2>
            <p>O pedido será analisado pela equipe. A remoção não é automática e poderá estar sujeita a obrigações legais de retenção ou outras exceções aplicáveis.</p>
            <form method="post" action="{$moduleLink|escape}">
                <input type="hidden" name="csrf_token" value="{$csrfToken|escape}">
                <input type="hidden" name="action" value="request_removal">
                <div class="form-group">
                    <label for="request_details">Detalhes (opcional)</label>
                    <textarea class="form-control" id="request_details" name="request_details" maxlength="4000" rows="4"></textarea>
                </div>
                <button class="btn btn-default" type="submit">Enviar solicitação</button>
            </form>
            {if $requests|@count > 0}
                <h3>Solicitações recentes</h3>
                <ul>
                    {foreach from=$requests item=request}
                        <li>Solicitação #{$request.id}: {$request.status|escape} — {$request.created_at|escape}</li>
                    {/foreach}
                </ul>
            {/if}
        </section>
    {else}
        <section style="margin:32px 0">
            <h2>Preferências de cookies</h2>
            <p>Você pode alterar sua escolha a qualquer momento. A alteração registra novas preferências, mas não bloqueia sozinha cookies ou scripts de terceiros.</p>
            <form method="post" action="{$moduleLink|escape}">
                <input type="hidden" name="csrf_token" value="{$csrfToken|escape}">
                <input type="hidden" name="action" value="save_cookie_consent">
                <input type="hidden" name="necessary" value="1">
                <div class="checkbox"><label><input type="checkbox" checked disabled> Necessários</label></div>
                <div class="checkbox"><label><input type="checkbox" name="analytics" value="1"{if $cookieAnalytics} checked{/if}> Análise</label></div>
                <div class="checkbox"><label><input type="checkbox" name="marketing" value="1"{if $cookieMarketing} checked{/if}> Marketing</label></div>
                <button class="btn btn-default" type="submit">Salvar preferências</button>
            </form>
        </section>
        <p><a href="clientarea.php">Entre na sua conta</a> para registrar o aceite de políticas ou solicitar remoção dos dados associados ao seu cadastro.</p>
    {/if}
</div>
