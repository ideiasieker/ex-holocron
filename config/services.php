<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    /*
     * Microsoft Graph (OneDrive). App registrado no Entra ID com permissões
     * delegadas Files.ReadWrite, offline_access e User.Read (especificação 8.2).
     * Os valores ficam só no .env de cada ambiente, pelo painel.
     */
    // Conta Google do escritório: Drive (backups) e Calendar/Meet. Credenciais vêm do ambiente (EasyPanel).
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
        'escopos' => 'https://www.googleapis.com/auth/drive.file https://www.googleapis.com/auth/calendar.events openid email',
    ],

    // Comunica PJe (DJEN): consulta pública, sem chave.
    'comunica' => [
        'url' => env('COMUNICA_URL', 'https://comunicaapi.pje.jus.br/api/v1'),
    ],

    // DataJud (CNJ): chave pública, por variável de ambiente. Pode mudar: não gravar no código.
    'datajud' => [
        'url' => env('DATAJUD_URL', 'https://api-publica.datajud.cnj.jus.br'),
        'chave' => env('DATAJUD_API_KEY'),
    ],

    'microsoft' => [
        'client_id' => env('ONEDRIVE_CLIENT_ID'),
        'client_secret' => env('ONEDRIVE_CLIENT_SECRET'),
        'tenant' => env('ONEDRIVE_TENANT_ID', 'common'),
        'escopos' => 'offline_access User.Read Files.ReadWrite',
        // Dev: lê as pastas reais, mas não cria pasta nem envia arquivo (D58).
        'somente_leitura' => (bool) env('ONEDRIVE_SOMENTE_LEITURA', false),
        // Dev only: permite apagar o arquivo de teste HOLOCRON-TESTE-* criado pelo próprio teste.
        'permitir_exclusao_teste' => (bool) env('ONEDRIVE_PERMITIR_EXCLUSAO_TESTE', false),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    // Lembretes de 24h a clientes externos. Desligado por padrão; ligar só em ambiente de teste validado ou produção.
    'lembretes_clientes' => [
        'ativo' => (bool) env('LEMBRETES_CLIENTES_ATIVO', false),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
