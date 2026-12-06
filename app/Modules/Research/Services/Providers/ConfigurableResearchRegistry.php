<?php

namespace App\Modules\Research\Services\Providers;

use App\Modules\Research\Contracts\WebSearchProviderInterface;

class ConfigurableResearchRegistry
{
    public function __construct(
        private readonly GeminiSearchGroundingProvider $geminiSearchProvider,
        private readonly OpenStreetMapNominatimProvider $nominatimProvider,
        private readonly WikidataSearchProvider $wikidataProvider,
        private readonly WikipediaSearchProvider $wikipediaProvider,
    ) {}

    /**
     * @return list<WebSearchProviderInterface>
     */
    public function enabledProviders(): array
    {
        return array_values(array_filter(
            $this->allProviders(),
            fn (WebSearchProviderInterface $provider): bool => $provider->isEnabled(),
        ));
    }

    /**
     * @return list<WebSearchProviderInterface>
     */
    public function allProviders(): array
    {
        return [
            $this->geminiSearchProvider,
            $this->nominatimProvider,
            $this->wikidataProvider,
            $this->wikipediaProvider,
        ];
    }
}
