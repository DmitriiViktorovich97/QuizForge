<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuizFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_quiz_topics_and_adaptation_level(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Выбери направление')
            ->assertSee('Сложность 2 из 3');
    }

    public function test_user_can_start_a_quiz(): void
    {
        $response = $this->post('/quizzes', [
            'topic' => 'technology',
            'question_count' => 3,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('quiz_attempts', [
            'topic' => 'technology',
            'difficulty' => 2,
            'status' => 'in_progress',
        ]);
    }

    public function test_three_correct_answers_in_a_row_increase_difficulty(): void
    {
        $this->post('/quizzes', [
            'topic' => 'technology',
            'question_count' => 6,
        ]);

        $quiz = DB::table('quiz_attempts')->latest('id')->first();
        $questions = json_decode($quiz->questions, true);

        foreach (array_slice($questions, 0, 3) as $question) {
            $this->post("/quizzes/{$quiz->id}/answer", [
                'option' => $question['correct'],
            ])->assertRedirect();
        }

        $profile = DB::table('adaptation_profiles')->where('id', 1)->first();

        $this->assertSame(3, (int) $profile->difficulty);
        $this->assertSame(0, (int) $profile->correct_streak);
        $log = json_decode($profile->change_log, true);
        $this->assertSame('Три правильных ответа подряд', $log[array_key_last($log)]['reason']);
    }

    public function test_two_wrong_answers_in_a_row_decrease_difficulty(): void
    {
        $this->post('/quizzes', [
            'topic' => 'technology',
            'question_count' => 6,
        ]);

        $quiz = DB::table('quiz_attempts')->latest('id')->first();
        $questions = json_decode($quiz->questions, true);

        foreach (array_slice($questions, 0, 2) as $question) {
            $this->post("/quizzes/{$quiz->id}/answer", [
                'option' => ((int) $question['correct'] + 1) % 4,
            ])->assertRedirect();
        }

        $profile = DB::table('adaptation_profiles')->where('id', 1)->first();

        $this->assertSame(1, (int) $profile->difficulty);
        $this->assertSame(0, (int) $profile->wrong_streak);
        $log = json_decode($profile->change_log, true);
        $this->assertSame('Две ошибки подряд', $log[array_key_last($log)]['reason']);
    }

    public function test_adaptation_profile_can_be_reset(): void
    {
        $this->post('/adaptation/reset')->assertRedirect('/');

        $this->assertDatabaseHas('adaptation_profiles', [
            'id' => 1,
            'difficulty' => 2,
            'correct_streak' => 0,
            'wrong_streak' => 0,
        ]);
    }
}
