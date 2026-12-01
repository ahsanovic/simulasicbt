<?php

namespace App\Console\Commands;

use App\Models\Edition;
use App\Services\EditionService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class EditionCreateCommand extends Command
{
    protected $signature = 'edition:create {year : Tahun, mis. 2026} {sequence : Urutan dalam tahun, mis. 2} {--copy-from= : Salin isi dari edisi ini, mis. 2026-1}';

    protected $description = 'Buat edisi soal baru, opsional dengan menyalin tautan soal dari edisi lain (soal tidak digandakan)';

    public function handle(): int
    {
        $year = (int) $this->argument('year');
        $sequence = (int) $this->argument('sequence');

        $source = null;

        if ($this->option('copy-from') !== null) {
            $source = Edition::resolve((string) $this->option('copy-from'));

            if ($source === null) {
                $this->error("Edisi sumber '{$this->option('copy-from')}' tidak ditemukan.");

                return self::FAILURE;
            }
        }

        try {
            $edition = app(EditionService::class)->create($year, $sequence, $source);
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->first());

            return self::FAILURE;
        }

        $this->info("Edisi {$edition->name} dibuat".($source ? " (isi disalin dari {$source->name})." : '.'));
        $this->line('Soal baru yang dibuat setelah ini masuk ke edisi terbaru yang belum diarsipkan.');

        return self::SUCCESS;
    }
}
