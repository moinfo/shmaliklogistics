<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
@php
  $uploaded = $company->company_logo ? storage_path('app/public/' . $company->company_logo) : null;
  $logoPath = $uploaded && file_exists($uploaded) ? $uploaded
    : (file_exists(public_path('logo-icon.png')) ? public_path('logo-icon.png') : null);

  $location = implode(', ', array_filter([$company->company_address, $company->company_city, $company->company_country]));
  $contacts = implode('  |  ', array_filter([
    $company->company_po_box ? 'P.O. Box ' . $company->company_po_box : null,
    $company->company_phone ? 'Tel ' . $company->company_phone : null,
    $company->company_email,
  ]));

  $currency = $item->amount_currency ?? 'TZS';
  $amount   = (float) $item->amount_due;
  $money    = number_format($amount, 2);

  $unit  = ['TZS' => 'Tanzanian shillings', 'USD' => 'US dollars', 'KES' => 'Kenyan shillings',
            'ZMW' => 'Zambian kwacha', 'ZAR' => 'South African rand'][$currency] ?? $currency;
  $words = null;
  if (class_exists(\NumberFormatter::class)) {
    $cents = (int) round($amount * 100);
    $words = $unit . ' ' . (new \NumberFormatter('en', \NumberFormatter::SPELLOUT))->format(intdiv($cents, 100))
           . ($cents % 100 ? ' and ' . sprintf('%02d', $cents % 100) . '/100' : '') . ' only';
  }

  $today    = now('Africa/Dar_es_Salaam');
  $category = \App\Models\ComplianceItem::$categories[$item->category] ?? $item->category;
  $payee    = $item->authority ?: '—';

  $daysLeft = $expiry ? (int) \Carbon\Carbon::parse($today->toDateString())->diffInDays($expiry->toDateString(), false) : null;
  $timing   = match (true) {
    $daysLeft === null => null,
    $daysLeft < 0      => 'Overdue by ' . abs($daysLeft) . (abs($daysLeft) === 1 ? ' day' : ' days'),
    $daysLeft === 0    => 'Due today',
    default            => $daysLeft . ($daysLeft === 1 ? ' day' : ' days') . ' remaining',
  };
  $urgent   = $daysLeft !== null && $daysLeft <= 30;
