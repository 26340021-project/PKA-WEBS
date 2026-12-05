<?php

namespace App\Http\Controllers;

use App\Models\CareerListing;
use App\Models\JobRecommendation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class JobMatchController extends Controller
{
    public function __invoke(Request $request, CareerListing $careerListing): JsonResponse
    {
        abort_unless($request->user()->role === 'candidate', 403);
        abort_unless($careerListing->status === 'published', 404);
        abort_if($careerListing->deadline && $careerListing->deadline->lt(today()), 404);

        $profile = $request->user()->candidateProfile;
        if (! $profile?->privacy_consent_at) {
            return response()->json([
                'message' => 'Baca pemberitahuan privasi dan setujui pemrosesan profil sebelum menghitung kecocokan.',
            ], 422);
        }

        if (empty($profile->skills)) {
            return response()->json([
                'message' => 'Tambahkan keahlian pada profil terlebih dahulu agar kecocokan dapat dihitung.',
            ], 422);
        }

        $result = $this->matchSkills($profile->skills, $careerListing->matching_skills ?? []);
        if ($result['required_count'] === 0) {
            return response()->json([
                'message' => 'Persyaratan keahlian untuk posisi ini belum tersedia.',
            ], 422);
        }

        JobRecommendation::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'career_listing_id' => $careerListing->id,
            ],
            [
                'match_score' => $result['match_percent'],
                'matched_skills' => $result['matched_skills'],
                'missing_skills' => $result['missing_skills'],
                'required_count' => $result['required_count'],
                'method' => $result['method'],
            ],
        );

        return response()->json([...$result, 'saved' => true]);
    }

    private function matchSkills(array $candidateSkills, array $requiredSkills): array
    {
        $matcherUrl = config('services.matcher.url');
        if (is_string($matcherUrl) && trim($matcherUrl) !== '') {
            try {
                $response = Http::acceptJson()
                    ->timeout(3)
                    ->post(rtrim($matcherUrl, '/').'/match', [
                        'candidate_skills' => array_values($candidateSkills),
                        'required_skills' => array_values($requiredSkills),
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (is_array($data) && isset($data['match_percent'], $data['matched_skills'], $data['missing_skills'], $data['required_count'])) {
                        return [
                            'match_percent' => (int) $data['match_percent'],
                            'matched_skills' => array_values($data['matched_skills']),
                            'missing_skills' => array_values($data['missing_skills']),
                            'required_count' => (int) $data['required_count'],
                            'method' => is_string($data['method'] ?? null) ? $data['method'] : 'python_matcher',
                        ];
                    }
                }
            } catch (ConnectionException $exception) {
                report($exception);
            }
        }

        $candidateByKey = [];
        foreach ($candidateSkills as $skill) {
            $key = $this->normalizeSkill($skill);
            if ($key !== '') {
                $candidateByKey[$key] = trim($skill);
            }
        }

        $requiredByKey = [];
        foreach ($requiredSkills as $skill) {
            $key = $this->normalizeSkill($skill);
            if ($key !== '') {
                $requiredByKey[$key] = trim($skill);
            }
        }

        $matched = array_intersect_key($requiredByKey, $candidateByKey);
        $missing = array_diff_key($requiredByKey, $candidateByKey);
        $requiredCount = count($requiredByKey);

        return [
            'match_percent' => $requiredCount > 0
                ? (int) round(count($matched) / $requiredCount * 100, 0, PHP_ROUND_HALF_UP)
                : 0,
            'matched_skills' => array_values($matched),
            'missing_skills' => array_values($missing),
            'required_count' => $requiredCount,
            'method' => 'normalized_skill_overlap',
        ];
    }

    private function normalizeSkill(string $skill): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($skill)) ?? '');
    }
}
