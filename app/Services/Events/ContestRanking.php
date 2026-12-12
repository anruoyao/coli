<?php

namespace App\Services\Events;

use App\Models\Contest;
use App\Models\ContestEntry;
use Illuminate\Support\Collection;

class ContestRanking
{
    /** @return Collection<int, ContestEntry> */
    public function calculate(Contest $contest): Collection
    {
        $weights = $contest->judges()->active()->pluck('contest_judges.weight', 'users.id');
        $entries = $contest->entries()->eligible()->withCount('votes')->with('scores')->orderBy('id')->get();
        $placements = $contest->judging_mode === 'rank' ? $this->placementScores($entries, $weights) : [];
        $maxVotes = $entries->max('votes_count');
        $judgeShare = $contest->judge_weight / 100;

        foreach ($entries as $entry) {
            $total = $weightTotal = 0;
            foreach ($entry->scores as $score) {
                $weight = $weights[$score->judge_id] ?? 0;
                $points = $placements[$score->judge_id][$entry->id] ?? $score->score;
                $total += $points * $weight;
                $weightTotal += $weight;
            }

            $judgeScore = $weightTotal ? $total / $weightTotal : 0;
            $publicScore = $maxVotes ? 10 * $entry->votes_count / $maxVotes : 0;
            $entry->forceFill([
                'judge_score' => round($judgeScore, 5),
                'public_votes' => $entry->votes_count,
                'combined_score' => round($judgeScore * $judgeShare + $publicScore * (1 - $judgeShare), 5),
            ]);
        }

        $ranked = $entries->sortByDesc('combined_score')->values();
        $previous = null;
        $rank = 0;
        foreach ($ranked as $index => $entry) {
            if ($entry->combined_score !== $previous) {
                $rank = $index + 1;
                $previous = $entry->combined_score;
            }
            $entry->rank = $rank;
        }

        return $ranked;
    }

    private function placementScores(Collection $entries, Collection $weights): array
    {
        // Rank mode converts each judge's ordered scores to a 0–10 placement scale.
        // Tied scores share the same placement. Unscored works take no place on that ballot.
        $ballots = $entries->pluck('scores')->flatten(1)->whereIn('judge_id', $weights->keys())->groupBy('judge_id');
        $placements = [];

        foreach ($ballots as $judgeId => $ballot) {
            $lastScore = null;
            $place = 0;
            foreach ($ballot->sortByDesc('score')->values() as $index => $score) {
                if ($score->score !== $lastScore) {
                    $place = $index;
                    $lastScore = $score->score;
                }
                $placements[$judgeId][$score->entry_id] = 10 * (1 - $place / max(1, $entries->count() - 1));
            }
        }

        return $placements;
    }
}
