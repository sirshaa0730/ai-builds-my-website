<?php

namespace App\Modules\Verification\Services;

use App\Modules\Business\Models\Business;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Models\ClarificationQuestion;
use Illuminate\Support\Facades\DB;

class ClarificationEngine
{
    /**
     * Essential fields evaluated for missing-information clarification questions.
     *
     * @var array<string, array{business_column: ?string, prompt: string}>
     */
    private const array ESSENTIAL_FIELDS = [
        'phone' => [
            'business_column' => 'phone',
            'prompt' => 'The business phone number could not be established from your profile or sources. What is the correct phone number?',
        ],
        'email' => [
            'business_column' => 'email',
            'prompt' => 'The business email address could not be established from your profile or sources. What is the correct email address?',
        ],
        'address' => [
            'business_column' => 'address',
            'prompt' => 'The business street address could not be established from your profile or sources. What is the correct address?',
        ],
        'business_hours' => [
            'business_column' => null,
            'prompt' => 'Business opening hours were not found in your sources. What are your regular operating hours?',
        ],
        'description' => [
            'business_column' => 'description',
            'prompt' => 'A business description could not be established. How would you like your business described on the website?',
        ],
    ];

    public function __construct(
        private readonly DuplicateBusinessDetector $duplicateDetector,
        private readonly ConflictDetectionService $conflictDetectionService,
    ) {}

    /**
     * Synchronize conflict, missing-information, and duplicate-business clarification questions.
     */
    public function syncForBusiness(Business $business): void
    {
        DB::transaction(function () use ($business): void {
            $this->syncConflictQuestions($business);
            $this->syncMissingInfoQuestions($business);
            $this->syncDuplicateBusinessQuestions($business);
        });
    }

    /**
     * Record the owner's answer to a clarification question without altering original evidence.
     */
    public function answer(
        ClarificationQuestion $question,
        string $ownerAnswer,
        ?int $selectedFactId = null,
        ?int $userId = null,
    ): ClarificationQuestion {
        return DB::transaction(function () use ($question, $ownerAnswer, $selectedFactId, $userId): ClarificationQuestion {
            $trimmedAnswer = trim($ownerAnswer);

            if ($question->question_type === ClarificationQuestion::TYPE_CONFLICT && $selectedFactId !== null) {
                $linkedFacts = $question->facts()->get();
                $selectedFact = $linkedFacts->firstWhere('id', $selectedFactId);

                if ($selectedFact !== null) {
                    $selectedFact->verification_status = BusinessFact::STATUS_OWNER_CONFIRMED;
                    $selectedFact->owner_resolution_note = $trimmedAnswer;
                    $selectedFact->resolved_by = $userId;
                    $selectedFact->resolved_at = now();
                    $selectedFact->save();

                    foreach ($linkedFacts as $otherFact) {
                        if ($otherFact->id !== $selectedFact->id && $otherFact->verification_status !== BusinessFact::STATUS_REJECTED) {
                            $otherFact->verification_status = BusinessFact::STATUS_REJECTED;
                            $otherFact->owner_resolution_note = 'Superseded by owner selection during conflict resolution.';
                            $otherFact->resolved_by = $userId;
                            $otherFact->resolved_at = now();
                            $otherFact->save();
                        }
                    }

                    $this->conflictDetectionService->evaluate(
                        $question->business,
                        (string) $selectedFact->field_name,
                        $selectedFact->item_key,
                    );
                }
            }

            $question->owner_answer = $trimmedAnswer;
            $question->selected_fact_id = $selectedFactId;
            $question->answered_by = $userId;
            $question->answered_at = now();
            $question->status = ClarificationQuestion::STATUS_ANSWERED;
            $question->save();

            return $question->fresh(['facts', 'selectedFact', 'relatedBusiness']);
        });
    }

    /**
     * Identify which essential fields are still missing for the dashboard summary.
     *
     * @return list<string>
     */
    public function missingFieldsFor(Business $business): array
    {
        $activeFactFields = BusinessFact::query()
            ->where('business_id', $business->id)
            ->where('verification_status', '!=', BusinessFact::STATUS_REJECTED)
            ->pluck('field_name')
            ->unique()
            ->all();

        $missing = [];

        foreach (self::ESSENTIAL_FIELDS as $fieldName => $config) {
            $column = $config['business_column'];
            $presentOnProfile = $column !== null && filled($business->{$column});
            $presentInFacts = in_array($fieldName, $activeFactFields, true);

            if (! $presentOnProfile && ! $presentInFacts) {
                $missing[] = $fieldName;
            }
        }

        return $missing;
    }

