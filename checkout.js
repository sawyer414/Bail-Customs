(async function () {
  const form = document.getElementById('payment-form');
  const message = document.getElementById('payment-message');
  const button = document.getElementById('submit');
  const stripe = Stripe(form.dataset.key);

  const response = await fetch('create-payment-intent.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ product_id: form.dataset.product, build: form.dataset.build ? JSON.parse(form.dataset.build) : null })
  });
  const data = await response.json();
  if (!response.ok) {
    message.textContent = data.error || 'Unable to start checkout.';
    button.disabled = true;
    return;
  }

  const elements = stripe.elements({ clientSecret: data.clientSecret });
  const summary = document.getElementById('order-summary');
  const money = function (cents) { return '$' + (cents / 100).toFixed(2); };
  const showTotal = function (shippingCents) {
    summary.textContent = 'Shipping ' + money(shippingCents) + ' — Total ' + money(data.priceCents + shippingCents);
    button.textContent = 'Pay ' + money(data.priceCents + shippingCents);
  };
  showTotal(data.shippingCents);

  let lastKey = '';
  let pending = Promise.resolve();
  const address = elements.create('address', { mode: 'shipping' });
  address.mount('#address-element');
  address.on('change', function (event) {
    const addr = event.value && event.value.address;
    if (!addr || !addr.country || !addr.postal_code || !addr.line1 || !addr.city) return;
    const key = JSON.stringify(addr);
    if (key === lastKey) return;
    lastKey = key;
    button.disabled = true;
    pending = pending.then(async function () {
      const res = await fetch('update-shipping.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ payment_intent_id: data.paymentIntentId, address: addr })
      });
      const update = await res.json();
      if (!res.ok) {
        message.textContent = update.error || 'Unable to calculate shipping.';
        return;
      }
      message.textContent = '';
      showTotal(update.shipping_cents);
      await elements.fetchUpdates();
      button.disabled = false;
    });
  });
  elements.create('payment').mount('#payment-element');

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    button.disabled = true;
    message.textContent = '';
    await pending;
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
