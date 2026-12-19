<?php

/*
|--------------------------------------------------------------------------
| Balanceamento do amigo virtual
|--------------------------------------------------------------------------
| Tudo que mexe na "sensação" do jogo fica aqui, para ajustar sem tocar
| no código.
*/

return [

    // Tempo offline máximo (em minutos) que conta de uma vez só.
    // Evita voltar depois de dias e encontrar tudo no limite.
    'max_elapsed_minutes' => 480,

    // Variação por minuto de cada barra.
    'decay_per_minute' => [
        'hunger' => -0.8,      // vai esvaziando
        'bathroom' => 0.6,     // vai enchendo
        'happiness' => -0.5,   // vai caindo
        'tiredness' => -0.3,   // descansa devagar sozinho
    ],

    // Pontos de XP para subir de nível.
    'xp_per_level' => 50,

    // Efeito de cada ação nas barras.
    'actions' => [
        'feed' => [
            'stats' => ['hunger' => 30, 'bathroom' => 20],
            'xp' => 5,
            'effect' => 'food',
            'message' => 'Nham nham! Mais um prato, por favor.',
        ],
        'play' => [
            'stats' => ['happiness' => 25, 'tiredness' => 15],
            'xp' => 5,
            'effect' => 'heart',
            'message' => 'Videogame e vida!',
        ],
        'clean' => [
            'stats' => ['bathroom' => -100, 'hunger' => -15, 'tiredness' => 10],
            'xp' => 5,
            'effect' => 'sparkle',
            'message' => 'Tudo limpinho!',
        ],
    ],

    // Limites a partir dos quais a ação é recusada.
    'refusals' => [
        'feed' => ['stat' => 'hunger', 'at_least' => 95, 'message' => 'Estou cheio!'],
        'play' => ['stat' => 'tiredness', 'at_least' => 90, 'message' => 'Muito cansado...'],
        'clean' => ['stat' => 'bathroom', 'at_most' => 5, 'message' => 'Nao precisa agora.'],
    ],

    // Limites que definem o humor exibido na tela.
    'mood' => [
        'sleepy_tiredness' => 80,
        'bathroom' => 80,
        'hungry' => 20,
        'sad' => 25,
        'happy' => 75,
    ],
];
