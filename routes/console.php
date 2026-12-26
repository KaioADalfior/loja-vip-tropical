<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tarefas agendadas. O servidor precisa executar a cada minuto:
|   php artisan schedule:run
| (na hospedagem: cron "* * * * * cd /caminho/do/projeto && php artisan schedule:run")
| No computador: php artisan schedule:work
*/

// Recargas: confere avisos pendentes na InfinitePay e cancela recargas com prazo vencido.
Schedule::command('pedidos:conferir-pagamentos')->everyFiveMinutes()->withoutOverlapping();
