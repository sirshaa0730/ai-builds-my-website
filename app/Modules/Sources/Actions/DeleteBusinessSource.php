<?php

namespace App\Modules\Sources\Actions;

use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Sources\Services\FileSourceStorageService;

class DeleteBusinessSource
{
    public function __construct(
        private readonly FileSourceStorageService $storageService,
    ) {}

    public function execute(BusinessSource $source): void
    {
        $this->storageService->delete($source->storage_path);
        $source->delete();
    }
}
