<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;

/**
 * Proteção dos formulários do site sem captcha (difícil para quem vê mal e,
 * no caso do Google, mau para o RGPD). Duas armadilhas simples:
 *
 *  - um campo escondido que as pessoas não veem e os robôs preenchem;
 *  - a hora a que o formulário foi aberto, cifrada: quem envia em menos de
 *    3 segundos não é uma pessoa a escrever.
 *
 * O limite de envios por IP fica no RateLimiter "contributos" (AppServiceProvider).
 */
class AntiSpam
{
    public const CAMPO_ARMADILHA = 'website';

    public const CAMPO_INICIO = 'inicio';

    public const SEGUNDOS_MINIMOS = 3;

    /** Um formulário aberto há mais de 2 dias pode ter sido copiado por um robô. */
    public const SEGUNDOS_MAXIMOS = 2 * 24 * 60 * 60;

    /** Valor do campo escondido com a hora de abertura do formulário. */
    public static function marca(?Carbon $quando = null): string
    {
        return Crypt::encryptString((string) ($quando ?? now())->getTimestamp());
    }

    public static function eRobo(Request $request): bool
    {
        if (filled($request->input(self::CAMPO_ARMADILHA))) {
            return true;
        }

        try {
            $aberto = (int) Crypt::decryptString((string) $request->input(self::CAMPO_INICIO));
        } catch (DecryptException) {
            return true;
        }

        $segundos = now()->getTimestamp() - $aberto;

        return $segundos < self::SEGUNDOS_MINIMOS || $segundos > self::SEGUNDOS_MAXIMOS;
    }
}
