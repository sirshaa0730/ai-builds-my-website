<?php

namespace App\Modules\Publishing\Actions;

use App\Modules\Business\Models\Business;
use App\Modules\Publishing\Exceptions\PublishBlockedException;
use App\Modules\Publishing\Services\PublicSlugService;
use App\Modules\Publishing\Services\PublishFactualIntegrityGate;
use App\Modules\Publishing\Services\PublishSnapshotBuilder;
use App\Modules\Website\Models\Website;
use Illuminate\Support\Facades\DB;

class PublishWebsite
{
    public function __construct(
        private readonly PublishFactualIntegrityGate $factualGate,
        private readonly PublishSnapshotBuilder $snapshotBuilder,
        private readonly PublicSlugService $slugService,
    ) {}

    /**
     * Validate factual integrity, snapshot sections, and publish or republish a website transactionally.
     *
     * @throws PublishBlockedException
     */
    public function execute(Business $business, Website $website, ?string $requestedSlug = null): Website
    {
        $targetSlug = filled($requestedSlug)
            ? strtolower(trim((string) $requestedSlug))
            : $website->slug;

        if (! $this->slugService->isValidFormat($targetSlug)) {
            throw new PublishBlockedException(
                'Public slug must use lowercase letters, numbers, and hyphens only (2–100 characters).',
                ['Invalid public slug format.'],
            );
        }

        if ($this->slugService->isReserved($targetSlug)) {
            throw new PublishBlockedException(
                "The slug \"{$targetSlug}\" is reserved and cannot be used for a public website.",
                ["Slug \"{$targetSlug}\" is reserved."],
            );
        }

        if (! $this->slugService->isAvailable($targetSlug, $website->id)) {
            throw new PublishBlockedException(
                "The slug \"{$targetSlug}\" is already in use by another website.",
                ["Slug \"{$targetSlug}\" is already taken."],
            );
        }

        // Factual integrity gate runs BEFORE any state mutation so failed publications leave previous state untouched.
        $this->factualGate->validate($website, $business);

        $snapshot = $this->snapshotBuilder->build($website, $business, $targetSlug);

        return DB::transaction(function () use ($website, $targetSlug, $snapshot): Website {
            $lockedWebsite = Website::query()->lockForUpdate()->findOrFail($website->id);

            $existingHash = is_array($lockedWebsite->published_snapshot)
                ? ($lockedWebsite->published_snapshot['content_hash'] ?? null)
                : null;

            // Idempotent repeat publish when already published with identical slug and content hash
            if (
                $lockedWebsite->isPublished()
                && $lockedWebsite->slug === $targetSlug
                && $existingHash === $snapshot['content_hash']
            ) {
                return $lockedWebsite;
            }

            $nextVersion = $lockedWebsite->published_version + 1;
            $publishedAt = now();

            $snapshot['version'] = $nextVersion;
            $snapshot['published_at'] = $publishedAt->toIso8601String();

            $lockedWebsite->slug = $targetSlug;
            $lockedWebsite->status = Website::STATUS_PUBLISHED;
            $lockedWebsite->published_version = $nextVersion;
            $lockedWebsite->published_snapshot = $snapshot;
            $lockedWebsite->published_at = $publishedAt;
            $lockedWebsite->save();

            return $lockedWebsite->fresh();
        });
    }
}
