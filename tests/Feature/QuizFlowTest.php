<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
