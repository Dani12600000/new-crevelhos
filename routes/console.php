<?php

use Illuminate\Support\Facades\Schedule;

// Tarefas agendadas. No cPanel basta um cron por minuto:
//   * * * * * cd /home/UTILIZADOR/crevelhos && php artisan schedule:run >> /dev/null 2>&1

Schedule::command('crevelhos:copia-seguranca')->dailyAt('03:30');

// RGPD: os contactos deixados nos formulários do site são apagados ao fim de 6 meses.
Schedule::command('crevelhos:apagar-contactos')->dailyAt('04:00');
