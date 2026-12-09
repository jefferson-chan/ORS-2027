<section class="cl-sheet">
    <div>
        <table class="cl-header">
            <tr><td class="cl-label">Type of Document</td><td>{{ $record->transaction_type ?: '-' }}</td></tr>
            <tr><td class="cl-label">Payee</td><td>{{ $record->payee }}</td></tr>
            <tr><td class="cl-label">Office</td><td>{{ $record->office }}</td></tr>
        </table>
        <div class="cl-columns">
            <div class="cl-left">
                <div class="cl-row"><span class="cl-box"></span><span>{{ $record->transaction_type ?: 'Transaction type not specified' }}</span></div>
            </div>
            <div class="cl-right">
                <div class="cl-title">CHECKLIST OF REQUIREMENTS</div>
                @forelse (($requirements ?? []) as $requirement)
                    <div class="cl-row"><span class="cl-box"></span><span>{{ $requirement }}</span></div>
                @empty
                    <div class="cl-row"><span class="cl-box"></span><span>No checklist requirements are configured for this transaction type.</span></div>
                @endforelse
            </div>
        </div>
        <div class="cl-footnote">**Additional documentary requirements may be requested by the FS-Accounting Division, as applicable. Please refer to the FS-AD Citizen’s Charter.</div>
    </div>
    <div class="cl-qr">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&amp;data={{ rawurlencode($record->id_no) }}" alt="ORS QR Code">
        <div><b>Receiving Control #:</b> {{ $record->id_no }}</div>
    </div>
</section>
