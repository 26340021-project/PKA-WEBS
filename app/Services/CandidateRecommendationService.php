<?php

namespace App\Services;

use App\Models\CareerListing;
use App\Models\User;

class CandidateRecommendationService
{
    public function sync(User $user, array $candidateSkills): int
    {
        $candidateSkillsByKey = collect($candidateSkills)
            ->filter(fn ($skill) => is_string($skill) && trim($skill) !== '')
            ->mapWithKeys(fn (string $skill) => [$this->normalize($skill) => trim($skill)]);

        $recommendedListingIds = [];

        if ($candidateSkillsByKey->isNotEmpty()) {
            $appliedListingIds = $user->applications()->select('career_listing_id');

            CareerListing::query()
                ->published()
                ->whereNotIn('id', $appliedListingIds)
                ->get(['id', 'matching_skills'])
                ->each(function (CareerListing $listing) use ($candidateSkillsByKey, $user, &$recommendedListingIds): void {
                    $requiredSkills = collect($listing->matching_skills ?? [])
                        ->filter(fn ($skill) => is_string($skill) && trim($skill) !== '')
                        ->mapWithKeys(fn (string $skill) => [$this->normalize($skill) => trim($skill)]);
                    $matchedSkills = $requiredSkills->intersectByKeys($candidateSkillsByKey);

                    if ($requiredSkills->isEmpty() || $matchedSkills->isEmpty()) {
                        return;
                    }

                    $missingSkills = $requiredSkills->diffKeys($matchedSkills);
                    $recommendation = $user->jobRecommendations()->firstOrNew([
                        'career_listing_id' => $listing->id,
                    ]);
                    $recommendation->fill([
                        'match_score' => (int) round($matchedSkills->count() / $requiredSkills->count() * 100),
                        'matched_skills' => $matchedSkills->values()->all(),
                        'missing_skills' => $missingSkills->values()->all(),
                        'required_count' => $requiredSkills->count(),
                        'method' => 'normalized_skill_overlap',
                    ]);
                    if ($recommendation->isDirty()) {
                        $recommendation->save();
                    }
                    $recommendedListingIds[] = $listing->id;
                });
        }

        $staleRecommendations = $user->jobRecommendations();
        if ($recommendedListingIds === []) {
            $staleRecommendations->delete();
        } else {
            $staleRecommendations->whereNotIn('career_listing_id', $recommendedListingIds)->delete();
        }

        return count($recommendedListingIds);
    }

    private function normalize(string $skill): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($skill)) ?? '');
    }
}
