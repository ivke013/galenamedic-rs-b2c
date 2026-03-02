<?php

namespace Modules\Inventory\App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Inventory\App\Models\InventoryStock;

class StockDecremented
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public InventoryStock $stock
    ) {}
}
