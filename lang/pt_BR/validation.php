<?php

return [
    'confirmed' => 'A confirmação do campo :attribute não confere.',
    'email' => 'Informe um :attribute válido.',
    'max' => [
        'string' => 'O campo :attribute deve ter no máximo :max caracteres.',
    ],
    'min' => [
        'string' => 'O campo :attribute deve ter no mínimo :min caracteres.',
    ],
    'password' => [
        'letters' => 'A :attribute deve ter pelo menos uma letra.',
        'mixed' => 'A :attribute deve ter letras maiúsculas e minúsculas.',
        'numbers' => 'A :attribute deve ter pelo menos um número.',
        'symbols' => 'A :attribute deve ter pelo menos um caractere especial (por exemplo: ! @ # $ %).',
        'uncompromised' => 'Esta :attribute já apareceu em um vazamento de dados. Escolha outra.',
    ],
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser um texto.',

    'custom' => [
        'password' => [
            'regex' => 'A senha deve ter pelo menos uma letra maiúscula.',
        ],
    ],

    'attributes' => [
        'email' => 'e-mail',
        'password' => 'senha',
        'name' => 'nome',
    ],
];
