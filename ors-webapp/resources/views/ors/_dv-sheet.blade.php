<section class="dv-sheet">
    <div class="dv-appendix-label">Appendix 32</div>

    <div class="dv-box">
        <table class="dv-header">
            <tr>
                <td class="dv-title-cell">
                    <div class="dv-entity-address">DepEd Central Office, DepEd Complex, Meralco Ave., Pasig City</div>
                    <div class="dv-entity-name">Entity Name</div>
                    <div class="dv-main-title">DISBURSEMENT VOUCHER</div>
                </td>
                <td class="dv-meta-cell">
                    <div>Fund Cluster :</div>
                    <div class="dv-fund-val">{{ $record->fund_cluster }}</div>
                    <div>Date : {{ $record->date_created?->format('m/d/Y') }}</div>
                    <div>DV No. : {{ $record->id_no }}</div>
                </td>
            </tr>
        </table>

        <table>
            <tr>
                <td class="dv-mop-label">Mode of<br>Payment</td>
                <td class="dv-mop-options">
                    <div class="dv-mop-row">
                        <span><span class="dv-checkbox"></span>MDS Check</span>
                        <span><span class="dv-checkbox"></span>Commercial Check</span>
                        <span><span class="dv-checkbox"></span>ADA</span>
                        <span><span class="dv-checkbox"></span>Others (Please specify)</span>
                    </div>
                    <div class="dv-others-line"></div>
                </td>
            </tr>
        </table>

        <table>
            <tr>
                <td style="width: 12%; vertical-align: middle;">Payee</td>
                <td class="dv-payee-val" style="width: 44%;">{{ $record->payee }}</td>
                <td class="dv-submeta" style="width: 24%;">TIN/Employee No.:</td>
                <td class="dv-submeta" style="width: 20%;">ORS/BURS No.: <span style="font-weight: bold;">{{ $record->id_no }}</span></td>
            </tr>
            <tr>
                <td style="vertical-align: middle;">Address</td>
                <td colspan="3" style="font-size: 9pt;">DepEd Central Office, DepEd Complex, Meralco Ave., Pasig City</td>
            </tr>
        </table>

        <table class="dv-grid">
            <thead>
                <tr>
                    <th class="dv-col-part">Particulars</th>
                    <th class="dv-col-rc">Responsibility<br>Center</th>
                    <th class="dv-col-mfo">MFO/PAP</th>
                    <th class="dv-col-amt">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr class="dv-body-row">
                    <td class="dv-col-part">
                        <div class="dv-part-wrap">
                            <div class="dv-part-text">{{ $record->particulars }}</div>
                            <div class="dv-amt-due-label">Amount Due</div>
                        </div>
                    </td>
                    <td class="dv-col-rc" style="text-align: center;">{{ $record->rc_code }}</td>
                    <td class="dv-col-mfo" style="font-size: 8.5pt; text-align: center;">{{ $record->pap }}</td>
                    <td class="dv-col-amt">
                        <div class="dv-amt-wrap">
                            <div>{{ number_format((float) $record->amount, 2) }}</div>
                            <div class="dv-amt-total">{{ number_format((float) $record->amount, 2) }}</div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <table class="dv-box-a">
            <tr>
                <td>
                    <div class="dv-letter-header">
                        <div class="dv-letter">A.</div>
                        <div class="dv-cert-line">Certified: Expenses/Cash Advance necessary, lawful and incurred under my direct supervision.</div>
                    </div>
                    <div class="dv-sup-block">
                        <div class="dv-sup-name">{{ $record->head_incharge }}</div>
                        <div class="dv-sup-pos">{{ $record->head_position }}</div>
                        <div class="dv-sup-caption">Printed Name, Designation and Signature of Supervisor</div>
                    </div>
                </td>
            </tr>
        </table>

        <table>
            <tr>
                <td colspan="4" style="padding: 0; border-top: 1.5px solid #000;">
                    <div class="dv-letter-header">
                        <div class="dv-letter">B.</div>
                        <div class="dv-cert-line">Accounting Entry:</div>
                    </div>
                </td>
            </tr>
            <tr>
                <th style="width: 52%; font-weight: normal; text-align: center;">Account Title</th>
                <th style="width: 16%; font-weight: normal; text-align: center;">UACS Code</th>
                <th style="width: 16%; font-weight: normal; text-align: center;">Debit</th>
                <th style="width: 16%; font-weight: normal; text-align: center;">Credit</th>
            </tr>
            <tr class="dv-acct-row">
                <td></td>
                <td style="text-align: center;">{{ $record->object_code }}</td>
                <td></td>
                <td></td>
            </tr>
        </table>

        <table class="dv-cd-table">
            <tr>
                <td>
                    <div class="dv-letter-header">
                        <div class="dv-letter">C.</div>
                        <div class="dv-cert-line" style="font-weight: bold;">Certified:</div>
                    </div>
                    <div class="dv-check-list">
                        <div class="dv-check-item"><span class="dv-rect-box"></span><span>Cash available</span></div>
                        <div class="dv-check-item"><span class="dv-rect-box"></span><span>Subject to Authority to Debit Account (when applicable)</span></div>
                        <div class="dv-check-item"><span class="dv-rect-box"></span><span>Supporting documents complete and amount claimed proper</span></div>
                    </div>
                </td>
                <td>
                    <div class="dv-letter-header">
                        <div class="dv-letter">D.</div>
                        <div class="dv-cert-line" style="font-weight: bold;">Approved for Payment</div>
                    </div>
                </td>
            </tr>
        </table>

        <table class="dv-sig-grid">
            <tr>
                <td class="dv-sig-lbl">Signature</td>
                <td class="dv-sig-val"></td>
                <td class="dv-sig-lbl">Signature</td>
                <td class="dv-sig-val"></td>
            </tr>
            <tr>
                <td class="dv-sig-lbl">Printed<br>Name</td>
                <td class="dv-sig-val" style="font-weight: bold;"></td>
                <td class="dv-sig-lbl">Printed Name</td>
                <td class="dv-sig-val" style="font-weight: bold;"></td>
            </tr>
            <tr>
                <td rowspan="2" class="dv-sig-lbl">Position</td>
                <td class="dv-sig-val"></td>
                <td rowspan="2" class="dv-sig-lbl">Position</td>
                <td class="dv-sig-val"></td>
            </tr>
            <tr>
                <td style="font-size: 8pt; text-align: center;">Head, Accounting Unit/Authorized Representative</td>
                <td style="font-size: 8pt; text-align: center;">Agency Head/Authorized Representative</td>
            </tr>
            <tr>
                <td class="dv-sig-lbl">Date</td>
                <td class="dv-sig-val"></td>
                <td class="dv-sig-lbl">Date</td>
                <td class="dv-sig-val"></td>
            </tr>
        </table>

        <table class="dv-box-e">
            <tr>
                <td colspan="3" style="padding: 0; border-top: 1.5px solid #000;">
                    <div class="dv-letter-header">
                        <div class="dv-letter">E.</div>
                        <div class="dv-cert-line" style="font-weight: bold;">Receipt of Payment</div>
                    </div>
                </td>
                <td rowspan="2" style="width: 20%; border-top: 1.5px solid #000;">JEV No.</td>
            </tr>
            <tr>
                <td style="width: 32%;">Check/<br>ADA No. :</td>
                <td style="width: 18%;">Date :</td>
                <td style="width: 30%;">Bank Name &amp; Account Number:</td>
            </tr>
            <tr>
                <td>Signature :</td>
                <td>Date :</td>
                <td>Printed Name:</td>
                <td rowspan="2">Date</td>
            </tr>
            <tr>
                <td colspan="3">Official Receipt No. &amp; Date/Other Documents</td>
            </tr>
        </table>
    </div>

    <div class="dv-footer">92</div>
</section>
