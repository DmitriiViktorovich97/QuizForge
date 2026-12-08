@extends('layouts.app')
@section('title','Викторина')
@section('content')
<div class="mx-auto" style="max-width:720px"><a href="{{ route('home') }}" class="text-decoration-none muted small">← На главную</a>
<div class="d-flex justify-content-between mt-4 mb-2"><span class="eyebrow">ВОПРОС {{ $index+1 }} ИЗ {{ $total }}</span><span class="tag">Сложность {{ $quiz->difficulty }}/3</span></div><div class="progress mb-4"><div class="progress-bar" style="width:{{ ($index+1)/$total*100 }}%"></div></div>
@if(session('answer_feedback'))<div class="alert {{ session('answer_feedback.correct') ? 'alert-success' : 'alert-warning' }} border-0 rounded-3 mb-3">{{ session('answer_feedback.correct') ? 'Верно!' : 'Не совсем.' }} {{ session('answer_feedback.explanation') }}</div>@endif
<div class="panel p-4 p-md-5"><h1 class="h3 fw-bold mb-4">{{ $question['question'] }}</h1><form method="POST" action="{{ route('quizzes.answer',$quiz->id) }}">@csrf
@foreach($question['options'] as $i=>$option)<label class="option"><input type="radio" name="option" value="{{ $i }}" required>{{ $option }}</label>@endforeach
<button class="btn btn-primary w-100 mt-3">Ответить и продолжить →</button></form></div><p class="text-center muted small mt-3">Не торопись — важнее понять, чем угадать.</p></div>
@endsection