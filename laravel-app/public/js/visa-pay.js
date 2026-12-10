(function () {
    var stripe = null;
    var card = null;
    var mounted = null;

    function boxFor(scope) {
        if (scope && scope.querySelector) {
            var inside = scope.querySelector('[data-visa-box]');
            if (inside) return inside;
        }
        return document.querySelector('[data-visa-box]');
    }

    function showError(box, message) {
        var el = box ? box.querySelector('[data-visa-error]') : null;
        if (!el) return;
        el.style.display = message ? 'block' : 'none';
        el.textContent = message || '';
    }

    function ensure(box) {
        var cfg = window.ChillVisa || {};
        if (!cfg.key || !window.Stripe) {
            return Promise.reject(new Error('Visa is not configured.'));
        }
        if (!stripe) stripe = window.Stripe(cfg.key);
        var mount = box.querySelector('[data-visa-element]');
        if (mounted !== mount) {
            card = stripe.elements().create('card', {hidePostalCode: true});
            card.mount(mount);
            mounted = mount;
        }
        return Promise.resolve();
    }

    window.ChillVisa = window.ChillVisa || {};
    window.ChillVisa.charge = function (scope, amount) {
        var box = boxFor(scope);
        if (!box) return Promise.reject(new Error('The Visa card field is missing.'));
        box.hidden = false;
        showError(box, '');
        var tokenInput = document.querySelector('input[name="_token"]');
        var token = tokenInput ? tokenInput.value : '';
        return ensure(box).then(function () {
            return fetch(window.ChillVisa.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({amount: amount})
            });
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.client_secret) {
                    throw new Error(data.message || 'Visa could not start.');
                }
                return stripe.confirmCardPayment(data.client_secret, {payment_method: {card: card}});
            });
        }).then(function (result) {
            if (result.error) throw new Error(result.error.message);
            if (!result.paymentIntent || result.paymentIntent.status !== 'succeeded') {
                throw new Error('The Visa payment was not completed.');
            }
            return result.paymentIntent.id;
        }).catch(function (error) {
            showError(box, error.message || 'Visa was not charged.');
            throw error;
        });
    };

    document.addEventListener('change', function (event) {
        var target = event.target;
        if (!target || target.name !== 'paid_by_id_select') return;
        var box = boxFor(target.form || document);
        if (box) box.hidden = String(target.value) !== '12';
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.querySelector) return;
        var paid = form.querySelector('[name="paid_by_id"]');
        var select = form.querySelector('[name="paid_by_id_select"]');
        var id = paid && paid.value ? String(paid.value) : (select ? String(select.value) : '');
        if (id !== '12') return;
        var intent = form.querySelector('[name="stripe_payment_intent"]');
        if (intent && intent.value) return;
        event.preventDefault();
        event.stopPropagation();
        var amountField = form.querySelector('[name="amount"]') || form.querySelector('[name="paid_amount"]');
        var amount = amountField ? amountField.value : 0;
        window.ChillVisa.charge(form, amount).then(function (paymentIntent) {
            if (!intent) {
                intent = document.createElement('input');
                intent.type = 'hidden';
                intent.name = 'stripe_payment_intent';
                form.appendChild(intent);
            }
            intent.value = paymentIntent;
            if (paid) paid.value = '12';
            form.submit();
        }).catch(function () {});
    }, true);
})();
