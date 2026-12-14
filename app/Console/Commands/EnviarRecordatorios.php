<?php

namespace App\Console\Commands;

use App\Services\Recordatorios;
use Illuminate\Console\Command;

class EnviarRecordatorios extends Command
{
    protected $signature = 'petcare:enviar-recordatorios';

    protected $description = 'Envía por correo los recordatorios de turnos y de vacunas por vencer';

    public function handle(): int
    {
        $r = Recordatorios::enviarPendientes();
        $this->info("Recordatorios de turno: {$r['turnos']} | avisos de vacuna: {$r['vacunas']}");

        return self::SUCCESS;
    }
}
