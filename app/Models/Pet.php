<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Carbon\CarbonInterface;

class Pet extends Model
{
    public const STATS = ['hunger', 'bathroom', 'happiness', 'tiredness'];

    protected $fillable = [
        'name', 'hunger', 'bathroom', 'happiness', 'tiredness',
        'xp', 'pending_action', 'last_tick_at',
    ];

    /** Valores iniciais (também ficam na migration). */
    protected $attributes = [
        'name' => 'Man-child',
        'hunger' => 70,
        'bathroom' => 20,
        'happiness' => 70,
        'tiredness' => 20,
        'xp' => 0,
    ];

    protected function casts(): array
    {
        return [
            'hunger' => 'float',
            'bathroom' => 'float',
            'happiness' => 'float',
            'tiredness' => 'float',
            'xp' => 'integer',
            'last_tick_at' => 'datetime',
        ];
    }

    /**
     * Pega (ou cria) o bichinho ligado à sessão do navegador e já aplica
     * o tempo que passou desde a última visita.
     */
    public static function forSession(Request $request): self
    {
        $id = $request->session()->get('pet_id');
        $pet = $id ? static::find($id) : null;

        if (! $pet) {
            $pet = static::create(['last_tick_at' => now()]);
            $request->session()->put('pet_id', $pet->id);
        }

        $pet->tick();

        return $pet;
    }

    /**
     * Faz o tempo passar: fome cai, banheiro enche, etc.
     */
    public function tick(?CarbonInterface $now = null): void
    {
        $now ??= now();

        $seconds = max(0, $this->last_tick_at->diffInSeconds($now, false));
        $minutes = min(config('pet.max_elapsed_minutes'), $seconds / 60);

        foreach (config('pet.decay_per_minute') as $stat => $rate) {
            $this->adjust($stat, $rate * $minutes);
        }

        $this->last_tick_at = $now;
        $this->save();
    }

    /**
     * Executa feed / play / clean.
     *
     * @return array{ok: bool, message: string, effect: ?string}
     */
    public function perform(string $action): array
    {
        $rules = config("pet.actions.$action");

        if ($refusal = $this->refusalFor($action)) {
            return ['ok' => false, 'message' => $refusal, 'effect' => null];
        }

        foreach ($rules['stats'] as $stat => $delta) {
            $this->adjust($stat, $delta);
        }

        $levelBefore = $this->level;
        $this->xp += $rules['xp'];
        $this->save();

        $message = $this->level > $levelBefore
            ? "Subiu para o nivel {$this->level}!"
            : $rules['message'];

        return ['ok' => true, 'message' => $message, 'effect' => $rules['effect']];
    }

    /**
     * Botões sim / não. Por enquanto só limpa a pergunta pendente;
     * as ações que dependem de confirmação entram aqui no futuro.
     *
     * @return array{ok: bool, message: string, effect: ?string}
     */
    public function answer(bool $yes): array
    {
        if ($this->pending_action === null) {
            return ['ok' => false, 'message' => 'Nada para confirmar.', 'effect' => null];
        }

        $this->pending_action = null;
        $this->save();

        return ['ok' => true, 'message' => $yes ? 'Combinado!' : 'Tudo bem.', 'effect' => null];
    }

    public function getLevelAttribute(): int
    {
        return 1 + intdiv($this->xp, config('pet.xp_per_level'));
    }

    /** Humor mostrado na tela, do mais urgente ao menos. */
    public function mood(): string
    {
        $m = config('pet.mood');

        return match (true) {
            $this->tiredness >= $m['sleepy_tiredness'] => 'sleepy',
            $this->bathroom >= $m['bathroom'] => 'wc',
            $this->hunger <= $m['hungry'] => 'hungry',
            $this->happiness <= $m['sad'] => 'sad',
            $this->happiness >= $m['happy'] => 'happy',
            default => 'neutral',
        };
    }

    /** Dados enviados ao front-end. */
    public function toState(?string $message = null, ?string $effect = null, bool $ok = true): array
    {
        $perLevel = config('pet.xp_per_level');

        return [
            'ok' => $ok,
            'name' => $this->name,
            'level' => $this->level,
            'xp' => $this->xp % $perLevel,
            'xp_next' => $perLevel,
            'stats' => collect(self::STATS)
                ->mapWithKeys(fn ($s) => [$s => (int) round($this->{$s})])
                ->all(),
            'mood' => $this->mood(),
            'pending_action' => $this->pending_action,
            'message' => $message,
            'effect' => $effect,
        ];
    }

    private function refusalFor(string $action): ?string
    {
        $rule = config("pet.refusals.$action");

        if (! $rule) {
            return null;
        }

        $value = $this->{$rule['stat']};

        if (isset($rule['at_least']) && $value >= $rule['at_least']) {
            return $rule['message'];
        }

        if (isset($rule['at_most']) && $value <= $rule['at_most']) {
            return $rule['message'];
        }

        return null;
    }

    private function adjust(string $stat, float $delta): void
    {
        $this->{$stat} = max(0, min(100, $this->{$stat} + $delta));
    }
}
