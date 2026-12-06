<?php

namespace App\Modules\Sources\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Business\Models\Business;
use App\Modules\Sources\Actions\DeleteBusinessSource;
use App\Modules\Sources\Actions\IngestFileSource;
use App\Modules\Sources\Actions\IngestUrlSource;
use App\Modules\Sources\Http\Requests\StoreFileSourceRequest;
use App\Modules\Sources\Http\Requests\StoreUrlSourceRequest;
use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessSourceController extends Controller
{
    public function index(Request $request, Business $business): View
    {
        $this->authorizeBusinessAccess($request, $business);

        $sources = $business->sources()->get();
        $latestResearchRun = $business->researchRuns()->first();

        $summary = [
            'total' => $sources->count(),
            'processed' => $sources->where('extraction_status', BusinessSource::STATUS_PROCESSED)->count(),
            'stored' => $sources->where('extraction_status', BusinessSource::STATUS_STORED)->count(),
            'attention' => $sources->whereIn('extraction_status', [
                BusinessSource::STATUS_BLOCKED,
                BusinessSource::STATUS_OCR_REQUIRED,
                BusinessSource::STATUS_FAILED,
            ])->count(),
            'discovered' => $sources->filter->isDiscoveredFromResearch()->count(),
            'ambiguous' => $sources->where('identity_status', BusinessSource::IDENTITY_AMBIGUOUS)->count(),
        ];

        return view('sources.index', [
            'business' => $business,
            'sources' => $sources,
            'latestResearchRun' => $latestResearchRun,
            'summary' => $summary,
        ]);
    }

    public function storeFile(
        StoreFileSourceRequest $request,
        Business $business,
        IngestFileSource $ingestFileSource,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $validated = $request->validated();
        $source = $ingestFileSource->execute(
            $business,
            $validated['source_type'],
            $request->file('file'),
        );

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('status', "Source \"{$source->original_name}\" saved ({$source->statusLabel()}).");
    }

    public function storeUrl(
        StoreUrlSourceRequest $request,
        Business $business,
        IngestUrlSource $ingestUrlSource,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        $validated = $request->validated();
        $source = $ingestUrlSource->execute(
            $business,
            $validated['source_type'],
            $validated['source_url'],
        );

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('status', "{$source->typeLabel()} recorded ({$source->statusLabel()}).");
    }

    public function destroy(
        Request $request,
        Business $business,
        BusinessSource $source,
        DeleteBusinessSource $deleteBusinessSource,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $source->business_id !== (int) $business->id, 404);

        $label = $source->original_name ?? $source->source_url ?? $source->typeLabel();
        $deleteBusinessSource->execute($source);

        return redirect()
            ->route('businesses.sources.index', $business)
            ->with('status', "Source \"{$label}\" was removed.");
    }

    private function authorizeBusinessAccess(Request $request, Business $business): void
    {
        if ($business->user_id !== null && (int) $request->user()?->id !== (int) $business->user_id) {
            abort(403, 'You do not have permission to access sources for this business.');
        }
    }
}
