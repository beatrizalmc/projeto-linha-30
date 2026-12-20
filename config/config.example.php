<?php
// Copie este arquivo para config.php e preencha. config.php nunca vai para o Git.
// Na HostGator, a pasta config/ fica FORA de public_html.
return [
    'app' => [
        'nome'     => 'Linha 30',
        'ambiente' => 'producao',          // 'desenvolvimento' mostra erros na tela
        'base_url' => '',                  // ex.: '' na raiz do domínio, '/linha30' em subpasta
        'fuso'     => 'America/Sao_Paulo',
    ],
    'db' => [
        'dsn'     => 'mysql:host=localhost;dbname=SEU_BANCO;charset=utf8mb4',
        'usuario' => 'SEU_USUARIO',
        'senha'   => 'SUA_SENHA',
    ],
    'gemini' => [
        'chave'  => '',                    // vazio = só a regra de reserva
        'modelo' => 'gemini-3.5-flash',    // confira o nome no Google AI Studio
    ],
];
