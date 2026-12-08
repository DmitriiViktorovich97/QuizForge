<?php

namespace App\Http\Controllers;

use App\Support\QuestionBank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function index(): View
    {
        $profile = $this->profile();

        return view('quizforge.dashboard', [
            'topics' => QuestionBank::topics(),
            'profile' => $profile,
            'recentAttempts' => DB::table('quiz_attempts')->latest()->limit(5)->get(),
            'totalAttempts' => DB::table('quiz_attempts')->count(),
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'in:history,science,technology,culture'],
            'question_count' => ['required', 'integer', 'min:3', 'max:6'],
            'difficulty' => ['nullable', 'in:auto,1,2,3'],
        ]);

        $profile = $this->profile();
        $difficulty = ($data['difficulty'] ?? 'auto') === 'auto'
            ? (int) $profile->difficulty
            : (int) $data['difficulty'];

        $questions = array_values(array_filter(
            QuestionBank::questions($data['topic']),
            fn (array $question) => $question['level'] === $difficulty,
        ));

        if (count($questions) < (int) $data['question_count']) {
            abort(422, 'Недостаточно вопросов выбранной сложности.');
        }

        $questions = array_slice($questions, 0, (int) $data['question_count']);

        $id = DB::table('quiz_attempts')->insertGetId([
            'topic' => $data['topic'], 'difficulty' => $difficulty,
            'questions' => json_encode($questions, JSON_UNESCAPED_UNICODE),
            'answers' => json_encode([]), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('quizzes.show', $id);
    }

    public function show(int $attempt): View|RedirectResponse
    {
        $quiz = DB::table('quiz_attempts')->find($attempt);
        abort_unless($quiz, 404);
        $questions = json_decode($quiz->questions, true);
        $answers = json_decode($quiz->answers, true) ?: [];

        if ($quiz->status === 'completed') {
            return view('quizforge.result', compact('quiz', 'questions', 'answers'));
        }

        $index = (int) $quiz->current_index;
        return view('quizforge.play', [
            'quiz' => $quiz, 'question' => $questions[$index],
            'index' => $index, 'total' => count($questions),
        ]);
    }

    public function answer(Request $request, int $attempt): RedirectResponse
    {
        $quiz = DB::table('quiz_attempts')->find($attempt);
        abort_unless($quiz && $quiz->status === 'in_progress', 404);
        $questions = json_decode($quiz->questions, true);
        $index = (int) $quiz->current_index;
        $question = $questions[$index] ?? abort(404);
        $data = $request->validate(['option' => ['required', 'integer', 'between:0,3']]);
        $correct = (int) $data['option'] === (int) $question['correct'];
        $answers = json_decode($quiz->answers, true) ?: [];
        $answers[] = ['selected' => (int) $data['option'], 'correct' => $correct];

        $profile = $this->profile();
        $correctStreak = $correct ? (int) $profile->correct_streak + 1 : 0;
        $wrongStreak = $correct ? 0 : (int) $profile->wrong_streak + 1;
        $difficulty = (int) $profile->difficulty;
        $log = json_decode($profile->change_log, true) ?: [];
        if ($correctStreak >= 3) {
            if ($difficulty < 3) {
                $log[] = ['at' => now()->toDateTimeString(), 'reason' => 'Три правильных ответа подряд', 'from' => $difficulty, 'to' => ++$difficulty];
            }
            $correctStreak = 0;
        } elseif ($wrongStreak >= 2) {
            if ($difficulty > 1) {
                $log[] = ['at' => now()->toDateTimeString(), 'reason' => 'Две ошибки подряд', 'from' => $difficulty, 'to' => --$difficulty];
            }
            $wrongStreak = 0;
        }

        DB::table('adaptation_profiles')->where('id', $profile->id)->update([
            'difficulty' => $difficulty, 'correct_streak' => $correctStreak,
            'wrong_streak' => $wrongStreak, 'change_log' => json_encode(array_slice($log, -20), JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);

        $next = $index + 1;
        $completed = $next >= count($questions);
        DB::table('quiz_attempts')->where('id', $attempt)->update([
            'answers' => json_encode($answers), 'current_index' => $next,
            'score' => (int) $quiz->score + ($correct ? 1 : 0),
            'status' => $completed ? 'completed' : 'in_progress',
            'completed_at' => $completed ? now() : null, 'updated_at' => now(),
        ]);

        return redirect()->route('quizzes.show', $attempt)->with('answer_feedback', [
            'correct' => $correct, 'explanation' => $question['explanation'],
        ]);
    }

    public function reset(): RedirectResponse
    {
        $profile = $this->profile();
        DB::table('adaptation_profiles')->where('id', $profile->id)->update([
            'difficulty' => 2, 'correct_streak' => 0, 'wrong_streak' => 0,
            'topic_weights' => json_encode(new \stdClass()), 'change_log' => json_encode([]), 'updated_at' => now(),
        ]);

        return redirect()->route('home')->with('status', 'Параметры адаптации сброшены.');
    }

    private function profile(): object
    {
        DB::table('adaptation_profiles')->insertOrIgnore([
            'id' => 1, 'difficulty' => 2, 'correct_streak' => 0, 'wrong_streak' => 0,
            'topic_weights' => json_encode(new \stdClass()), 'change_log' => json_encode([]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('adaptation_profiles')->where('id', 1)->first();
    }
}
