<?php

namespace Modules\Catalog\App\Console;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Modules\Catalog\App\Http\Controllers\Api\ScraperProductController;

/**
 * Test komanda za Scraper API – kreira test proizvod sa uslovnim varijacijama.
 */
class ScraperApiTestCommand extends Command
{
    protected $signature = 'catalog:scraper-api-test';

    protected $description = 'Kreira test proizvod sa Pakovanje (Tuba, Kapsula) i Boje (A1,A2,A3 za Tuba, B1 za Kapsula)';

    public function handle(ScraperProductController $controller): int
    {
        $request = Request::create('/api/scraper/products', 'POST', [], [], [], [
            'HTTP_X_API_KEY' => config('catalog.scraper_api_key', ''),
        ], json_encode([
            'name' => 'Test Scraper – Pakovanje i Boje',
            'sku' => 'SCRAPER-TEST-' . time(),
            'price' => 99.99,
            'variations' => [
                ['Pakovanje' => 'Tuba', 'Boje' => 'A1'],
                ['Pakovanje' => 'Tuba', 'Boje' => 'A2'],
                ['Pakovanje' => 'Tuba', 'Boje' => 'A3'],
                ['Pakovanje' => 'Kapsula', 'Boje' => 'B1'],
            ],
        ]));

        $request->headers->set('Content-Type', 'application/json');
        $request->headers->set('X-API-Key', config('catalog.scraper_api_key', ''));

        $response = $controller->store($request);
        $data = json_decode($response->getContent(), true);

        if ($data['success'] ?? false) {
            $this->info('OK – Proizvod ID: ' . ($data['product_id'] ?? '?') . ', varijanti: ' . ($data['variants_count'] ?? '?'));
            $this->line('Proveri u adminu: Proizvodi → izaberi proizvod → Variations. Trebalo bi da vidiš Tuba→A1,A2,A3 i Kapsula→B1.');
            return 0;
        }

        $this->error('Greška: ' . ($data['message'] ?? 'Nepoznato'));
        return 1;
    }
}
