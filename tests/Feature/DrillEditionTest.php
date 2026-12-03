<?php

namespace Tests\Feature;

use App\DTOs\DrillConfig;
use App\Enums\DrillFocusMode;
use App\Enums\ExamStatus;
use App\Enums\SubjectCode;
use App\Models\Edition;
use App\Models\Exam;
use App\Models\Material;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\DrillQuestionGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DrillEditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_drill_only_draws_from_editions_ticked_on_the_drill_package(): void
    {
        $subject = Subject::query()->create(['code' => SubjectCode::Tiu, 'name' => 'TIU', 'slug' => 'tiu', 'sort_order' => 2]);
        $material = Material::query()->create(['subject_id' => $subject->id, 'slug' => 'tiu-materi', 'name' => 'Materi TIU', 'sort_order' => 1]);
        $one = Edition::query()->create(['year' => 2099, 'sequence' => 1]);
        $two = Edition::query()->create(['year' => 2099, 'sequence' => 2]);

        $make = fn (Edition $edition, int $n) => collect(range(1, $n))->map(function ($i) use ($subject, $material, $edition) {
            $question = Question::query()->create([
                'subject_id' => $subject->id,
                'material_id' => $material->id,
                'content' => "Soal {$edition->sequence} #{$i}",
                'difficulty' => 'easy',
                'is_active' => true,
            ]);
            $question->editions()->sync([$edition->id]);

            return $question->id;
        });

        $make($one, 6);
        $new = $make($two, 6);

        Exam::query()->create([
            'slug' => 'drill-soal',
            'title' => 'Drill Soal',
            'duration_minutes' => 120,
            'status' => ExamStatus::Published,
            'settings' => ['difficulty' => 'all', 'is_drill' => true, 'edition_ids' => [$two->id]],
        ]);

        $ids = (new DrillQuestionGeneratorService)->generate(
            new DrillConfig(SubjectCode::Tiu, [$material->id], DrillFocusMode::Random, 50, 30),
            User::factory()->create(),
        );

        $this->assertEqualsCanonicalizing($new->all(), $ids);
    }
}
