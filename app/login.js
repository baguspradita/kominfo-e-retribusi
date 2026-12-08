/**
 * login.js
 * Script login ringan tanpa dependency jQuery.
 */
(function() {
    window.addEventListener('DOMContentLoaded', function() {
        var form = getId('login-form');
        var btnLogin = getId('btn-login');
        var msgLogin = getId('msg-login');

        btnLogin.onclick = function(event) {
            event.preventDefault();
            var data = serializeForm(form);

            ajax('loginout.php', function(result) {
                var res;
                try {
                    res = JSON.parse(result);
                } catch (e) {
                    console.error('Invalid login response:', result);
                    msgLogin.innerHTML = 'Response login tidak valid. Cek console browser.';
                    fadeIn(msgLogin);
                    return;
                }

                if (res.success) {
                    msgLogin.style.display = 'none';
                    window.location = 'main.php';
                    return;
                }

                msgLogin.innerHTML = res.msg;
                refreshCaptcha(res);
                fadeIn(msgLogin);
                if (window.grecaptcha) {
                    window.grecaptcha.reset();
                }
            }, data);
        };
    });

    function getId(id) {
        return document.getElementById(id);
    }

    function serializeForm(form) {
        var pairs = [];
        for (var i = 0; i < form.elements.length; i++) {
            var field = form.elements[i];
            if (!field.name || field.disabled) {
                continue;
            }
            if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) {
                continue;
            }
            pairs.push(encodeURIComponent(field.name) + '=' + encodeURIComponent(field.value));
        }
        return pairs.join('&');
    }


    function refreshCaptcha(res) {
        var captchaHtml = getId('local-captcha-html');
        if (captchaHtml && res.captcha_html) {
            captchaHtml.innerHTML = res.captcha_html;
        }

        var captchaInput = getId('captcha-input');
        if (captchaInput) {
            captchaInput.value = '';
        }
    }
    function ajax(url, callback) {
        this.bindFunction = function(fn, scope) {
            return function() {
                return fn.apply(scope, [scope]);
            };
        };
        this.stateChange = function() {
            if (this.request.readyState === 4) {
                this.callbackFunction(this.request.responseText);
            }
        };
        this.getRequest = function() {
            if (window.XMLHttpRequest) {
                return new XMLHttpRequest();
            }
            if (window.ActiveXObject) {
                return new ActiveXObject('Microsoft.XMLHTTP');
            }
            return false;
        };
        this.postBody = arguments[2] || '';
        this.callbackFunction = callback;
        this.request = this.getRequest();
        if (this.request) {
            var req = this.request;
            req.onreadystatechange = this.bindFunction(this.stateChange, this);
            req.open('POST', url, true);
            req.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            req.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
            req.send(this.postBody);
        }
    }

    function fadeIn(el, display) {
        if (el.classList.contains('is-hidden')) {
            el.classList.remove('is-hidden');
        }
        el.style.opacity = 0;
        el.style.display = display || 'block';

        (function fade() {
            var val = parseFloat(el.style.opacity);
            if (!((val += 0.1) > 1)) {
                el.style.opacity = val;
                requestAnimationFrame(fade);
            }
        })();
    }
}());

//# sourceURL=app/login.js
