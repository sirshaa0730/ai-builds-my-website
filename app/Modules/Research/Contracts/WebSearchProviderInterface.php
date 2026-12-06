<?php

namespace App\Modules\Research\Contracts;

use App\Modules\Business\Models\Business;
use App\Modules\Research\DTOs\ProviderSearchOutcome;

interface WebSearchProviderInterface
{
    public function key(): string;

    public function label(): string;

    public function isEnabled(): bool;

    /**
     * Execute search queries for the given business and return discovered result items.
     *
     * @param  list<string>  $queries
     */
    public function search(Business $business, array $queries): ProviderSearchOutcome;
}