    private function syncConflictQuestions(Business $business): void
    {
        $conflictingFacts = BusinessFact::query()
            ->where('business_id', $business->id)
            ->where('verification_status', BusinessFact::STATUS_CONFLICTING)
            ->with('evidences.source')
            ->get();

        $grouped = $conflictingFacts->groupBy(
            fn (BusinessFact $fact): string => $fact->field_name.'::'.($fact->item_key ?? ''),
        );

        foreach ($grouped as $facts) {
            /** @var BusinessFact $first */
            $first = $facts->first();

            $existing = ClarificationQuestion::query()
                ->where('business_id', $business->id)
                ->where('question_type', ClarificationQuestion::TYPE_CONFLICT)
                ->where('field_name', $first->field_name)
                ->when(
                    $first->item_key !== null,
                    fn ($q) => $q->where('item_key', $first->item_key),
                    fn ($q) => $q->whereNull('item_key'),
                )
                ->where('status', ClarificationQuestion::STATUS_PENDING)
                ->first();

            $options = $facts->map(function (BusinessFact $fact): array {
                $sources = $fact->evidences->map(fn ($e): string => $e->source?->original_name ?? $e->source?->source_url ?? "Source #{$e->business_source_id}")->values()->all();

                return [
                    'fact_id' => $fact->id,
                    'value' => $fact->extracted_value,
                    'sources' => $sources,
                ];
            })->values()->all();

            $question = $existing ?? new ClarificationQuestion;
            $question->business_id = $business->id;
            $question->question_type = ClarificationQuestion::TYPE_CONFLICT;
            $question->field_name = $first->field_name;
            $question->item_key = $first->item_key;
            $question->question_text = $this->conflictQuestionText($first->field_name, $first->item_key);
            $question->options_json = $options;
            $question->status = ClarificationQuestion::STATUS_PENDING;
            $question->save();

            $question->facts()->sync($facts->pluck('id')->all());
        }
    }

    private function syncMissingInfoQuestions(Business $business): void
    {
        $missingFields = $this->missingFieldsFor($business);

        foreach ($missingFields as $fieldName) {
            $exists = ClarificationQuestion::query()
                ->where('business_id', $business->id)
                ->where('question_type', ClarificationQuestion::TYPE_MISSING_INFO)
                ->where('field_name', $fieldName)
                ->exists();

            if ($exists) {
                continue;
            }

            $question = new ClarificationQuestion;
            $question->business_id = $business->id;
            $question->question_type = ClarificationQuestion::TYPE_MISSING_INFO;
            $question->field_name = $fieldName;
            $question->question_text = self::ESSENTIAL_FIELDS[$fieldName]['prompt'];
            $question->status = ClarificationQuestion::STATUS_PENDING;
            $question->save();
        }
    }

    private function syncDuplicateBusinessQuestions(Business $business): void
    {
        $duplicates = $this->duplicateDetector->detectFor($business);

        foreach ($duplicates as $match) {
            /** @var Business $other */
            $other = $match['business'];

            $exists = ClarificationQuestion::query()
                ->where('business_id', $business->id)
                ->where('question_type', ClarificationQuestion::TYPE_DUPLICATE_BUSINESS)
                ->where('related_business_id', $other->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $question = new ClarificationQuestion;
            $question->business_id = $business->id;
            $question->question_type = ClarificationQuestion::TYPE_DUPLICATE_BUSINESS;
            $question->related_business_id = $other->id;
            $question->question_text = "Another business named \"{$other->name}\" in {$other->city}, {$other->country} was detected. Does this belong to your business or is it a separate business?";
            $question->options_json = [
                'candidate_business_id' => $other->id,
                'candidate_name' => $other->name,
                'candidate_city' => $other->city,
                'candidate_country' => $other->country,
                'matching_attributes' => $match['matching_attributes'],
            ];
            $question->status = ClarificationQuestion::STATUS_PENDING;
            $question->save();
        }
    }

    private function conflictQuestionText(string $fieldName, ?string $itemKey): string
    {
        if ($fieldName === 'price' && $itemKey !== null) {
            return "Conflicting prices were found for \"{$itemKey}\". Which price is current?";
        }

        return match ($fieldName) {
            'phone' => 'Two or more different phone numbers were found across your sources. Which one should appear on the website?',
            'address' => 'Conflicting business addresses were found across your sources. Which address is accurate?',
            'email' => 'Conflicting email addresses were found across your sources. Which email should be used?',
            'business_hours' => 'Conflicting business hours were found across your sources. Which schedule is current?',
            'name' => 'Conflicting business names were found across your sources. Which name should appear on your website?',
            default => "Conflicting values were found for \"{$fieldName}\". Which value is accurate?",
        };
    }
}
