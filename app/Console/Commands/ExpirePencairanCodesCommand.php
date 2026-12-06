<?php

namespace App\Console\Commands;

use App\Services\PencairanService;
use Illuminate\Console\Command;

class ExpirePencairanCodesCommand extends Command
{
    protected $signature = 'bss:expire-pencairan';

    protected $description = 'Tandai pengajuan pencairan Disetujui yang melewati masa berlaku 7 hari sebagai Kedaluwarsa dan lepas saldo tertahan.';

    public function handle(PencairanService $pencairanService): int
    {
        $count = $pencairanService->expireOverdue();
        $this->info("Berhasil memproses {$count} pengajuan pencairan kedaluwarsa.");

        return self::SUCCESS;
    }
}
