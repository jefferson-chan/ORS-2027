<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ strtoupper($type) }} - {{ $record->id_no }}</title>
    <style>
        @page { size: A4 portrait; margin: 8mm 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 12px; background: #f4f4f4; color: #000; font: 9.5pt "Times New Roman", Times, serif; }
        .print-actions { display: flex; justify-content: center; gap: 10px; margin: 12px auto; font-family: Arial, sans-serif; }
        .print-actions a, .print-actions button { padding: 9px 16px; border: 0; border-radius: 5px; background: #00695c; color: #fff; font: inherit; text-decoration: none; cursor: pointer; }
        .sheet { width: 210mm; height: 297mm; margin: 0 auto; padding: 7mm 9mm; background: #fff; box-shadow: 0 0 10px #0002; display: flex; flex-direction: column; }
        .appendix { flex: 0 0 auto; text-align: right; font-size: 11pt; font-style: italic; margin-bottom: 4px; }
        .ors-box, .dv-box { width: 100%; flex: 1; display: flex; flex-direction: column; border: 2px solid #000; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
        .ors-header td { border-top: 0; border-bottom: 1.5px solid #000; vertical-align: middle; }
        .logo { width: 14%; border-left: 0; border-right: 0; text-align: center; }
        .logo img { width: 58px; height: 58px; object-fit: contain; }
        .form-title { width: 52%; border-left: 0; text-align: center; }
        .form-title strong { display: block; font-size: 12pt; letter-spacing: .3px; }
        .form-title span { display: block; margin-top: 4px; font-size: 10pt; }
        .serial { width: 34%; border-right: 0; padding: 6px 10px; font-size: 9pt; }
        .serial div { display: flex; flex-wrap: nowrap; align-items: center; gap: 6px; margin-bottom: 6px; }
        .serial div:last-child { margin-bottom: 0; }
        .serial b { min-width: 78px; font-weight: normal; }
        .serial span { flex: 1; min-width: 0; overflow: hidden; white-space: nowrap; }
        .info-label { width: 16%; text-align: center; vertical-align: middle; }
        .info-value { padding: 4px 6px; }
        .ors-grid { flex: 1; display: flex; flex-direction: column; }
        .ors-grid thead { flex-shrink: 0; }
        .ors-grid tbody { display: flex; flex: 1; }
        .ors-grid tr { display: flex; width: 100%; }
        .ors-grid th, .ors-grid td { display: block; }
        .ors-grid tbody .col-part { display: flex; flex-direction: column; justify-content: space-between; }
        .ors-grid th { text-align: center; vertical-align: middle; font-weight: normal; border-bottom: 1.5px solid #000; }
        .col-rc { width: 16%; }.col-part { width: 39%; }.col-pap { width: 14%; }.col-uacs { width: 13%; }.col-amount { width: 18%; }
        .ors-grid tbody td { min-height: 100%; padding: 8px 5px 4px; }
        .particulars { white-space: pre-wrap; line-height: 1.25; }
        .activity { margin: 0 0 18px; font-size: 9pt; }
        .print-detail-footer { flex: 0 0 auto; }
        .total-label { text-align: right; font-weight: bold; }
        .amount-column { display: flex; height: 100%; flex-direction: column; justify-content: space-between; text-align: right; }
        .amount-total { font-weight: bold; }
        .certificates td { width: 50%; padding: 0; }
        .certificates tr:first-child td { border-bottom: 0; }
        .certificates tr:nth-child(2) td { border-top: 0; }
        .cert-heading { display: flex; min-height: 58px; }
        .letter { flex: 0 0 34px; padding: 2px 5px; border-right: 1px solid #000; border-bottom: 1px solid #000; font-weight: bold; }
        .cert-text { padding: 4px 8px; font-size: 8.8pt; line-height: 1.3; text-align: justify; }
        .signatures { padding: 18px 12px 10px 6px; font-size: 9pt; }
        .signature-row { display: flex; gap: 8px; margin-bottom: 11px; }
        .signature-row span:first-child { width: 78px; }
        .signature-line { flex: 1; min-height: 15px; border-bottom: 1px solid #000; text-align: center; font-weight: bold; }
        .signature-caption { margin: -7px 0 12px 86px; text-align: center; font-size: 8pt; }
        .status-title { text-align: center; font-weight: bold; }
        .status-grid th, .status-grid td { text-align: center; vertical-align: middle; font-size: 8.5pt; padding: 3px 2px; }
        .status-grid .status-amount { height: 70px; text-align: right; }
        .page-footer { margin-top: 8px; text-align: center; font-size: 10pt; }
        .dv-sheet { width: 210mm; height: 297mm; margin: 20px auto 0; padding: 7mm 9mm; background: #fff; box-shadow: 0 0 10px rgba(0, 0, 0, .15); display: flex; flex-direction: column; font-family: "Times New Roman", Times, serif; font-size: 9.5pt; color: #000; }
        .dv-appendix-label { flex-shrink: 0; margin-bottom: 4px; text-align: right; font-size: 11pt; font-style: italic; }
        .dv-box table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .dv-box td, .dv-box th { padding: 3px 5px; border: 1px solid #000; vertical-align: top; }
        .dv-header td { border-top: 0; border-bottom: 1.5px solid #000; }
        .dv-title-cell { width: 75%; padding: 8px 6px; border-left: 0; text-align: center; vertical-align: middle; }
        .dv-entity-address { font-size: 9.5pt; text-decoration: underline; }
        .dv-entity-name { margin-top: 3px; font-size: 10pt; font-weight: bold; }
        .dv-main-title { margin-top: 8px; font-size: 13pt; font-weight: bold; letter-spacing: .5px; }
        .dv-meta-cell { width: 25%; padding: 4px 6px; border-right: 0; font-size: 9pt; line-height: 1.45; }
        .dv-fund-val { min-height: 16px; margin-bottom: 3px; border-bottom: 1px solid #000; text-align: center; }
        .dv-mop-label { width: 12%; font-size: 9pt; line-height: 1.2; vertical-align: middle; }
        .dv-mop-options { padding: 5px 8px; font-size: 9pt; }
        .dv-mop-row { display: flex; flex-wrap: wrap; align-items: center; gap: 18px; }
        .dv-checkbox { display: inline-block; width: 16px; height: 14px; margin-right: 4px; border: 1px solid #000; vertical-align: middle; }
        .dv-others-line { width: 120px; height: 14px; margin: 4px 0 0 auto; border-bottom: 1px solid #000; }
        .dv-payee-val { padding-right: 8px; font-weight: bold; text-align: right; vertical-align: middle; }
        .dv-submeta { padding: 2px 5px; font-size: 8.5pt; }
        .dv-grid { flex: 1; display: flex; flex-direction: column; }
        .dv-grid thead { flex-shrink: 0; }
        .dv-grid tbody { flex: 1; display: flex; }
        .dv-grid tr { display: flex; width: 100%; }
        .dv-grid th, .dv-grid td { display: block; }
        .dv-grid th { padding: 4px 3px; border-bottom: 1.5px solid #000; font-size: 9.5pt; font-weight: normal; text-align: center; vertical-align: middle; }
        .dv-col-part { width: 52%; }.dv-col-rc { width: 16%; }.dv-col-mfo { width: 14%; }.dv-col-amt { width: 18%; }
        .dv-body-row { flex: 1; }
        .dv-body-row td { height: 100%; padding: 6px; }
        .dv-part-wrap { display: flex; height: 100%; flex-direction: column; justify-content: space-between; }
        .dv-part-text { white-space: pre-wrap; line-height: 1.3; text-align: center; }
        .dv-amt-due-label { font-size: 9.5pt; font-weight: bold; text-align: center; }
        .dv-amt-wrap { display: flex; height: 100%; flex-direction: column; justify-content: space-between; text-align: right; }
        .dv-amt-total { padding: 2px 0; border-top: 1px solid #000; border-bottom: 3px double #000; font-weight: bold; }
        .dv-box-a td { padding: 0; border-top: 1.5px solid #000; }
        .dv-letter-header { display: flex; align-items: center; }
        .dv-letter { flex-shrink: 0; width: 26px; padding: 2px 5px; border-right: 1px solid #000; border-bottom: 1px solid #000; font-weight: bold; }
        .dv-cert-line { padding: 2px 6px; font-size: 9pt; }
        .dv-sup-block { padding: 24px 10px 6px; text-align: center; }
        .dv-sup-name { font-size: 9.5pt; font-weight: bold; }
        .dv-sup-pos { margin-top: 4px; font-size: 8.5pt; }
        .dv-sup-caption { margin-top: 2px; font-size: 8.5pt; }
        .dv-acct-row td { height: 44px; }
        .dv-cd-table td { width: 50%; padding: 0; border-top: 1.5px solid #000; }
        .dv-check-list { padding: 4px 10px; font-size: 8.8pt; line-height: 1.45; }
        .dv-check-item { display: flex; align-items: flex-start; gap: 6px; margin-bottom: 3px; }
        .dv-rect-box { flex-shrink: 0; width: 28px; height: 13px; margin-top: 1px; border: 1px solid #000; }
        .dv-sig-grid td { padding: 3px 5px; font-size: 9pt; vertical-align: middle; }
        .dv-sig-lbl { width: 14%; text-align: center; }
        .dv-sig-val { width: 36%; height: 22px; text-align: center; }
        .dv-box-e td { padding: 3px 5px; font-size: 8.8pt; }
        .dv-footer { flex-shrink: 0; margin-top: 6px; font-size: 10pt; text-align: center; }
        .cl-sheet { width: 210mm; height: 297mm; margin: 20px auto 0 auto; background: #fff; padding: 18mm 18mm; box-shadow: 0 0 10px rgba(0, 0, 0, 0.15); display: flex; flex-direction: column; justify-content: space-between; font-family: Arial, Calibri, sans-serif; font-size: 9.5pt; color: #000; }
        .cl-header-table { width: 100%; border-collapse: collapse; margin-left: 36px; margin-bottom: 10px; }
        .cl-header-table td { border: none !important; padding: 2px 0; font-size: 9.5pt; vertical-align: top; }
        .cl-header-label { width: 185px; font-weight: bold; }
        .cl-header-value { font-weight: normal; }
        .cl-columns { display: flex; gap: 24px; align-items: flex-start; margin-top: 4px; }
        .cl-left-col { width: 58%; padding-left: 36px; }
        .cl-right-col { width: 42%; padding-top: 68px; }
        .cl-item-row { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 7px; line-height: 1.3; }
        .cl-box { display: inline-flex; align-items: center; justify-content: center; width: 12px; height: 12px; border: 1px solid #333; font-size: 10px; font-weight: bold; flex-shrink: 0; margin-top: 2px; }
        .cl-req-title { margin-bottom: 8px; font-weight: bold; text-transform: uppercase; font-size: 9pt; }
        .cl-footnote { margin-top: 10px; padding-left: 36px; font-size: 8.5pt; font-weight: bold; line-height: 1.35; }
        .cl-qr-section { padding-left: 36px; margin-top: 18px; margin-bottom: 10px; }
        .cl-qr-img { width: 155px; height: 155px; object-fit: contain; display: block; margin-bottom: 12px; }
        .cl-control-row { font-weight: bold; font-size: 9.5pt; }
        @media print {
            body { padding: 0; background: #fff; }
            .no-print { display: none !important; }
            .sheet { width: 100%; height: 281mm; margin: 0; padding: 0; box-shadow: none; }
            .dv-sheet { width: 100%; height: 281mm; margin: 0; padding: 0; box-shadow: none; }
            .cl-sheet { width: 100%; height: 281mm; margin: 0; padding: 12mm 15mm; box-shadow: none; page-break-before: always; break-before: page; }
            .sheet + .sheet { break-before: page; page-break-before: always; }
            .dv-sheet + .dv-sheet { break-before: page; page-break-before: always; }
            .print-type-checklist .cl-sheet { break-before: auto; page-break-before: auto; }
        }
    </style>
</head>
<body class="print-type-{{ $type }}">
<div class="print-actions no-print">
    <a href="{{ route('ors.index') }}">Back to ORS records</a>
    <button type="button" onclick="window.print()">Print</button>
    @if ($type !== 'dv')
        <a href="{{ route('ors.print', ['record' => $record, 'type' => 'dv']) }}">Print DV (3 copies)</a>
    @endif
</div>

@if ($type === 'single-ors')
    @include('ors._ors-sheet', ['record' => $record])
@elseif ($type === 'dv')
    @for ($copy = 0; $copy < 3; $copy++)
        @include('ors._dv-sheet', ['record' => $record])
    @endfor
@elseif ($type === 'checklist')
    @include('ors._checklist-sheet', ['record' => $record, 'requirements' => $checklistRequirements])
@else
    @for ($copy = 0; $copy < 3; $copy++)
        @include('ors._ors-sheet', ['record' => $record])
    @endfor
    @include('ors._checklist-sheet', ['record' => $record, 'requirements' => $checklistRequirements])
@endif
</body>
</html>
