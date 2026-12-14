<?php

namespace App\Models;

use App\Support\Limpeza;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Um sítio da aldeia visto ao longo do tempo: o Palácio da Anadia, a Escola Velha, a Igreja...
 * Junta as peças que o mostram, pela ordem escolhida no backoffice (muitas fotos não têm data).
 */
#[Fillable(['nome', 'slug', 'descricao'])]
class Lugar extends Model
{
    protected $table = 'lugares';

    protected static function booted(): void
    {
        static::saving(function (Lugar $lugar) {
            if (blank($lugar->slug) || $lugar->isDirty('nome')) {
                $lugar->slug = self::slugLivre($lugar->nome, $lugar->id);
            }
            if ($lugar->isDirty('descricao')) {
                $lugar->descricao = Limpeza::html($lugar->descricao);
            }
        });
    }

    /** /lugar/palacio-da-anadia, /lugar/palacio-da-anadia-2... */
    public static function slugLivre(string $nome, ?int $ignorarId = null): string
    {
        $base = Str::slug($nome) ?: 'lugar';
        $slug = $base;
        $n = 2;
        while (self::where('slug', $slug)->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function pecas(): BelongsToMany
    {
        return $this->belongsToMany(Peca::class, 'lugar_peca')->withPivot('legenda', 'ordem');
    }

    /**
     * As peças pela ordem do lugar: primeiro a ordem dada no backoffice; as que ainda
     * não têm ordem vão para o fim, pela década (as sem data no fim de tudo).
     */
    public static function ordenarPecas(Builder|BelongsToMany $query): Builder|BelongsToMany
    {
        return $query
            ->orderByRaw('lugar_peca.ordem is null')
            ->orderBy('lugar_peca.ordem')
            ->orderByRaw('pecas.decada is null')
            ->orderBy('pecas.decada')
            ->orderBy('pecas.ref');
    }

    /** @return Collection<int, Peca> */
    public function pecasPublicadas(): Collection
    {
        return self::ordenarPecas($this->pecas()->publicadas())->get();
    }

    /** Só aparecem no site os lugares com alguma peça publicada. */
    #[Scope]
    protected function visiveis(Builder $query): void
    {
        $query->whereHas('pecas', fn ($pecas) => $pecas->publicadas());
    }

    /** "1950", "Anos 60", "Outubro de 1967"... ou null. Para o percurso e a comparação. */
    public static function quando(Peca $peca): ?string
    {
        return $peca->data_texto ?? ($peca->decada ? 'Anos '.$peca->decada : null);
    }
}
