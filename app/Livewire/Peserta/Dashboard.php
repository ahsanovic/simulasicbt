<?php

namespace App\Livewire\Peserta;

use App\Enums\ExamAttemptStatus;
use App\Livewire\Concerns\InteractsWithFullExamStart;
use App\Models\ExamAttempt;
use App\Services\CoinService;
use App\Services\DeepSeekRecommendationService;
use App\Services\ExamCatalogService;
use App\Services\ExamWeaknessAnalysisService;
use App\Services\FlashcardService;
use App\Services\FormationMatchmakingService;
use App\Services\GamificationService;
use App\Services\LeaderboardSummaryService;
use App\Services\LearningPlanService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.peserta', ['activeNav' => 'dashboard', 'showNav' => true])]
#[Title('Dashboard Peserta')]
class Dashboard extends Component
{
    use InteractsWithFullExamStart;

    public function render(
        CoinService $coinService,
        FlashcardService $flashcardService,
        GamificationService $gamificationService,
        LeaderboardSummaryService $leaderboardSummary,
        FormationMatchmakingService $formationMatchmaking,
        ExamCatalogService $examCatalog,
        LearningPlanService $learningPlanService,
        ExamWeaknessAnalysisService $weaknessAnalysis,
        DeepSeekRecommendationService $recommendations,
    ) {
        $user = auth()->user();
        $userId = (int) $user->id;

        $hasHistory = ExamAttempt::query()
            ->full()
            ->where('user_id', $userId)
            ->where('status', ExamAttemptStatus::Submitted)
            ->exists();

        $totalXp = $gamificationService->totalXp($user);
        $coinBalance = $coinService->balance($user);
        $devotionProgress = $gamificationService->devotionProgress($totalXp);
        $dailyStreakInfo = $gamificationService->dailyStreakInfo($user);
        $flashcardDueCount = $flashcardService->dueCount($user);
        $leaderboardRanks = $leaderboardSummary->getRanks($userId);
        $formationSummary = $hasHistory
            ? $formationMatchmaking->getDashboardSummary($user)
            : null;

        $exams = $examCatalog->availableFullSimulationsFor($userId);
        $featuredExam = $exams->first(fn ($exam) => $exam->in_progress_attempt)
            ?? $exams->first(fn ($exam) => $exam->isAvailable());

        // The service caches these stats for a day, so this stays cheap per visit.
        $pillars = $hasHistory ? ($weaknessAnalysis->getStatsForUser($userId)['pillars'] ?? []) : [];
        $weakestPillar = collect($pillars)->sortBy('percentage')->keys()->first();
        $aiSummary = $hasHistory ? $recommendations->getStoredRecommendation($userId) : null;

        return view('livewire.peserta.dashboard', [
            'exams' => $exams,
            'featuredExam' => $featuredExam,
            'pillars' => $pillars,
            'weakestPillar' => $weakestPillar,
            'aiExcerpt' => $aiSummary
                ? Str::limit(trim(preg_replace('/[#*_`>-]+/', ' ', strip_tags($aiSummary->recommendation_text))), 190)
                : null,
            'aiGeneratedAt' => $aiSummary?->generated_at,
            'hasHistory' => $hasHistory,
            'totalXp' => $totalXp,
            'coinBalance' => $coinBalance,
            'devotionProgress' => $devotionProgress,
            'dailyStreakInfo' => $dailyStreakInfo,
            'flashcardDueCount' => $flashcardDueCount,
            'plannerCompletedToday' => $learningPlanService->completedTasksToday($user),
            'plannerActiveCount' => $learningPlanService->activeCount($user),
            'leaderboardRanks' => $leaderboardRanks,
            'formationSummary' => $formationSummary,
        ]);
    }
}
