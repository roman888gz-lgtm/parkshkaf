document.addEventListener('DOMContentLoaded', () => {

  /* Header scroll shadow */
  const header = document.querySelector('header');
  if (header) {
    const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 10);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* Mobile burger menu */
  const burger = document.getElementById('burger');
  const mobileMenu = document.getElementById('mobile-menu');
  if (burger && mobileMenu) {
    burger.addEventListener('click', () => {
      const isOpen = !mobileMenu.classList.contains('hidden');
      mobileMenu.classList.toggle('hidden');
      burger.setAttribute('aria-expanded', String(!isOpen));
      burger.querySelector('.icon-open').classList.toggle('hidden', !isOpen);
      burger.querySelector('.icon-close').classList.toggle('hidden', isOpen);
    });
    document.addEventListener('click', e => {
      if (!burger.contains(e.target) && !mobileMenu.contains(e.target)) {
        mobileMenu.classList.add('hidden');
        burger.querySelector('.icon-open').classList.remove('hidden');
        burger.querySelector('.icon-close').classList.add('hidden');
      }
    });
  }

  /* Active nav link */
  const page = window.location.pathname.split('/').pop() || 'index.html';
  document.querySelectorAll('[data-nav]').forEach(link => {
    if (link.dataset.nav === page) {
      link.classList.add('!text-[#1a1f29]', 'font-semibold');
    }
  });

  /* Quiz calculator */
  document.querySelectorAll('[data-quiz]').forEach(quiz => {
    const steps = quiz.querySelectorAll('[data-step]');
    const total = steps.length;
    const bar = quiz.querySelector('[data-quiz-bar]');
    const stepLabel = quiz.querySelector('[data-quiz-step-label]');
    const progLabel = quiz.querySelector('[data-quiz-progress-label]');
    const backBtn = quiz.querySelector('[data-quiz-back]');
    const answersField = quiz.querySelector('[data-quiz-answers]');
    let cur = 0;
    const answers = [];
    const render = () => {
      steps.forEach((s, i) => { s.hidden = (i !== cur); });
      const pct = Math.round((cur / (total - 1)) * 100);
      if (bar) bar.style.width = pct + '%';
      if (stepLabel) stepLabel.textContent = 'Вопрос ' + (cur + 1) + ' из ' + total;
      if (progLabel) progLabel.textContent = pct + '%';
      if (backBtn) backBtn.classList.toggle('hidden', cur === 0);
      if (answersField) answersField.value = answers.join(' / ');
    };
    quiz.querySelectorAll('.quiz-opt').forEach(opt => {
      opt.addEventListener('click', () => {
        const step = opt.closest('[data-step]');
        step.querySelectorAll('.quiz-opt').forEach(o => o.classList.remove('sel'));
        opt.classList.add('sel');
        answers[cur] = opt.dataset.val;
        if (cur < total - 1) { setTimeout(() => { cur++; render(); }, 180); }
      });
    });
    if (backBtn) backBtn.addEventListener('click', () => { if (cur > 0) { cur--; render(); } });
    render();
  });

  /* Form submit handler: requests are delivered by the site's PHP endpoint. */
  const assignFieldNames = form => {
    form.querySelectorAll('input, textarea, select').forEach(field => {
      if (field.name || field.type === 'submit' || field.type === 'button') return;
      if (field.matches('[data-quiz-answers]')) field.name = 'quiz_answers';
      else if (field.matches('[data-model-field]')) field.name = 'model';
      else if (field.type === 'tel') field.name = 'phone';
      else if (field.type === 'checkbox') field.name = 'consent';
      else if (field.tagName === 'TEXTAREA') field.name = 'message';
      else field.name = 'name';
    });
  };

  const showFormError = (form, message) => {
    let error = form.querySelector('[data-error]');
    if (!error) {
      error = document.createElement('p');
      error.dataset.error = '';
      error.className = 'text-center py-3 text-red-600 text-sm bg-red-50 rounded-lg border border-red-200';
      form.appendChild(error);
    }
    error.textContent = message;
    error.classList.remove('hidden');
  };

  document.querySelectorAll('form[data-form]').forEach(form => {
    // Honeypot: скрытое поле, которое заполняют только боты.
    if (!form.querySelector('input[name="company"]')) {
      const hp = document.createElement('input');
      hp.type = 'text';
      hp.name = 'company';
      hp.tabIndex = -1;
      hp.autocomplete = 'off';
      hp.setAttribute('aria-hidden', 'true');
      hp.style.cssText = 'position:absolute;left:-9999px;width:1px;height:1px;opacity:0;pointer-events:none';
      form.appendChild(hp);
    }
    assignFieldNames(form);
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const consent = form.querySelector('[data-consent]');
      if (consent && !consent.checked) {
        consent.focus();
        const row = consent.closest('.consent-row');
        if (row) { row.style.outline = '1px solid #FF6A1A'; row.style.borderRadius = '6px'; }
        return;
      }
      const success = form.querySelector('[data-success]');
      const btn = form.querySelector('button[type="submit"]');
      const originalButtonText = btn ? btn.textContent : '';
      const error = form.querySelector('[data-error]');
      if (error) error.classList.add('hidden');
      if (btn) { btn.disabled = true; btn.textContent = 'Отправка...'; }

      try {
        const data = new FormData(form);
        data.set('consent', consent && consent.checked ? 'yes' : '');
        data.set('consent_version', '2026-07-15');
        data.set('privacy_version', '2026-07-15');
        data.set('form-name', form.getAttribute('name'));
        data.set('page_url', window.location.href);
        const response = await fetch(form.dataset.endpoint || 'send.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams(data).toString()
        });

        if (!response.ok) throw new Error('Form submission failed');
        form.querySelectorAll('input,textarea').forEach(el => { el.disabled = true; });
        if (success) success.classList.remove('hidden');
        if (btn) btn.classList.add('hidden');
        // Отдельная страница «спасибо» — URL-цель для Метрики и понятный финал для клиента.
        if (window.location.pathname !== '/thanks.html') {
          window.setTimeout(function () { window.location.assign('/thanks.html'); }, 400);
        }
      } catch (error) {
        if (btn) { btn.disabled = false; btn.textContent = originalButtonText; }
        showFormError(form, 'Не удалось отправить заявку. Позвоните нам по телефону +7 (499) 964-56-69.');
      }
    });
  });

  /* Cookie consent banner */
  (function cookieBanner(){
    var KEY = 'parkshkaf_cookie_consent';
    var saved = null;
    try { saved = localStorage.getItem(KEY); } catch (e) {}
    if (saved === 'accepted' || saved === 'declined') return;
    var bn = document.createElement('div');
    bn.id = 'cookie-banner';
    bn.innerHTML =
      '<div class="cb-inner">' +
        '<p>Мы используем файлы cookie для корректной работы сайта. Подробнее — в ' +
        '<a href="cookie.html" target="_blank">Политике cookie</a> и ' +
        '<a href="privacy.html" target="_blank">Политике обработки ПДн</a>. ' +
        'Вы можете принять или отклонить необязательные cookie.</p>' +
        '<div class="cb-actions">' +
          '<button type="button" class="cb-decline" data-cb="declined">Отклонить</button>' +
          '<button type="button" class="cb-accept" data-cb="accepted">Принять</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(bn);
    bn.querySelectorAll('[data-cb]').forEach(function(btn){
      btn.addEventListener('click', function(){
        try { localStorage.setItem(KEY, btn.getAttribute('data-cb')); } catch (e) {}
        bn.classList.add('hidden');
      });
    });
  })();

  /* Local scroll animations. No third-party animation library is loaded. */
  const noMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const setFinalCounter = el => {
    el.textContent = (parseFloat(el.dataset.count) || 0).toLocaleString('ru-RU') + (el.dataset.suffix || '');
  };
  const reveal = el => {
    el.style.transition = 'opacity .55s cubic-bezier(.25,.1,.25,1), transform .55s cubic-bezier(.25,.1,.25,1)';
    requestAnimationFrame(() => { el.style.opacity = '1'; el.style.transform = 'none'; });
  };
  const showWithoutMotion = () => {
    document.querySelectorAll('.fade-up, .fade-in, .fade-left, .fade-right, .zoom-in').forEach(el => {
      el.style.opacity = '1'; el.style.transform = 'none';
    });
    document.querySelectorAll('[data-roller]').forEach(r => r.classList.add('open'));
    document.querySelectorAll('[data-count]').forEach(setFinalCounter);
  };

  if (noMotion || !('IntersectionObserver' in window)) {
    showWithoutMotion();
    return;
  }

  const observeOnce = (elements, callback, rootMargin = '0px 0px -60px 0px') => {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        callback(entry.target);
        observer.unobserve(entry.target);
      });
    }, { rootMargin });
    elements.forEach(el => observer.observe(el));
  };

  observeOnce([...document.querySelectorAll('.fade-up:not(.stagger-child), .fade-in, .fade-left, .fade-right, .zoom-in')], reveal);
  observeOnce([...document.querySelectorAll('.stagger-parent')], parent => {
    parent.querySelectorAll('.stagger-child').forEach((child, index) => {
      window.setTimeout(() => reveal(child), index * 80);
    });
  }, '0px 0px -40px 0px');
  observeOnce([...document.querySelectorAll('[data-roller]')], roller => {
    window.setTimeout(() => roller.classList.add('open'), 450);
  }, '0px 0px -80px 0px');
  observeOnce([...document.querySelectorAll('[data-count]')], el => {
    const target = parseFloat(el.dataset.count) || 0;
    const suffix = el.dataset.suffix || '';
    const started = performance.now();
    const duration = 1400;
    const tick = now => {
      const progress = Math.min((now - started) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.round(target * eased).toLocaleString('ru-RU') + suffix;
      if (progress < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  }, '0px 0px -40px 0px');

});
