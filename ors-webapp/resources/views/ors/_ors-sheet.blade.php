<section class="sheet">
    <div class="appendix">Appendix 11</div>
    <div class="ors-box">
        <table class="ors-header">
            <tr>
                <td class="logo"><img src="https://drive.google.com/thumbnail?id=1RCBLILwMihAmziUVcBQMFMrb6EwysC_s&amp;sz=w1000" alt="DepEd Logo"></td>
                <td class="form-title">
                    <strong>OBLIGATION REQUEST AND STATUS</strong>
                    <span>DEPARTMENT OF EDUCATION</span>
                    <span><b>Entity Name</b></span>
                </td>
                <td class="serial">
                    <div><b>Serial No. :</b><span>{{ $record->serial_no ?: $record->id_no }}</span></div>
                    <div><b>Date :</b><span>{{ $record->date_created?->format('m/d/Y') }}</span></div>
                    <div><b>Fund Cluster :</b><span>{{ $record->fund_cluster }}</span></div>
                </td>
            </tr>
        </table>
        <table>
            <tr><td class="info-label">Payee</td><td class="info-value"><b>{{ $record->payee }}</b></td></tr>
            <tr><td class="info-label">Office</td><td class="info-value">{{ $record->office }}</td></tr>
            <tr><td class="info-label">Address</td><td class="info-value">DepEd Central Office, DepEd Complex, Meralco Ave., Pasig City</td></tr>
        </table>
        <table class="ors-grid">
            <thead><tr>
                <th class="col-rc">Responsibility Center</th><th class="col-part">Particulars</th>
                <th class="col-pap">MFO/PAP</th><th class="col-uacs">UACS Object<br>Code</th><th class="col-amount">Amount</th>
            </tr></thead>
            <tbody><tr>
                <td class="col-rc" style="text-align:center">
                    {{ $record->rc_code }}
                    @if (filled($rcLookup[$record->rc_code]['subValue'] ?? null))
                        <div style="margin-top:14px">{{ $rcLookup[$record->rc_code]['subValue'] }}</div>
                    @endif
                </td>
                <td class="col-part">
                    <div class="particulars">{{ $record->particulars }}</div>
                    <div class="activity">Activity Code: {{ $record->activity_code }}</div>
                    <div class="total-label">Total</div>
                </td>
                <td class="col-pap" style="text-align:center">{{ $record->pap }}</td>
                <td class="col-uacs" style="text-align:center">{{ $record->object_code }}</td>
                <td class="col-amount"><div class="amount-column">
                    <span>{{ number_format((float) $record->amount, 2) }}</span>
                    <span class="amount-total">{{ number_format((float) $record->amount, 2) }}</span>
                </div></td>
            </tr></tbody>
        </table>
        <table class="certificates">
            <tr>
                <td><div class="cert-heading"><span class="letter">A.</span><span class="cert-text"><b>Certified:</b> Charges to appropriation/allotment are necessary, lawful and under my direct supervision; and supporting documents valid, proper and legal</span></div></td>
                <td><div class="cert-heading"><span class="letter">B.</span><span class="cert-text"><b>Certified:</b> Allotment available and obligated for the purpose/adjustment necessary as indicated above</span></div></td>
            </tr>
            <tr>
                <td><div class="signatures">
                    <div class="signature-row"><span>Signature :</span><span class="signature-line"></span></div>
                    <div class="signature-row"><span>Printed Name :</span><span class="signature-line">{{ $record->head_incharge }}</span></div>
                    <div class="signature-row"><span>Position :</span><span class="signature-line">{{ $record->head_position }}</span></div>
                    <div class="signature-caption">Head, Requesting Office/Authorized Representative</div>
                    <div class="signature-row"><span>Date :</span><span class="signature-line">{{ $record->date_created?->format('m/d/Y') }}</span></div>
                </div></td>
                <td><div class="signatures">
                    <div class="signature-row"><span>Signature :</span><span class="signature-line"></span></div>
                    <div class="signature-row"><span>Printed Name :</span><span class="signature-line">{{ $record->budget_chief }}</span></div>
                    <div class="signature-row"><span>Position :</span><span class="signature-line">{{ $record->designation }}</span></div>
                    <div class="signature-caption">Head, Budget Division/Unit/Authorized Representative</div>
                    <div class="signature-row"><span>Date :</span><span class="signature-line">{{ $record->date_created?->format('m/d/Y') }}</span></div>
                </div></td>
            </tr>
        </table>
        <table class="status-grid">
            <tr><th colspan="3"><b>Reference</b></th><th colspan="5"><b>Amount</b></th></tr>
            <tr><th rowspan="2">Date</th><th rowspan="2">Particulars</th><th rowspan="2">ORS/JEV/Check/<br>ADA/TRA No.</th><th rowspan="2">Obligation</th><th rowspan="2">Payable</th><th rowspan="2">Payment</th><th colspan="2">Balance</th></tr>
            <tr><th>Not Yet Due</th><th>Due and<br>Demandable</th></tr>
            <tr><td></td><td></td><td></td><td>(a)</td><td>(b)</td><td>(c)</td><td>(a-b)</td><td>(b-c)</td></tr>
            <tr><td class="status-amount"></td><td></td><td></td><td class="status-amount">{{ number_format((float) $record->amount, 2) }}</td><td></td><td></td><td></td><td></td></tr>
        </table>
    </div>
    <div class="page-footer">42</div>
</section>
