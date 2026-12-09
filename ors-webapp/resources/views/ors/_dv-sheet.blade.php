<section class="sheet">
    <div class="appendix">Appendix 32</div>
    <div class="dv-box">
        <table class="dv-top">
            <tr><td class="dv-heading">
                <div>DepEd Central Office, DepEd Complex, Meralco Ave., Pasig City</div>
                <b>Entity Name</b><strong>DISBURSEMENT VOUCHER</strong>
            </td><td class="dv-meta">
                <div>Fund Cluster :</div><div class="dv-meta-line">{{ $record->fund_cluster }}</div>
                <div>Date : {{ $record->date_created?->format('m/d/Y') }}</div>
                <div>DV No. : {{ $record->id_no }}</div>
            </td></tr>
        </table>
        <table><tr><td style="width:12%">Mode of<br>Payment</td><td><div class="dv-mop">
            <span><i class="check-box"></i>MDS Check</span><span><i class="check-box"></i>Commercial Check</span>
            <span><i class="check-box"></i>ADA</span><span><i class="check-box"></i>Others (Please specify)</span>
        </div></td></tr></table>
        <table>
            <tr><td style="width:12%">Payee</td><td style="width:44%;font-weight:bold;text-align:right">{{ $record->payee }}</td><td style="width:24%">TIN/Employee No.:</td><td style="width:20%">ORS/BURS No.: <b>{{ $record->id_no }}</b></td></tr>
            <tr><td>Address</td><td colspan="3">DepEd Central Office, DepEd Complex, Meralco Ave., Pasig City</td></tr>
        </table>
        <table class="dv-main">
            <thead><tr><th style="width:52%">Particulars</th><th style="width:16%">Responsibility<br>Center</th><th style="width:14%">MFO/PAP</th><th style="width:18%">Amount</th></tr></thead>
            <tbody><tr>
                <td style="width:52%"><div class="dv-particulars">{{ $record->particulars }}<br><br>Amount Due</div></td>
                <td style="width:16%;text-align:center">{{ $record->rc_code }}</td>
                <td style="width:14%;text-align:center">{{ $record->pap }}</td>
                <td style="width:18%;text-align:right"><div class="dv-particulars">{{ number_format((float) $record->amount, 2) }}</div><div class="dv-total">{{ number_format((float) $record->amount, 2) }}</div></td>
            </tr></tbody>
        </table>
        <table><tr><td class="dv-cert"><b>A. Certified:</b> Expenses/Cash Advance necessary, lawful and incurred under my direct supervision.<div class="dv-signature"><b>{{ $record->head_incharge }}</b><br>{{ $record->head_position }}<br>Printed Name, Designation and Signature of Supervisor</div></td></tr></table>
        <table><tr><td colspan="4"><b>B. Accounting Entry:</b></td></tr><tr><th>Account Title</th><th>UACS Code</th><th>Debit</th><th>Credit</th></tr><tr><td style="height:44px"></td><td style="text-align:center">{{ $record->object_code }}</td><td></td><td></td></tr></table>
        <table><tr>
            <td style="width:50%"><b>C. Certified:</b><p><i class="check-box"></i>Cash available</p><p><i class="check-box"></i>Subject to Authority to Debit Account (when applicable)</p><p><i class="check-box"></i>Supporting documents complete and amount claimed proper</p></td>
            <td style="width:50%"><b>D. Approved for Payment</b><div class="dv-signature">Signature / Printed Name / Position / Date</div></td>
        </tr></table>
        <table><tr><td style="width:32%">Check/ADA No. :</td><td style="width:18%">Date :</td><td style="width:30%">Bank Name &amp; Account Number:</td><td style="width:20%">JEV No.</td></tr><tr><td>Signature :</td><td>Date :</td><td>Printed Name:</td><td>Date</td></tr><tr><td colspan="3">Official Receipt No. &amp; Date/Other Documents</td><td></td></tr></table>
    </div>
    <div class="page-footer">92</div>
</section>
