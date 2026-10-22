(() => {
  'use strict';

  const root = document.querySelector('[data-base]') || document.body;
  const base = root.dataset.base || '';
  const csrf = (document.querySelector('[data-csrf]') || {}).dataset?.csrf || '';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const show = (el, on = true) => el && el.classList.toggle('hidden', !on);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = (n) => Number(n).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  async function ajax(path, params = {}, opts = {}) {
    const qs = new URLSearchParams(params).toString();
    const res = await fetch(`${base}/ajax/${path}${qs ? '?' + qs : ''}`, {
      method: opts.method || 'GET',
      headers: { Accept: 'application/json', 'X-CSRF-Token': csrf, ...(opts.body ? { 'Content-Type': 'application/json' } : {}) },
      body: opts.body ? JSON.stringify(opts.body) : undefined,
      credentials: 'same-origin',
    });
    const json = await res.json().catch(() => ({ ok: false, message: 'Unexpected response' }));
    if (res.status === 401 && json.login) {
      location.href = `${base}/login`;
    }
    return json;
  }

  // ---- shell -----------------------------------------------------------
  const app = $('#app');
  $('#menuBtn')?.addEventListener('click', () => app.classList.toggle('nav-open'));
  $('#scrim')?.addEventListener('click', () => app.classList.remove('nav-open'));

  $$('.flash button').forEach((b) => b.addEventListener('click', () => b.parentElement.remove()));
  setTimeout(() => $$('.flash.success').forEach((f) => f.remove()), 6000);

  $$('[data-toggle-password]').forEach((b) =>
    b.addEventListener('click', () => {
      const input = document.getElementById(b.dataset.togglePassword);
      const hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      b.textContent = hidden ? 'Hide' : 'Show';
    })
  );

  $$('form[data-confirm]').forEach((f) =>
    f.addEventListener('submit', (e) => {
      if (!confirm(f.dataset.confirm)) e.preventDefault();
    })
  );

  $$('input[type=file][data-preview]').forEach((input) =>
    input.addEventListener('change', () => {
      const img = document.getElementById(input.dataset.preview);
      const f = input.files[0];
      if (!img) return;
      if (f && f.type.startsWith('image/')) {
        img.src = URL.createObjectURL(f);
        show(img, true);
      } else {
        show(img, false);
      }
    })
  );

  $$('[data-copy]').forEach((b) =>
    b.addEventListener('click', async () => {
      const text = document.getElementById(b.dataset.copy)?.textContent.trim() || '';
      try { await navigator.clipboard.writeText(text); b.textContent = 'Copied'; } catch { b.textContent = 'Copy failed'; }
      setTimeout(() => (b.textContent = 'Copy'), 1500);
    })
  );

  // ---- redeem form -----------------------------------------------------
  const redeem = $('#redeemForm');
  if (redeem) {
    const toggle = () => {
      const bank = redeem.elements.target.value === 'bank';
      show($('#rXm'), !bank);
      show($('#rBank'), bank);
    };
    $$('input[name=target]', redeem).forEach((r) => r.addEventListener('change', toggle));
    toggle();
    redeem.addEventListener('submit', (e) => {
      const bank = redeem.elements.target.value === 'bank';
      if ((bank && !redeem.elements.bankAccountId.value) || (!bank && !redeem.elements.xmAccount.value.trim())) {
        e.preventDefault();
        alert(bank ? 'Select a bank account.' : 'Enter your XM account number.');
      }
    });
  }

  // ---- onboarding: wait for approval ----------------------------------
  if ($('#pendingCard')) {
    setInterval(async () => {
      const r = await ajax('kyc-status');
      if (r.ok && r.data.approved) location.href = `${base}/dashboard`;
    }, 8000);
  }

  // ---- deposit / withdrawal wizard -------------------------------------
  const wizard = $('#wizard');
  if (wizard) initWizard(wizard);

  function initWizard(form) {
    const kind = form.dataset.kind; // deposit | withdraw
    const isDep = kind === 'deposit';
    const exType = isDep ? 1 : 2;
    const panels = $$('.panel', form);
    const steps = $$('#steps li');
    const prev = $('#prevBtn'), next = $('#nextBtn'), submit = $('#submitBtn');
    const amountEl = $(isDep ? '#payAmount' : '#amount');
    const pmSel = $('#pmSelect'), curSel = $('#curSelect');
    let step = 0;
    const st = { platform: null, options: [], rates: null, limits: { min: null, max: null }, bank: null };

    const err = (i, msg) => {
      const box = $(`[data-error="${i}"]`, form);
      if (!box) return;
      box.textContent = msg || '';
      show(box, !!msg);
    };

    const calc = () => {
      const v = parseFloat(amountEl.value);
      if (!st.rates || !(v > 0)) return null;
      return Math.floor(Math.round((v * st.rates.withdrawalRate) / st.rates.depositRate * 100 * 1e6) / 1e6) / 100;
    };

    const refreshCalc = () => {
      const out = calc();
      const el = $(isDep ? '#creditOut' : '#payoutOut');
      el.textContent = out === null ? '–' : fmt(out);
      const hint = $('#rateHint');
      if (hint) hint.textContent = st.rates ? `Rate used: ${st.rates.withdrawalRate} ÷ ${st.rates.depositRate}` : '';
    };

    const limitText = () => {
      const { min, max } = st.limits;
      if (min == null && max == null) return '';
      return `${isDep ? 'Credited amount' : 'Amount'} must be between ${min ?? 0} and ${max ?? '∞'}.`;
    };

    function go(n) {
      step = n;
      panels.forEach((p, i) => p.classList.toggle('active', i === n));
      steps.forEach((s, i) => { s.classList.toggle('active', i === n); s.classList.toggle('done', i < n); });
      show(prev, n > 0);
      show(next, n < panels.length - 1);
      show(submit, n === panels.length - 1);
      if (n === panels.length - 1) renderSummary();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function pm() { return +form.elements.paymentMethodId.value; }
    function isBankMethod() { return pm() === 100; }

    function validate(n) {
      err(n, '');
      if (n === 0) {
        if (!st.platform) return err(0, 'Select a platform.'), false;
      } else if (n === 1) {
        if (!$('#accountNo').value.trim()) return err(1, 'Enter your account number.'), false;
        if (isDep) {
          if (!pm() || !form.elements.currencyId.value) return err(1, 'Choose a payment method and currency.'), false;
          if (!st.rates) return err(1, 'Rates are not available for this selection.'), false;
        }
        const v = parseFloat(amountEl.value);
        if (!(v > 0)) return err(1, 'Enter a valid amount.'), false;
        const value = isDep ? calc() : v;
        const { min, max } = st.limits;
        if (min != null && value < min) return err(1, `Minimum amount is ${min}.`), false;
        if (max != null && value > max) return err(1, `Maximum amount is ${max}.`), false;
      } else if (n === 2) {
        if (isDep) {
          if (isBankMethod() && !form.elements.companyBankId.value) return err(2, 'Select the bank you paid into.'), false;
        } else {
          if (!pm() || !form.elements.currencyId.value) return err(2, 'Choose a payout method and currency.'), false;
          if (!st.rates) return err(2, 'Rates are not available for this selection.'), false;
          if (isBankMethod() && !form.elements.bankAccountId.value) return err(2, 'Select a bank account.'), false;
          if (!isBankMethod() && !$('#outsideDp').value.trim()) return err(2, 'Enter your account on the payout platform.'), false;
        }
      } else if (n === 3) {
        if (!$('#proof').files.length) return err(3, 'Upload a file to continue.'), false;
      }
      return true;
    }

    function renderSummary() {
      const rows = [['Platform', st.platform.name], ['Account', $('#accountNo').value]];
      const opt = pmSel.selectedOptions[0]?.textContent || '';
      const cur = curSel.selectedOptions[0]?.textContent || '';
      if (isDep) {
        rows.push(['Payment method', `${opt} (${cur})`], ['You pay', fmt(amountEl.value)], ['Credited to account', fmt(calc())]);
        rows.push(['Paid to', isBankMethod() ? st.bank || '' : st.platform.bgl]);
      } else {
        rows.push(['Withdraw amount', fmt(amountEl.value)], ['Payout method', `${opt} (${cur})`], ['You receive', fmt(calc())]);
        rows.push(['Destination', isBankMethod() ? $('#bankSelect').selectedOptions[0]?.textContent : $('#outsideDp').value]);
      }
      rows.push(['File', $('#proof').files[0]?.name || '']);
      $('#summary').innerHTML = rows.map(([k, v]) => `<tr><td class="muted">${esc(k)}</td><td>${esc(v)}</td></tr>`).join('');
    }

    function fillCurrencies() {
      const id = +pmSel.value;
      const list = st.options.filter((o) => o.paymentMethodId === id);
      curSel.innerHTML = '<option value="">Select…</option>' + list.map((o) => `<option value="${o.currencyId}">${esc(o.currencyName)}</option>`).join('');
      curSel.disabled = !id;
      form.elements.paymentMethodId.value = id || '';
      form.elements.currencyId.value = '';
      st.rates = null;
      refreshCalc();
      if (list.length === 1) { curSel.value = list[0].currencyId; curSel.dispatchEvent(new Event('change')); }
      toggleModes();
    }

    async function loadRates() {
      const cur = curSel.value;
      form.elements.currencyId.value = cur || '';
      st.rates = null;
      refreshCalc();
      if (!cur) return;
      const r = await ajax('rates', { platformId: st.platform.id, type: exType, paymentMethodId: pmSel.value, currencyId: cur });
      if (r.ok) st.rates = r.data; else err(isDep ? 1 : 2, r.message || 'No rate available');
      refreshCalc();
    }

    function toggleModes() {
      const bank = isBankMethod();
      const has = !!pm();
      show($('#bankMode'), has && bank);
      show($('#walletMode'), has && !bank);
      if (isDep) {
        $('#bglPlatformName').textContent = st.platform?.name || '';
        $('#bglAccount').textContent = st.platform?.bgl || '';
      }
    }

    async function pickPlatform(btn) {
      $$('[data-platform]', form).forEach((b) => b.classList.toggle('selected', b === btn));
      st.platform = { id: +btn.dataset.id, name: btn.dataset.name, bgl: btn.dataset.bgl || '', account: btn.dataset.account || '' };
      form.elements.platformId.value = st.platform.id;
      const acct = $('#accountNo');
      if (!acct.value) acct.value = st.platform.account;
      $('#accountLabel').textContent = `${st.platform.name} account number`;
      st.rates = null; st.options = [];
      pmSel.innerHTML = '<option value="">Loading…</option>';
      const [pms, lim] = await Promise.all([
        ajax('payment-methods', { platformId: st.platform.id, type: exType }),
        ajax('limits', { platformId: st.platform.id, type: isDep ? 'deposit' : 'withdrawal' }),
      ]);
      st.options = pms.ok ? pms.data : [];
      const seen = new Map();
      st.options.forEach((o) => seen.set(o.paymentMethodId, o.paymentMethodName));
      pmSel.innerHTML = '<option value="">Select…</option>' + [...seen].map(([id, n]) => `<option value="${id}">${esc(n)}</option>`).join('');
      if (!st.options.length) err(0, 'No payment methods are configured for this platform.');
      st.limits = lim.ok ? lim.data : { min: null, max: null };
      $('#limitHint').textContent = limitText();
      fillCurrencies();
    }

    $$('[data-platform]', form).forEach((b) => b.addEventListener('click', () => pickPlatform(b)));
    pmSel.addEventListener('change', fillCurrencies);
    curSel.addEventListener('change', loadRates);
    amountEl.addEventListener('input', refreshCalc);
    $$('[data-bank]', form).forEach((b) =>
      b.addEventListener('click', () => {
        $$('[data-bank]', form).forEach((x) => x.classList.toggle('selected', x === b));
        form.elements.companyBankId.value = b.dataset.bank;
        st.bank = b.dataset.label;
      })
    );
    $('#bankSelect')?.addEventListener('change', (e) => (form.elements.bankAccountId.value = e.target.value));
    $('#copyBgl')?.addEventListener('click', async (e) => {
      try { await navigator.clipboard.writeText($('#bglAccount').textContent); e.target.textContent = 'Copied'; } catch { /* ignore */ }
      setTimeout(() => (e.target.textContent = 'Copy'), 1500);
    });

    next.addEventListener('click', () => { if (validate(step)) go(step + 1); });
    prev.addEventListener('click', () => go(step - 1));
    form.addEventListener('submit', (e) => {
      if (!validate(1) || !validate(2) || !validate(3)) {
        e.preventDefault();
        return;
      }
      submit.disabled = true;
      submit.textContent = 'Submitting…';
    });
    form.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.type !== 'file') { e.preventDefault(); if (step < panels.length - 1) next.click(); } });
  }

  // ---- chat ---------------------------------------------------------------
  const chat = $('#chat');
  if (chat) {
    const me = +chat.dataset.me;
    const log = $('#chatLog');
    let lastId = 0;

    const render = (msgs) => {
      const sorted = [...msgs].sort((a, b) => a.messageId - b.messageId);
      if (sorted.length && sorted[sorted.length - 1].messageId === lastId && log.children.length) return;
      const nearBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 80;
      log.innerHTML = sorted.map((m) => {
        const d = new Date(m.sentAt);
        const when = isNaN(d) ? '' : d.toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        const name = [m.firstName, m.lastName].filter(Boolean).join(' ') || 'Member';
        return `<div class="msg ${m.senderId === me ? 'me' : ''}"><div class="who">${esc(name)}</div><div class="text">${esc(m.message)}</div><div class="when">${esc(when)}</div></div>`;
      }).join('') || '<div class="empty">No messages yet. Say hello!</div>';
      lastId = sorted.length ? sorted[sorted.length - 1].messageId : 0;
      if (nearBottom || !log.dataset.init) { log.scrollTop = log.scrollHeight; log.dataset.init = '1'; }
    };

    const load = async () => {
      const r = await ajax('chat', { offset: 0, limit: 60 });
      if (r.ok) render(Array.isArray(r.data) ? r.data : []);
    };
    load();
    setInterval(() => { if (!document.hidden) load(); }, 5000);

    $('#chatForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const input = $('#chatInput');
      const text = input.value.trim();
      if (!text) return;
      input.value = '';
      const r = await ajax('chat', {}, { method: 'POST', body: { message: text } });
      if (!r.ok) { alert(r.message || 'Message not sent'); input.value = text; return; }
      lastId = 0;
      load();
    });
  }
})();
