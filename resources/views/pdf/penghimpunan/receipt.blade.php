{{-- Kwitansi Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §15). Selalu locale `id` (CR-C-09). --}}
@php($t = fn (string $key, array $replace = []) => __('penghimpunan.receipt.'.$key, $replace, $locale))
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ $t('title') }} {{ $number }}</title>
    <style>
        @page { margin: 1.2cm 1.3cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; line-height: 1.45; color: #1f2328; }
        .header { width: 100%; border-bottom: 2px solid #0f766e; padding-bottom: 6pt; margin-bottom: 10pt; }
        .header td { vertical-align: middle; }
        .logo { width: 48pt; }
        .logo img { max-width: 44pt; max-height: 44pt; }
        .unit { font-size: 11pt; font-weight: bold; color: #0f766e; }
        .title { text-align: right; }
        .title h1 { font-size: 15pt; margin: 0; letter-spacing: 2pt; }
        .title .subtitle { font-size: 7.5pt; color: #656d76; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { width: 34%; text-align: left; font-weight: normal; color: #656d76; padding: 3pt 0; vertical-align: top; }
        table.data td { padding: 3pt 0; vertical-align: top; }
        .amount { font-size: 14pt; font-weight: bold; }
        .words { font-style: italic; }
        .box { border: 1px solid #d0d7de; background: #f6f8fa; padding: 6pt 8pt; margin: 6pt 0; }
        .thanks { margin-top: 10pt; font-size: 8pt; color: #656d76; }
        .signature { width: 100%; margin-top: 14pt; }
        .signature td { width: 50%; vertical-align: bottom; }
        .signature .sign { text-align: center; }
        .signature .line { margin-top: 32pt; border-top: 1px solid #1f2328; padding-top: 2pt; }
        .issued { font-size: 7pt; color: #656d76; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            @if ($logoPath)
            <td class="logo"><img src="{{ $logoPath }}" alt=""></td>
            @endif
            <td class="unit">{{ $unitName }}</td>
            <td class="title">
                <h1>{{ $t('title') }}</h1>
                <div class="subtitle">{{ $t('subtitle') }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <tr><th>{{ $t('number') }}</th><td><strong>{{ $number }}</strong></td></tr>
        <tr><th>{{ $t('received_date') }}</th><td>{{ $receivedDate }}</td></tr>
        <tr><th>{{ $t('received_from') }}</th><td><strong>{{ $donorName }}</strong></td></tr>
        <tr><th>{{ $t('fund_type') }}</th><td>{{ $fundType ?? '-' }}</td></tr>
        <tr><th>{{ $t('campaign') }}</th><td>{{ $campaign ?? $t('unrestricted_fund') }}</td></tr>
        <tr><th>{{ $t('payment_method') }}</th><td>{{ $paymentMethod ?? '-' }}</td></tr>
        @if ($receivingAccount)
        <tr><th>{{ $t('receiving_account') }}</th><td>{{ $receivingAccount }}</td></tr>
        @endif
    </table>

    <div class="box">
        <table class="data">
            <tr><th>{{ $t('amount') }}</th><td class="amount">{{ $amount }}</td></tr>
            <tr><th>{{ $t('amount_in_words') }}</th><td class="words">{{ $amountInWords }}</td></tr>
        </table>
    </div>

    <table class="signature">
        <tr>
            <td class="issued">{{ $t('issued_at', ['date' => $issuedAt]) }}</td>
            <td class="sign">
                {{ $t('received_by') }}
                <div class="line">{{ $receivedBy ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <p class="thanks">{{ $t('thanks') }}</p>
</body>
</html>
