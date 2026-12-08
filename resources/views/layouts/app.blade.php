<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'QuizForge') — Учись умнее</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#172033;--muted:#758096;--line:#e8ebf2;--purple:#6857e8;--soft:#f0eeff;--bg:#f7f8fc}
*{box-sizing:border-box}body{background:var(--bg);color:var(--ink);font:15px 'DM Sans',sans-serif}h1,h2,h3,.brand{font-family:Manrope,sans-serif;letter-spacing:-.04em}
.navbar{height:74px;background:#fff;border-bottom:1px solid var(--line)}.brand{font-size:21px;font-weight:800;color:var(--ink);text-decoration:none}.brand-mark{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:11px;background:var(--purple);color:white;margin-right:9px}
.page{max-width:1120px;margin:auto;padding:42px 24px 70px}.eyebrow{font-size:11px;font-weight:700;letter-spacing:.13em;color:var(--purple)}.muted{color:var(--muted)}
.panel,.topic-card{background:#fff;border:1px solid var(--line);border-radius:17px;box-shadow:0 5px 22px #1b274708}.topic-card{display:block;height:100%;padding:21px;color:inherit;text-decoration:none;transition:.18s}.topic-card:hover{transform:translateY(-3px);border-color:#c8c1ff;box-shadow:0 12px 30px #41359614}
.topic-icon{width:44px;height:44px;display:grid;place-items:center;background:var(--soft);border-radius:13px;font-size:21px;margin-bottom:17px}
.btn-primary{background:var(--purple);border-color:var(--purple);border-radius:10px;font-weight:700;padding:10px 17px}.btn-primary:hover{background:#5545d0;border-color:#5545d0}
.btn-outline-secondary,.form-select{border-color:var(--line);border-radius:10px}.stat{font:800 27px Manrope;letter-spacing:-.05em}.stat-label{font-size:12px;color:var(--muted)}.progress{height:7px;background:#eeeff5;border-radius:9px}.progress-bar{background:var(--purple)}
.option{display:block;width:100%;text-align:left;background:#fff;border:1px solid var(--line);border-radius:13px;padding:15px 17px;margin:10px 0;cursor:pointer}.option:hover{border-color:#aaa0ff;background:#faf9ff}.option input{accent-color:var(--purple);margin-right:12px}
.tag{font-size:11px;font-weight:700;border-radius:7px;padding:6px 9px;background:var(--soft);color:var(--purple)}
@media(max-width:600px){.page{padding:28px 16px 48px}.navbar{height:66px}.stat{font-size:23px}}
</style></head>
<body><nav class="navbar"><div class="container" style="max-width:1120px"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">Q</span>QuizForge</a><span class="muted small d-none d-sm-inline">Персональная фабрика знаний</span></div></nav>
<main class="page">@if(session('status'))<div class="alert alert-success border-0 rounded-3">{{ session('status') }}</div>@endif @if($errors->any())<div class="alert alert-danger border-0 rounded-3">{{ $errors->first() }}</div>@endif @yield('content')</main>
</body></html>