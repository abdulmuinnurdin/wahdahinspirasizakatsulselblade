<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $chapter['title'] }}</title>
    <style>
        @page { margin: 2cm 2cm 2.2cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11pt; line-height: 1.55; color: #1f2328; }
        h1 { font-size: 20pt; margin: 0 0 14pt; color: #0f766e; }
        h2 { font-size: 14pt; margin: 20pt 0 6pt; padding-bottom: 3pt; border-bottom: 1px solid #d0d7de; page-break-after: avoid; }
        h3 { font-size: 12pt; margin: 14pt 0 4pt; page-break-after: avoid; }
        p, li { orphans: 3; widows: 3; }
        li { page-break-inside: avoid; }
        img { max-width: 100%; border: 1px solid #d0d7de; margin: 6pt 0; }
        table { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin: 8pt 0; }
        th, td { border: 1px solid #d0d7de; padding: 4pt 6pt; text-align: left; vertical-align: top; }
        th { background: #f6f8fa; }
        tr { page-break-inside: avoid; }
        code { background: #f6f8fa; padding: 0 3pt; }
        blockquote { margin: 8pt 0; padding: 6pt 10pt; border-left: 3pt solid #0f766e; background: #f0fdfa; }
        blockquote p { margin: 0; }
        footer { position: fixed; bottom: -1.4cm; left: 0; right: 0; font-size: 8pt; color: #656d76; border-top: 1px solid #d0d7de; padding-top: 4pt; }
    </style>
</head>
<body>
    <footer>{{ __('tutorial.pdf_footer', ['app' => config('app.name')]) }}</footer>
    {!! $html !!}
</body>
</html>
