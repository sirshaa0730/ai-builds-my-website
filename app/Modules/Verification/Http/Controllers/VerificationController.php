<?php

namespace App\Modules\Verification\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AI\Exceptions\MalformedAiResponseException;
use App\Modules\AI\Exceptions\MissingGeminiConfigurationException;
use App\Modules\Business\Models\Business;
use App\Modules\Verification\Actions\ResolveBusinessFact;
use App\Modules\Verification\Actions\RunBusinessVerification;
use App\Modules\Verification\Http\Requests\AnswerClarificationRequest;
use App\Modules\Verification\Http\Requests\ResolveFactRequest;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Models\ClarificationQuestion;
use App\Modules\Verification\Services\ClarificationEngine;
use App\Modules\Verification\Services\DuplicateBusinessDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(
        Request $request,
        Business $business,
        ClarificationEngine $clarificationEngine,
        DuplicateBusinessDetector $duplicateDetector,
    ): View {
        $this->authorizeBusinessAccess($request, $business);

        $facts = $business->facts()
            ->with(['evidences.source'])
            ->get();

        $clarifications = $business->clarificationQuestions()
            ->with(['facts', 'selectedFact', 'relatedBusiness', 'source'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')
            ->get();

        $missingFields = $clarificationEngine->missingFieldsFor($business);
        $duplicates = $duplicateDetector->detectFor($business);

        $summary = [
            'total_facts' => $facts->count(),
            'supported_facts' => $facts->where('verification_status', BusinessFact::STATUS_SOURCE_SUPPORTED)->count(),
            'conflicting_facts' => $facts->where('verification_status', BusinessFact::STATUS_CONFLICTING)->count(),
            'unverified_facts' => $facts->whereIn('verification_status', [
                BusinessFact::STATUS_AI_EXTRACTED,
                BusinessFact::STATUS_SOURCE_SUPPORTED,
                BusinessFact::STATUS_CONFLICTING,
            ])->count(),
            'owner_confirmed_facts' => $facts->where('verification_status', BusinessFact::STATUS_OWNER_CONFIRMED)->count(),
            'rejected_facts' => $facts->where('verification_status', BusinessFact::STATUS_REJECTED)->count(),
            'missing_count' => count($missingFields),
            'pending_clarifications' => $clarifications->where('status', ClarificationQuestion::STATUS_PENDING)->count(),
        ];

        return view('verification.index', [
            'business' => $business,
            'facts' => $facts,
            'clarifications' => $clarifications,
            'missingFields' => $missingFields,
            'duplicates' => $duplicates,
            'summary' => $summary,
        ]);
    }

    public function extract(
        Request $request,
        Business $business,
        RunBusinessVerification $runVerification,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);

        try {
            $result = $runVerification->execute($business);
        } catch (MissingGeminiConfigurationException|MalformedAiResponseException $exception) {
            return redirect()
                ->route('businesses.verification.index', $business)
                ->withErrors(['extraction' => $exception->getMessage()]);
        }

        return redirect()
            ->route('businesses.verification.index', $business)
            ->with('status', "Analyzed {$result['sources_analyzed']} processed source(s) and ingested {$result['facts_ingested']} grounded fact evidence item(s).");
    }

    public function confirmFact(
        ResolveFactRequest $request,
        Business $business,
        BusinessFact $fact,
        ResolveBusinessFact $resolveFact,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $fact->business_id !== (int) $business->id, 404);

        $resolveFact->confirm($fact, $request->user()?->id, $request->validated('note'));

        return redirect()
            ->route('businesses.verification.index', $business)
            ->with('status', "Fact \"{$fact->fieldLabel()}\" confirmed by owner.");
    }

    public function rejectFact(
        ResolveFactRequest $request,
        Business $business,
        BusinessFact $fact,
        ResolveBusinessFact $resolveFact,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $fact->business_id !== (int) $business->id, 404);

        $resolveFact->reject($fact, $request->user()?->id, $request->validated('note'));

        return redirect()
            ->route('businesses.verification.index', $business)
            ->with('status', "Fact \"{$fact->fieldLabel()}\" marked as rejected.");
    }

    public function answerClarification(
        AnswerClarificationRequest $request,
        Business $business,
        ClarificationQuestion $clarificationQuestion,
        ClarificationEngine $clarificationEngine,
    ): RedirectResponse {
        $this->authorizeBusinessAccess($request, $business);
        abort_if((int) $clarificationQuestion->business_id !== (int) $business->id, 404);

        $validated = $request->validated();
        $selectedFactId = isset($validated['selected_fact_id']) ? (int) $validated['selected_fact_id'] : null;

        if ($selectedFactId !== null && ! $clarificationQuestion->facts()->where('business_facts.id', $selectedFactId)->exists()) {
            return redirect()
                ->route('businesses.verification.index', $business)
                ->withErrors(['selected_fact_id' => 'Selected fact does not belong to this clarification question.']);
        }

        $clarificationEngine->answer(
            $clarificationQuestion,
            $validated['owner_answer'],
            $selectedFactId,
            $request->user()?->id,
        );

        return redirect()
            ->route('businesses.verification.index', $business)
            ->with('status', 'Clarification answer saved without altering original source evidence.');
    }

    private function authorizeBusinessAccess(Request $request, Business $business): void
    {
        if ($business->user_id !== null && (int) $request->user()?->id !== (int) $business->user_id) {
            abort(403, 'You do not have permission to access verification data for this business.');
        }
    }
}
