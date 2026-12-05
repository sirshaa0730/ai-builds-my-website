<?php

namespace App\Modules\Sources\Http\Requests;

use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\SafeWebsiteFetcher;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUrlSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(SafeWebsiteFetcher $websiteFetcher): array
    {
        $sourceType = (string) $this->input('source_type');

        return [
            'source_type' => ['required', 'string', Rule::in(BusinessSource::urlTypes())],
            'source_url' => [
                'required',
                'string',
                'url:http,https',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail) use ($websiteFetcher, $sourceType): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $ssrfError = $websiteFetcher->validatePublicUrl($value);
                    if ($ssrfError !== null) {
                        $fail($ssrfError);

                        return;
                    }

                    $platformError = $this->validatePlatformDomain($sourceType, $value);
                    if ($platformError !== null) {
                        $fail($platformError);
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_type' => 'URL source type',
            'source_url' => 'URL',
        ];
    }

    private function validatePlatformDomain(string $sourceType, string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return match ($sourceType) {
            BusinessSource::TYPE_INSTAGRAM_URL => $this->matchesAnyDomain($host, ['instagram.com', 'instagr.am'])
                ? null
                : 'Please provide a valid Instagram URL (instagram.com).',
            BusinessSource::TYPE_FACEBOOK_URL => $this->matchesAnyDomain($host, ['facebook.com', 'fb.com'])
                ? null
                : 'Please provide a valid Facebook URL (facebook.com).',
            BusinessSource::TYPE_GOOGLE_BUSINESS_URL => $this->isGoogleBusinessHost($host)
                ? null
                : 'Please provide a valid Google Business or Google Maps listing URL.',
            default => null,
        };
    }

    /**
     * @param  list<string>  $allowedDomains
     */
    private function matchesAnyDomain(string $host, array $allowedDomains): bool
    {
        foreach ($allowedDomains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    private function isGoogleBusinessHost(string $host): bool
    {
        if ($this->matchesAnyDomain($host, ['g.page', 'maps.app.goo.gl', 'goo.gl'])) {
            return true;
        }

        return preg_match('/^(?:www\.|maps\.|business\.)?google\.[a-z.]{2,}$/', $host) === 1;
    }
}
