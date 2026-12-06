# Políticas e LGPD para WHMCS

Addon para publicação e gerenciamento de políticas de privacidade, termos de uso e cookies em uma instalação WHMCS. Também registra versões e preferências de consentimento e disponibiliza um fluxo manual para solicitações de remoção de dados.

**Desenvolvedor:** Launcher Tech  
**Módulo WHMCS:** `politicas`  
**Versão:** 1.0.0  
**Idioma da interface:** Português (Brasil)

## Compatibilidade

- WHMCS 9.1 ou superior.
- PHP 8.4 em uma versão do WHMCS compatível.
- O suporte ao PHP 8.4 requer também a versão apropriada do ionCube Loader. Consulte os requisitos oficiais da versão WHMCS instalada e atualize o WHMCS antes de alterar o PHP.

## Recursos

- Páginas de política de privacidade, termos de uso e política de cookies.
- Edição de título, conteúdo em texto simples e versão de cada documento na área administrativa.
- Link para a página de políticas no menu principal da área do cliente.
- Banner de preferências de cookies com opções para aceitar todos, recusar cookies opcionais ou salvar uma escolha personalizada.
- Registro de aceite dos termos e de leitura da política de privacidade, associados à versão vigente.
- Formulário autenticado para solicitações de remoção de dados e painel administrativo para análise e atualização do status.
- Proteção CSRF nos formulários e saída escapada para reduzir riscos de injeção de conteúdo.

## Instalação

1. Faça backup dos arquivos e do banco de dados WHMCS.
2. Copie a pasta `modules/addons/politicas` deste pacote para a pasta `modules/addons/` da instalação WHMCS. O arquivo principal deve ficar em `modules/addons/politicas/politicas.php`.
3. Na administração do WHMCS, acesse **Configurações > Módulos Addon**.
4. Ative **Políticas e LGPD** e conceda acesso aos grupos de administradores apropriados.
5. Abra o addon, revise e substitua os textos iniciais pelas políticas aprovadas para a sua organização. Atualize a versão do documento sempre que fizer uma alteração material.
6. Confira a página na área do cliente pelo endereço `index.php?m=politicas`.

Ao ativar o módulo, suas tabelas são criadas e os três documentos iniciais são inseridos. O arquivo `hooks.php` adiciona o link de navegação e exibe o banner quando ainda não há preferência de cookies registrada.

## Solicitações de remoção

O cliente precisa estar autenticado para enviar uma solicitação. Os pedidos são armazenados como pendentes e podem ser atualizados pela equipe para os estados em análise, aprovada, rejeitada ou concluída.

**O addon não executa remoções automaticamente.** A equipe deve verificar a identidade e analisar obrigações de retenção e outras exceções aplicáveis antes de atender ao pedido. Atualizar o status não exclui contas, faturas ou dados do WHMCS.

## Preferências e cookies

O addon registra escolhas para cookies necessários, de análise e de marketing. Guardar a preferência **não bloqueia automaticamente** scripts, pixels, cookies ou ferramentas de terceiros. Antes de coletar consentimento, integre o bloqueio e a liberação dessas ferramentas à configuração do site e teste o comportamento.

Para visitantes não autenticados, o registro usa um identificador aleatório mantido em cookie; no banco, o identificador é armazenado como hash. O addon não registra endereços IP.

## Importante

Os documentos inseridos na instalação são apenas avisos para configuração, não modelos jurídicos prontos. O addon não define bases legais, prazos de retenção, validade dos textos nem garante conformidade integral com a LGPD ou GDPR. Valide o conteúdo e os processos com profissionais apropriados para a sua organização.

## Desativação e dados

Desative o addon em **Configurações > Módulos Addon**. A desativação preserva as tabelas e os registros de consentimento e solicitações. Avalie obrigações de retenção e faça backup antes de qualquer remoção manual desses dados.
