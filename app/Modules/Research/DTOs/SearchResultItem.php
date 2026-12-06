<?php

namespace App\Modules\Research\DTOs;

use Carbon\CarbonInterface;

readonly class SearchResultItem
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $url,
        public string $title,
        public string $snippet,
        public string $provider,
        public string $sourceType,
        public string $searchQuery,
        public CarbonInterface $retrievedAt,
        public bool $shouldFetchPage = true,
        public ?string $structuredText = null,
        public array $metadata = [],
    ) {}
}