@endphp
<style>
  @page { margin: 0; }
  * { margin: 0; padding: 0; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1E293B; line-height: 1.45; }
  table { width: 100%; border-collapse: collapse; }
  td, th { vertical-align: top; text-align: left; }
  .right { text-align: right; }

  .top-bar { height: 9px; background: #0A1628; }
  .top-rule { height: 3px; background: #1565C0; }
  .page { padding: 28px 44px 0; }

  .logo { width: 62px; height: 62px; }
  .company { font-size: 15px; font-weight: bold; color: #0A1628; }
  .company-line { font-size: 8.5px; color: #64748B; margin-top: 2px; }
  .doc-title { font-size: 17px; font-weight: bold; color: #0A1628; letter-spacing: 1px; }
  .doc-number { font-size: 10.5px; color: #1565C0; font-weight: bold; margin-top: 3px; }

  .label { font-size: 7.5px; font-weight: bold; color: #64748B; text-transform: uppercase; letter-spacing: 1px; }

  .meta { margin-top: 24px; border-top: 1px solid #CBD5E1; border-bottom: 1px solid #CBD5E1; }
  .meta td { width: 25%; padding: 10px 0; }
  .meta .value { font-size: 10.5px; font-weight: bold; color: #0A1628; margin-top: 3px; }

  .parties { margin-top: 20px; }
  .parties td.box { width: 48.5%; padding: 11px 14px; background: #F8FAFC; border-left: 3px solid #1565C0; }
  .parties td.gap { width: 3%; }
  .party-name { font-size: 12px; font-weight: bold; color: #0A1628; margin: 4px 0 2px; }
  .party-sub { font-size: 8.5px; color: #64748B; }

  .intro { margin-top: 22px; font-size: 10px; }

  .items { margin-top: 12px; }
  .items th { background: #0A1628; color: #FFFFFF; font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; padding: 8px 10px; }
  .items th.right { text-align: right; }
  .items td { padding: 12px 10px; border-bottom: 1px solid #CBD5E1; }
  .item-name { font-size: 11px; font-weight: bold; color: #0A1628; }
  .item-sub { font-size: 8.5px; color: #64748B; margin-top: 3px; }

  .total td { padding: 11px 10px; }
  .total .total-label { background: #EFF6FF; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #0A1628; vertical-align: middle; }
  .total .total-value { background: #1565C0; color: #FFFFFF; font-size: 15px; font-weight: bold; text-align: right; }

  .words { margin-top: 10px; padding: 8px 10px; border: 1px dashed #94A3B8; font-size: 9.5px; }

  .section { margin-top: 26px; font-size: 8.5px; font-weight: bold; color: #0A1628; text-transform: uppercase; letter-spacing: 1.2px; padding-bottom: 5px; border-bottom: 2px solid #0A1628; }
  .grid td, .grid th { border: 1px solid #CBD5E1; padding: 8px 10px; }
  .grid th { background: #F1F5F9; font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; color: #475569; }
  .grid { margin-top: 8px; }
  .grid .row-label { width: 16%; color: #64748B; font-size: 8.5px; }
  .grid .cell { width: 28%; height: 17px; }

  .footer { position: fixed; left: 44px; right: 44px; bottom: 26px; border-top: 1px solid #CBD5E1; padding-top: 8px; font-size: 7.5px; color: #94A3B8; }
</style>
</head>
<body>
<div class="top-bar"></div>
<div class="top-rule"></div>

<div class="footer">
  <table>
    <tr>
      <td>{{ $company->company_name }}{{ $company->company_tin ? '  |  TIN ' . $company->company_tin : '' }}</td>
      <td class="right">{{ $number }}  |  Generated {{ $today->format('d M Y, H:i') }}</td>
    </tr>
  </table>
</div>

<div class="page">
  <table>
    <tr>
      @if($logoPath)<td style="width: 76px;"><img src="{{ $logoPath }}" alt="" class="logo"></td>@endif
      <td>
        <div class="company">{{ $company->company_name }}</div>
        <div class="company-line">{{ $location }}</div>
        <div class="company-line">{{ $contacts }}</div>
        @if($company->company_tin)<div class="company-line">TIN {{ $company->company_tin }}</div>@endif
      </td>
      <td class="right" style="width: 235px; white-space: nowrap;">
        <div class="doc-title">PAYMENT REQUEST</div>
        <div class="doc-number">{{ $number }}</div>
      </td>
    </tr>
  </table>

  <table class="meta">
    <tr>
      <td><div class="label">Request date</div><div class="value">{{ $today->format('d M Y') }}</div></td>
      <td><div class="label">Payment due</div><div class="value">{{ $expiry?->format('d M Y') ?? '—' }}</div></td>
      <td><div class="label">Time left</div><div class="value" style="color: {{ $urgent ? '#B91C1C' : '#0A1628' }}">{{ $timing ?? '—' }}</div></td>
      <td class="right"><div class="label">Currency</div><div class="value">{{ $currency }}</div></td>
    </tr>
  </table>

  <table class="parties">
    <tr>
      <td class="box">
        <div class="label">Pay to</div>
        <div class="party-name">{{ $payee }}</div>
        <div class="party-sub">Issuing authority</div>
      </td>
      <td class="gap"></td>
      <td class="box">
        <div class="label">Relates to</div>
        <div class="party-name">{{ $item->vehicle?->plate ? 'Vehicle ' . $item->vehicle->plate : $company->company_name }}</div>
        <div class="party-sub">{{ $category }}</div>
      </td>
    </tr>
  </table>

  <div class="intro">Kindly approve the payment below for the renewal of the listed item{{ $expiry ? ' on or before ' . $expiry->format('d F Y') : '' }}.</div>

  <table class="items">
    <thead>
      <tr>
        <th style="width: 6%;">No.</th>
        <th style="width: 48%;">Description</th>
        <th style="width: 20%;">Expiry date</th>
        <th style="width: 26%;" class="right">Amount ({{ $currency }})</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>1</td>
        <td>
          <div class="item-name">{{ $item->name }}</div>
          <div class="item-sub">Reference / certificate no: {{ $item->reference_number ?: '—' }}</div>
        </td>
        <td>{{ $expiry?->format('d M Y') ?? '—' }}</td>
        <td class="right">{{ $money }}</td>
      </tr>
    </tbody>
  </table>

  <table class="total">
    <tr>
      <td style="width: 54%;"></td>
      <td style="width: 20%;" class="total-label">Total payable</td>
      <td style="width: 26%;" class="total-value">{{ $currency }} {{ $money }}</td>
    </tr>
  </table>

  @if($words)<div class="words"><strong>Amount in words:</strong> {{ $words }}.</div>@endif

  <div class="section">Authorisation</div>
  <table class="grid">
    <tr><th class="row-label"></th><th>Requested by</th><th>Checked by (Finance)</th><th>Approved by (Director)</th></tr>
    <tr><td class="row-label">Name</td><td class="cell"><strong>{{ $requestedBy }}</strong></td><td class="cell"></td><td class="cell"></td></tr>
    <tr><td class="row-label">Signature</td><td class="cell" style="height: 34px;"></td><td class="cell"></td><td class="cell"></td></tr>
    <tr><td class="row-label">Date</td><td class="cell"></td><td class="cell"></td><td class="cell"></td></tr>
  </table>

  <div class="section">Payment record (to be completed by Finance)</div>
  <table class="grid">
    <tr><th>Date paid</th><th>Method</th><th>Transaction / control number</th><th>Paid by</th></tr>
    <tr><td style="width: 20%; height: 22px;"></td><td style="width: 20%;"></td><td style="width: 35%;"></td><td style="width: 25%;"></td></tr>
  </table>
</div>
</body>
</html>
