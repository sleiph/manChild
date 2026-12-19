<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/pet.css') }}">
</head>
<body>
    <main class="device">
        <div class="shell">
            <div class="bezel">
                <canvas id="screen" width="128" height="128" aria-label="Tela do amigo virtual"></canvas>
            </div>

            <div class="buttons">
                @foreach ([
                    ['status', 'Status', '1'],
                    ['play',   'Entretenimento', '2'],
                    ['feed',   'Comida', '3'],
                    ['clean',  'Limpar', '4'],
                    ['yes',    'Sim', '5'],
                    ['no',     'Não', '6'],
                ] as [$action, $label, $key])
                    <button type="button" class="btn btn-{{ $action }}" data-action="{{ $action }}" data-key="{{ $key }}" title="{{ $label }} (tecla {{ $key }})">
                        <span class="cap"></span>
                        <span class="lbl">{{ $label }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </main>

    <script src="{{ asset('js/pet.js') }}"></script>
</body>
</html>
