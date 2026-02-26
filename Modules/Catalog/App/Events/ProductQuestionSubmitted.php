<?php

namespace Modules\Catalog\App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Catalog\App\Models\ProductQuestion;

class ProductQuestionSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public ProductQuestion $question
    ) {}
}
