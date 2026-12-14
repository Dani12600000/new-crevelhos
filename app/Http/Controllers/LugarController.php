<?php

namespace App\Http\Controllers;

use App\Models\Lugar;
use App\Models\Peca;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LugarController extends Controller
{
    public function index(): View
    {
        $lugares = Lugar::visiveis()->orderBy('nome')->get()
            ->map(function (Lugar $lugar) {
                $pecas = $lugar->pecasPublicadas();
                $comImagem = $pecas->filter->temImagem()->values();
                $decadas = $pecas->pluck('decada')->filter();

                return (object) [
                    'lugar' => $lugar,
                    'total' => $pecas->count(),
                    // Um par "então e agora": a primeira e a última fotografia do percurso.
                    'antes' => $comImagem->first(),
                    'depois' => $comImagem->count() > 1 ? $comImagem->last() : null,
                    'de' => $decadas->min(),
                    'ate' => $decadas->max(),
                ];
            });

        return view('lugares.index', compact('lugares'));
    }

    public function show(Request $request, Lugar $lugar): View
    {
        $pecas = $lugar->pecasPublicadas();
        abort_if($pecas->isEmpty(), 404);

        // Comparação "antes e depois": por omissão a primeira e a última fotografia;
        // ?antes=REF&depois=REF escolhe outras (o formulário funciona sem JavaScript).
        $comImagem = $pecas->filter->temImagem()->values();
        $antes = $depois = null;
        if ($comImagem->count() > 1) {
            $escolher = fn (?string $ref, Peca $omissao) => $comImagem->firstWhere('ref', $ref) ?? $omissao;
            $antes = $escolher($request->query('antes'), $comImagem->first());
            $depois = $escolher($request->query('depois'), $comImagem->last());
        }

        return view('lugares.show', compact('lugar', 'pecas', 'comImagem', 'antes', 'depois'));
    }
}
