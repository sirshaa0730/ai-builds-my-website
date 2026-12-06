<?php

namespace App\Modules\Research\DTOs;

readonly class ProviderSearchOutcome
{
    /**
     * @param  list<SearchResultItem>  $items
     */
    public function __construct(
        public string $providerKey,
        public string $providerLabel,
        public string $status,
        public ?string $message = null,
        public array $items = [],
    ) {}
}
