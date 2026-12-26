<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tarefas agendadas. O servidor precisa executar a cada minuto:
|   php artisan schedule:run
| (na hospedagem: cron "* * * * * cd /caminho/do/projeto && php artisan schedule:run")
| No computador: php artisan schedule:work
*/

// Pix vencidos: confere no Mercado Pago e cancela os pedidos não pagos.
Schedule::command('pedidos:expirar-pix')->everyFiveMinutes()->withoutOverlapping();
