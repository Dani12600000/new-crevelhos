<?php

namespace App\Models;

use App\Enums\EstadoSugestao;
use Database\Factories\MarcacaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

/** Um número (①②③) por cima de uma fotografia, numa posição em percentagem. */
#[Fillable(['peca_id', 'numero', 'x', 'y', 'raio', 'pessoa_id', 'oculta'])]
class Marcacao extends Model
{
    /** @use HasFactory<MarcacaoFactory> */
    use HasFactory;

    protected $table = 'marcacoes';

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'x' => 'float',
            'y' => 'float',
            'raio' => 'float',
            'oculta' => 'boolean',
        ];
    }

    public function peca(): BelongsTo
    {
        return $this->belongsTo(Peca::class);
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class);
    }

    public function sugestoes(): HasMany
    {
        return $this->hasMany(Sugestao::class);
    }

    /** Sugestões que o editor decidiu mostrar no site sem as confirmar ("talvez seja…"). */
    public function sugestoesNoSite(): HasMany
    {
        return $this->hasMany(Sugestao::class)->where('estado', EstadoSugestao::NoSite)->orderBy('created_at');
    }

    /** "José (Zé) ou Manuel", sem repetir nomes iguais; null se não houver nenhuma no site. */
    public function nomesSugeridos(): ?string
    {
        $nomes = $this->sugestoesNoSite
            ->map(fn (Sugestao $s) => $s->nomeCompleto())
            ->unique(fn (string $n) => mb_strtolower($n))
            ->values()
            ->all();

        return $nomes ? Arr::join($nomes, ', ', ' ou ') : null;
    }

    /**
     * O que o site público pode mostrar: a marcação não está oculta e,
     * se tiver pessoa, a pessoa também não está oculta (RGPD).
     */
    #[Scope]
    protected function publicas(Builder $query): void
    {
        $query->where('oculta', false)
            ->where(fn ($q) => $q->whereNull('pessoa_id')->orWhereHas('pessoa', fn ($p) => $p->where('oculta', false)));
    }

    public static function proximoNumero(Peca $peca): int
    {
        return (int) $peca->marcacoes()->max('numero') + 1;
    }

    /** Há sugestões em aberto (pendentes ou no site) com nomes diferentes para este número? */
    public function temSugestoesEmConflito(): bool
    {
        return $this->sugestoes()
            ->whereIn('estado', EstadoSugestao::abertos())
            ->pluck('nome_sugerido')
            ->map(fn ($n) => mb_strtolower(trim($n)))
            ->unique()
            ->count() > 1;
    }

    /**
     * Estilo CSS de um recorte quadrado à volta da cara.
     * O contentor é quadrado; a imagem é ampliada e deslocada para centrar (x, y).
     */
    public function estiloRecorte(): string
    {
        $lado = max(1.0, $this->raio * 2) / 100; // fração da largura
        $proporcao = $this->peca->proporcao();
        $escala = 1 / $lado;
        $esquerda = -(($this->x / 100) / $lado - 0.5) * 100;
        $topo = -(($this->y / 100) * $proporcao / $lado - 0.5) * 100;

        return sprintf('width:%.3f%%;left:%.3f%%;top:%.3f%%', $escala * 100, $esquerda, $topo);
    }
}
