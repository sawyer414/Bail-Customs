(async function () {
  const form = document.getElementById('payment-form');
  const message = document.getElementById('payment-message');
  const button = document.getElementById('submit');
  const stripe = Stripe(form.dataset.key);

  const response = await fetch('create-payment-intent.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ product_id: form.dataset.product })
  });
  const data = await response.json();
  if (!response.ok) {
    message.textContent = data.error || 'Unable to start checkout.';
    button.disabled = true;
    return;
  }

  const elements = stripe.elements({ clientSecret: data.clientSecret });
  const address = elements.create('address', { mode: 'shipping' });
  address.mount('#address-element');
  elements.create('payment').mount('#payment-element');

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    button.disabled = true;
    message.textContent = '';
    const shipping = await address.getValue();
    if (!shipping.complete) {
      message.textContent = 'Please enter your shipping address.';
      button.disabled = false;
      return;
    }
    const result = await stripe.confirmPayment({
      elements,
      confirmParams: {
        return_url: new URL('checkout-complete.php', window.location.href).href,
        receipt_email: document.getElementById('email').value,
        shipping: { name: shipping.value.name, address: shipping.value.address, phone: shipping.value.phone }
      }
    });
    message.textContent = result.error.message || 'Payment failed.';
    button.disabled = false;
  });
})();
