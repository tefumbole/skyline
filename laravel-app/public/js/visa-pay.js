(function () {
    var stripe = null;
    var card = null;
    var expiry = null;
    var cvc = null;
    var mounted = null;
    var style = {
        base: {fontSize: '16px', color: '#0c1830', '::placeholder': {color: '#8aa0b8'}},
        invalid: {color: '#9b1c1c'}
    };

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
        var numberMount = box.querySelector('[data-visa-number]');
        var mount = numberMount || box.querySelector('[data-visa-element]');
        if (!mount) return Promise.reject(new Error('The Visa card field is missing.'));
        if (mounted !== mount) {
            var elements = stripe.elements();
            if (numberMount) {
                card = elements.create('cardNumber', {style: style, showIcon: true, placeholder: 'Card number'});
                expiry = elements.create('cardExpiry', {style: style});
                cvc = elements.create('cardCvc', {style: style, placeholder: 'CVV'});
                card.mount(numberMount);
                expiry.mount(box.querySelector('[data-visa-expiry]'));
                cvc.mount(box.querySelector('[data-visa-cvc]'));
            } else {
                card = elements.create('card', {style: style, hidePostalCode: true});
                card.mount(mount);
            }
            card.on('change', function (event) {
                showError(box, event.error ? event.error.message : '');
            });
            mounted = mount;
        }
        mountApple(box, function () { return amountOn(box); }, function (intentId) {
            submitPaid(box, intentId);
        });
        return Promise.resolve();
    }

    function amountOn(box) {
        var form = box && box.closest ? box.closest('form') : null;
        var field = form ? (form.querySelector('[name="amount"]') || form.querySelector('[name="paid_amount"]')) : null;
        var francs = field ? parseInt(field.value, 10) : 0;
        if (!francs || francs < 100) francs = 100;
        return francs;
    }

    function submitPaid(box, intentId) {
        var form = box && box.closest ? box.closest('form') : null;
        if (!form || !intentId) return;
        var intent = form.querySelector('[name="stripe_payment_intent"]');
        if (!intent) {
            intent = document.createElement('input');
            intent.type = 'hidden';
            intent.name = 'stripe_payment_intent';
            form.appendChild(intent);
        }
        intent.value = intentId;
        var paid = form.querySelector('[name="paid_by_id"]');
        if (paid) paid.value = '12';
        var select = form.querySelector('[name="paid_by_id_select"]');
        if (select) select.value = '12';
        form.submit();
    }

    function mountApple(box, amountFn, done) {
        var slot = box ? box.querySelector('[data-visa-apple]') : null;
        if (!slot || slot.getAttribute('data-apple-set') === '1') return;
        var cfg = window.ChillVisa || {};
        if (!cfg.key || !window.Stripe) return;
        if (!stripe) stripe = window.Stripe(cfg.key);
        var buttonHost = slot.querySelector('[data-visa-apple-button]');
        if (!buttonHost) return;
        slot.setAttribute('data-apple-set', '1');
        var request = stripe.paymentRequest({
            country: cfg.country || 'US',
            currency: 'xaf',
            total: {label: 'Chill on the Hill', amount: amountFn()},
            requestPayerName: true
        });
        function sync() {
            var francs = amountFn();
            if (!francs || francs < 100) francs = 100;
            try { request.update({total: {label: 'Chill on the Hill', amount: francs}}); } catch (error) {}
        }
        var form = box.closest ? box.closest('form') : null;
        if (form) form.addEventListener('input', sync);
        document.addEventListener('click', function () { setTimeout(sync, 0); });
        request.canMakePayment().then(function (result) {
            if (!result) {
                slot.hidden = true;
                return;
            }
            var title = slot.querySelector('[data-visa-wallet-label]');
            if (title) title.textContent = result.applePay ? 'APPLE PAY' : 'GOOGLE PAY';
            var button = stripe.elements().create('paymentRequestButton', {
                paymentRequest: request,
                style: {paymentRequestButton: {type: 'default', theme: 'dark', height: '44px'}}
            });
            slot.hidden = false;
            button.mount(buttonHost);
        }).catch(function () { slot.hidden = true; });
        request.on('paymentmethod', function (event) {
            var tokenInput = document.querySelector('input[name="_token"]');
            var token = tokenInput ? tokenInput.value : '';
            fetch(cfg.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({amount: amountFn()})
            }).then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok || !data.client_secret) {
                        throw new Error(data.message || 'Apple Pay could not start.');
                    }
                    return stripe.confirmCardPayment(data.client_secret, {
                        payment_method: event.paymentMethod.id
                    }, {handleActions: false});
                });
            }).then(function (result) {
                if (result.error) {
                    event.complete('fail');
                    throw new Error(result.error.message);
                }
                event.complete('success');
                if (result.paymentIntent && result.paymentIntent.status === 'requires_action') {
                    return stripe.confirmCardPayment(result.paymentIntent.client_secret);
                }
                return result;
            }).then(function (result) {
                if (!result || !result.paymentIntent || result.paymentIntent.status !== 'succeeded') {
                    throw new Error('Apple Pay was not completed.');
                }
                done(result.paymentIntent.id);
            }).catch(function (error) {
                try { event.complete('fail'); } catch (ignore) {}
                showError(box, error.message || 'Apple Pay was not completed.');
            });
        });
    }

    window.ChillVisa = window.ChillVisa || {};
    window.ChillVisa.mountApple = mountApple;

    function cardDetails(box) {
        var nameInput = box.querySelector('[data-visa-name]');
        var name = nameInput ? nameInput.value.replace(/^\s+|\s+$/g, '') : '';
        var details = {card: card};
        if (name) details.billing_details = {name: name};
        return details;
    }

    function watch(box) {
        if (!box || box.getAttribute('data-visa-watched')) return;
        box.setAttribute('data-visa-watched', '1');
        if (window.MutationObserver) {
            new MutationObserver(function () {
                if (!box.hidden) ensure(box).catch(function () {});
            }).observe(box, {attributes: true, attributeFilter: ['hidden']});
        }
        if (!box.hidden) ensure(box).catch(function () {});
    }

    function scan() {
        var boxes = document.querySelectorAll('[data-visa-box]');
        for (var i = 0; i < boxes.length; i++) {
            watch(boxes[i]);
            if (!boxes[i].hidden) ensure(boxes[i]).catch(function () {});
        }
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
                return stripe.confirmCardPayment(data.client_secret, {payment_method: cardDetails(box)});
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

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scan);
    } else {
        scan();
    }
    document.addEventListener('click', function () { setTimeout(scan, 0); });
})();
