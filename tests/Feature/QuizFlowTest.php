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

    public function test_completed_quiz_result_shows_selected_and_correct_answers(): void
    {
        $this->post('/quizzes', [
            'topic' => 'technology',
            'question_count' => 3,
        ]);

        $quiz = DB::table('quiz_attempts')->latest('id')->first();
        $questions = json_decode($quiz->questions, true);

        foreach ($questions as $index => $question) {
            $this->post("/quizzes/{$quiz->id}/answer", [
                'option' => $question['correct'],
            ])->assertRedirect();
        }

        $lastQuestion = $questions[2];

        $this->get("/quizzes/{$quiz->id}")
            ->assertOk()
            ->assertSee('Разбор ответов')
            ->assertSee('Твой ответ:')
            ->assertSee('Правильный ответ:')
            ->assertSee($lastQuestion['options'][$lastQuestion['correct']]);
    }

    public function test_streak_counters_reset_when_difficulty_is_already_at_its_limit(): void
    {
        DB::table('adaptation_profiles')->insert([
            'id' => 1,
            'difficulty' => 3,
            'correct_streak' => 2,
            'wrong_streak' => 0,
            'topic_weights' => json_encode(new \stdClass()),
            'change_log' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/quizzes', [
            'topic' => 'technology',
            'question_count' => 3,
        ]);

        $quiz = DB::table('quiz_attempts')->latest('id')->first();
        $question = json_decode($quiz->questions, true)[0];

        $this->post("/quizzes/{$quiz->id}/answer", [
            'option' => $question['correct'],
        ])->assertRedirect();

        $profile = DB::table('adaptation_profiles')->where('id', 1)->first();

        $this->assertSame(3, (int) $profile->difficulty);
        $this->assertSame(0, (int) $profile->correct_streak);
        $this->assertSame([], json_decode($profile->change_log, true));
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
    public function test_adapted_difficulty_is_used_for_the_next_quiz(): void
    {
        $this->post('/quizzes', ['topic' => 'technology', 'question_count' => 6]);
        $firstQuiz = DB::table('quiz_attempts')->latest('id')->first();
        $firstQuestions = json_decode($firstQuiz->questions, true);

        foreach (array_slice($firstQuestions, 0, 3) as $question) {
            $this->post("/quizzes/{$firstQuiz->id}/answer", ['option' => $question['correct']]);
        }

        $this->post('/quizzes', ['topic' => 'technology', 'question_count' => 3]);
        $nextQuiz = DB::table('quiz_attempts')->latest('id')->first();
        $nextQuestions = json_decode($nextQuiz->questions, true);

        $this->assertSame(3, (int) $nextQuiz->difficulty);
        $this->assertSame([3, 3, 3], array_column($nextQuestions, 'level'));
    }

    public function test_each_topic_has_six_questions_for_each_difficulty(): void
    {
        foreach (['history', 'science', 'technology', 'culture'] as $topic) {
            foreach ([1, 2, 3] as $difficulty) {
                $this->post('/quizzes', [
                    'topic' => $topic,
                    'question_count' => 6,
                    'difficulty' => (string) $difficulty,
                ])->assertRedirect();

                $quiz = DB::table('quiz_attempts')->latest('id')->first();
                $questions = json_decode($quiz->questions, true);

                $this->assertSame($topic, $quiz->topic);
                $this->assertSame($difficulty, (int) $quiz->difficulty);
                $this->assertCount(6, $questions);
                $this->assertSame(
                    array_fill(0, 6, $difficulty),
                    array_column($questions, 'level'),
                );
            }
        }
    }

    public function test_user_can_choose_a_fixed_difficulty_for_one_quiz(): void
    {
        $this->post('/quizzes', [
            'topic' => 'technology',
            'question_count' => 3,
            'difficulty' => '1',
        ]);

        $quiz = DB::table('quiz_attempts')->latest('id')->first();
        $questions = json_decode($quiz->questions, true);

        $this->assertSame(1, (int) $quiz->difficulty);
        $this->assertSame([1, 1, 1], array_column($questions, 'level'));
        $this->assertDatabaseHas('adaptation_profiles', ['id' => 1, 'difficulty' => 2]);
    }

}
