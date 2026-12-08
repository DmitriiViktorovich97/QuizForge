@extends('layouts.app')
@section('title','Результат')
@section('content')
<div class="mx-auto" style="max-width:760px">
    <div class="text-center py-4">
        <div class="eyebrow mb-2">ВИКТОРИНА ЗАВЕРШЕНА</div>
        <h1 class="fw-bold mb-2">Результат готов</h1>
        <p class="muted">Ответы сохранены. Разбери ошибки и посмотри, как изменился твой уровень.</p>
        <div class="panel d-inline-block px-5 py-4 my-3">
            <div class="stat" style="font-size:48px">{{ $quiz->score }}<span class="muted" style="font-size:24px">/{{ count($questions) }}</span></div>
            <div class="stat-label">ПРАВИЛЬНЫХ ОТВЕТОВ</div>
        </div>
        <div><a href="{{ route('home') }}" class="btn btn-primary">Новая викторина →</a></div>
    </div>

    <div class="panel p-4">
        <h2 class="h5 fw-bold mb-3">Разбор ответов</h2>
        @foreach($questions as $i=>$question)
            @php($selected = $answers[$i]['selected'] ?? null)
            @php($isCorrect = (bool) ($answers[$i]['correct'] ?? false))
            <div class="py-3 border-top">
                <div class="d-flex gap-2 align-items-start">
                    <span class="fw-bold {{ $isCorrect ? 'text-success' : 'text-danger' }}">{{ $isCorrect ? '✓' : '×' }}</span>
                    <div class="fw-semibold">{{ $question['question'] }}</div>
                </div>
                <div class="small mt-2 ms-4">
                    <div class="{{ $isCorrect ? 'text-success' : 'text-danger' }}">
                        Твой ответ: {{ $selected !== null ? ($question['options'][$selected] ?? 'Не указан') : 'Не указан' }}
                    </div>
                    <div class="text-success">
                        Правильный ответ: {{ $question['options'][$question['correct']] }}
                    </div>
                    <p class="muted mt-2 mb-0">{{ $question['explanation'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
