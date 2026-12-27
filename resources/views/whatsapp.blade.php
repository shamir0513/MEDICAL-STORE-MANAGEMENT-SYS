@if(session('wa'))<div role="status" class="notice">{{ session('wa') }}</div>@endif
<details class="share" @if(session('wa')) open @endif>
<summary>Share receipt on WhatsApp</summary>
<form method="post" action="{{ route('receipt.send',$sale->id) }}" id="shareReceipt" autocomplete="off">
@csrf
<label>Customer WhatsApp number, including country code
<input type="tel" required name="phone" maxlength="24" placeholder="+91 98765 43210" pattern="[+]?([0-9] ?){8,15}"></label>
<label>Receipt preview<textarea readonly rows="7">{{ App\Http\Controllers\WhatsAppController::message($sale) }}</textarea></label>
<label><input type="checkbox" required name="consent" value="1"> I verified this number and the customer agreed to receive the listed medicines and prices.</label>
@if(App\Http\Controllers\WhatsAppController::enabled())
<label>Counter PIN<input type="password" name="counter_pin" autocomplete="off" required></label>
<button class="btn">Send via WhatsApp Business</button>
@else
<p>Copy the receipt, then paste it into the customer’s chat and press Send.</p>
<button class="btn" type="button" id="copyBill">Copy receipt</button>
<button class="btn" type="submit" disabled>Open WhatsApp</button>
@endif
<output role="status"></output>
</form>
</details>
@push('scripts')
<script>
const shareForm = document.getElementById('shareReceipt');
const copyBill = document.getElementById('copyBill');
const phoneField = shareForm.elements.phone;
const statusBox = shareForm.querySelector('output');
const sendButton = shareForm.querySelector('[type=submit]');
phoneField.oninput = () => {
    phoneField.setCustomValidity('');
    if(copyBill) sendButton.disabled = true;
    statusBox.textContent = '';
};
function recipient(){
    const digits = phoneField.value.replace(/[^0-9]/g,'');
    phoneField.setCustomValidity(/^[1-9][0-9]{7,14}$/.test(digits) ? '' : 'Enter the country code first, for example +91 followed by ten digits.');
    return shareForm.reportValidity() ? digits : '';
}
if(copyBill) copyBill.onclick = async () => {
    const number = recipient();
    if(!number) return;
    const preview = shareForm.querySelector('textarea');
    try {
        await navigator.clipboard.writeText(preview.value);
        statusBox.textContent = 'Copied. Paste in WhatsApp and press Send.';
    } catch {
        preview.select();
        statusBox.textContent = 'Press Ctrl+C to copy the selected receipt before opening WhatsApp.';
    }
    sendButton.disabled = false;
};
shareForm.onsubmit = event => {
    const number = recipient();
    if(!number || copyBill) event.preventDefault();
    if(!number) return;
    if(copyBill) window.open('https://wa.me/'+number,'_blank','noopener,noreferrer');
    else sendButton.disabled = true;
};
</script>
@endpush
