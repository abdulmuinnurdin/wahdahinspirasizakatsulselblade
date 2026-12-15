<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $chapter ? $chapter['title'].' — ' : '' }}{{ __('tutorial.page_title') }}</title>
    {{-- Mode baca: sengaja tidak memakai layouts/admin (tanpa sidebar/navbar admin). --}}
    <style>
        :root { --text: #1f2328; --muted: #656d76; --line: #e5e7eb; --accent: #0f766e; --bg-soft: #f6f8fa; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Georgia, "Times New Roman", serif; color: var(--text); background: #fff; line-height: 1.75; }
        .topbar { position: sticky; top: 0; z-index: 10; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 24px; background: #fff; border-bottom: 1px solid var(--line); font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .topbar .brand { font-weight: 600; font-size: 15px; color: var(--text); }
        .btn { display: inline-block; padding: 7px 14px; border: 1px solid var(--accent); border-radius: 6px; color: var(--accent); text-decoration: none; font-size: 14px; white-space: nowrap; }
        .btn:hover { background: var(--accent); color: #fff; }
        .wrap { display: flex; max-width: 1100px; margin: 0 auto; }
        nav.toc { flex: 0 0 240px; padding: 32px 16px; border-right: 1px solid var(--line); font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 14px; position: sticky; top: 57px; align-self: flex-start; max-height: calc(100vh - 57px); overflow-y: auto; }
        nav.toc h2 { font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); margin: 0 0 12px; }
        nav.toc ol { list-style: none; margin: 0; padding: 0; counter-reset: bab; }
        nav.toc li { counter-increment: bab; }
        nav.toc a { display: block; padding: 6px 10px; border-radius: 6px; color: var(--text); text-decoration: none; }
        nav.toc a::before { content: counter(bab) ". "; color: var(--muted); }
        nav.toc a:hover { background: var(--bg-soft); }
        nav.toc a.active { background: var(--bg-soft); color: var(--accent); font-weight: 600; }
        main { flex: 1; min-width: 0; padding: 40px 48px 80px; }
        article { max-width: 720px; font-size: 18px; }
        article h1 { font-size: 34px; line-height: 1.25; margin: 0 0 24px; }
        article h2 { font-size: 24px; margin: 44px 0 12px; padding-bottom: 6px; border-bottom: 1px solid var(--line); }
        article h3 { font-size: 20px; margin: 32px 0 8px; }
        article img { max-width: 100%; height: auto; border: 1px solid var(--line); border-radius: 6px; margin: 12px 0; }
        article table { width: 100%; border-collapse: collapse; font-size: 15px; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 16px 0; }
        article th, article td { border: 1px solid var(--line); padding: 8px 10px; text-align: left; vertical-align: top; }
        article th { background: var(--bg-soft); }
        article code { background: var(--bg-soft); padding: 1px 5px; border-radius: 4px; font-size: .9em; }
        article blockquote { margin: 16px 0; padding: 10px 16px; border-left: 4px solid var(--accent); background: #f0fdfa; }
        article blockquote p { margin: 0; }
        .pager { display: flex; justify-content: space-between; gap: 16px; max-width: 720px; margin-top: 56px; padding-top: 20px; border-top: 1px solid var(--line); font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 14px; }
        .pager a { color: var(--accent); text-decoration: none; }
        .pager small { display: block; color: var(--muted); }
        .pager .next { text-align: right; margin-left: auto; }
        @media (max-width: 800px) {
            .wrap { flex-direction: column; }
            nav.toc { position: static; max-height: none; border-right: 0; border-bottom: 1px solid var(--line); padding: 16px 24px; }
            main { padding: 24px; }
            article { font-size: 17px; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <span class="brand">{{ __('tutorial.page_title') }}</span>
        @if ($chapter)
            <a class="btn" href="{{ route('tutorial.pdf', ['slug' => $chapter['slug']]) }}">{{ __('tutorial.download_pdf') }}</a>
        @endif
    </header>

    <div class="wrap">
        <nav class="toc" aria-label="{{ __('tutorial.table_of_contents') }}">
            <h2>{{ __('tutorial.table_of_contents') }}</h2>
            <ol>
                @foreach ($chapters as $item)
                    <li>
                        <a href="{{ route('tutorial.show', ['slug' => $item['slug']]) }}"
                           class="{{ $chapter && $chapter['slug'] === $item['slug'] ? 'active' : '' }}">{{ $item['title'] }}</a>
                    </li>
                @endforeach
            </ol>
        </nav>

        <main>
            @if ($chapter)
                {{-- HTML hasil render Markdown di TutorialService (html_input di-strip). --}}
                <article>{!! $chapter['html'] !!}</article>

                <div class="pager">
                    @if ($chapter['previous'])
                        <a href="{{ route('tutorial.show', ['slug' => $chapter['previous']['slug']]) }}">
                            <small>&larr; {{ __('tutorial.previous_chapter') }}</small>{{ $chapter['previous']['title'] }}
                        </a>
                    @endif
                    @if ($chapter['next'])
                        <a class="next" href="{{ route('tutorial.show', ['slug' => $chapter['next']['slug']]) }}">
                            <small>{{ __('tutorial.next_chapter') }} &rarr;</small>{{ $chapter['next']['title'] }}
                        </a>
                    @endif
                </div>
            @else
                <p>{{ __('tutorial.empty') }}</p>
            @endif
        </main>
    </div>
</body>
</html>
