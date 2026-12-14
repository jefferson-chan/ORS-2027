<section class="cl-sheet">
    <div>
        <table class="cl-header-table">
            <tr><td class="cl-header-label">Type of Document</td><td class="cl-header-value">{{ $record->transaction_type ?: '-' }}</td></tr>
            <tr><td class="cl-header-label">Payee</td><td class="cl-header-value">{{ $record->payee }}</td></tr>
            <tr><td class="cl-header-label">Office</td><td class="cl-header-value">{{ $record->office }}</td></tr>
        </table>
        <div class="cl-columns">
            <div class="cl-left-col">
                <div class="cl-item-row"><span class="cl-box"></span><span>{{ $record->transaction_type ?: 'Transaction type not specified' }}</span></div>
            </div>
            <div class="cl-right-col">
                <div class="cl-req-title">CHECKLIST OF REQUIREMENTS</div>
                @forelse (($requirements ?? []) as $requirement)
                    <div class="cl-item-row"><span class="cl-box"></span><span>{{ $requirement }}</span></div>
                @empty
                    <div class="cl-item-row"><span class="cl-box"></span><span>No checklist requirements are configured for this transaction type.</span></div>
                @endforelse
            </div>
        </div>
        <div class="cl-footnote">**Additional documentary requirements may be requested by the FS-<br>Accounting Division, as applicable. Please refer to the FS-AD Citizen’s Charter.</div>
    </div>
    <div class="cl-qr-section">
        <img class="cl-qr-img" crossorigin="anonymous" src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&amp;data={{ rawurlencode($record->id_no) }}" alt="Record QR Code">
        <div class="cl-control-row">Receiving Control #: <span style="font-weight:normal">{{ $record->id_no }}</span></div>
    </div>
</section>
