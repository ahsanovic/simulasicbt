<?php

namespace App\Console\Commands;

use App\Models\Edition;
use App\Services\EditionService;
use Illuminate\Console\Command;

class EditionArchiveCommand extends Command
{
    protected $signature = 'edition:archive {edition : mis. 2026-1} {--restore : Batalkan arsip}';

    protected $description = 'Arsipkan edisi soal (soal tidak dihapus; edisi hilang dari pilihan event baru)';

    public function handle(): int
    {
        $edition = Edition::resolve((string) $this->argument('edition'));

        if ($edition === null) {
            $this->error("Edisi '{$this->argument('edition')}' tidak ditemukan.");

            return self::FAILURE;
        }

        $service = app(EditionService::class);
        $this->option('restore') ? $service->restore($edition) : $service->archive($edition);

        $this->info("Edisi {$edition->name} ".($this->option('restore') ? 'dipulihkan.' : 'diarsipkan.'));

        return self::SUCCESS;
    }
}
