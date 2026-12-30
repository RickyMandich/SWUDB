<?php

namespace App\Console\Commands;

use App\Services\Cardmarket\CardmarketPriceUpdater;
use Illuminate\Console\Command;

class UpdateCardPrices extends Command
{
    protected $signature = 'cards:prices {--rematch : rifà tutti gli abbinamenti non manuali}';

    protected $description = 'Aggiorna i prezzi Cardmarket delle carte';

    public function handle(CardmarketPriceUpdater $updater): int
    {
        try {
            $status = $updater->update((bool) $this->option('rematch'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Prezzi aggiornati: {$status['priced']} stampe (listino del {$status['price_date']}).");
        foreach ($status['matches'] as $state => $total) {
            $this->line("  {$state}: {$total}");
        }
        if ($status['error']) {
            $this->warn($status['error']);
        }

        return self::SUCCESS;
    }
}
