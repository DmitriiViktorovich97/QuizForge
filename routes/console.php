<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('quizforge:about', function () {
    $this->info('QuizForge — adaptive quiz platform');
})->purpose('Display QuizForge application information');
