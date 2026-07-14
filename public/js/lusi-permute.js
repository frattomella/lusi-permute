(function () {
  'use strict';

  const cfg = window.lusiPermuteConfig || {};
  const $all = (root, selector) => Array.from(root.querySelectorAll(selector));

  class LusiPermuteWizard {
    constructor(root) {
      this.root = root;
      this.form = root.querySelector('[data-lp-form]');
      this.intro = root.querySelector('[data-lp-intro]');
      this.success = root.querySelector('[data-lp-success]');
      this.steps = $all(root, '[data-lp-step]');
      this.step = 1;
      this.files = [];
      this.storageKey = `${cfg.storageKey || 'lusi_perm_draft_v1'}_${location.pathname}_${root.dataset.vehicleId || 'general'}`;
      this.bind();
      this.restore();
      this.updateConditionals();
    }

    bind() {
      this.root.querySelector('[data-lp-start]').addEventListener('click', () => this.start());
      this.root.querySelector('[data-lp-next]').addEventListener('click', () => this.next());
      this.root.querySelector('[data-lp-back]').addEventListener('click', () => this.go(this.step - 1));
      this.root.querySelector('[data-lp-clear-draft]').addEventListener('click', () => this.clearDraft(true));
      this.form.addEventListener('submit', (event) => this.submit(event));
      this.form.addEventListener('input', (event) => {
        this.clearFieldError(event.target);
        this.updateConditionals();
        this.saveDebounced();
      });
      this.form.addEventListener('change', (event) => {
        this.clearFieldError(event.target);
        this.updateConditionals();
        this.save();
      });
      $all(this.root, '[data-upload-slot] input[type="file"]').forEach((input) => {
        input.addEventListener('change', (event) => this.addFiles(event.target));
      });
      $all(this.root, '.lusi-perm-upload__remove').forEach((button) => {
        button.addEventListener('click', (event) => {
          event.preventDefault();
          this.removeSlot(button.closest('[data-upload-slot]').dataset.uploadSlot);
        });
      });
    }

    start() {
      this.intro.hidden = true;
      this.form.hidden = false;
      this.go(this.step, false);
    }

    next() {
      if (!this.validate(this.step)) return;
      if (this.step < 6) this.go(this.step + 1);
    }

    go(target, focus = true) {
      this.step = Math.min(6, Math.max(1, Number(target)));
      this.steps.forEach((section) => {
        const active = Number(section.dataset.lpStep) === this.step;
        section.hidden = !active;
        section.classList.toggle('is-active', active);
      });
      const percent = Math.round((this.step / 6) * 100);
      this.root.querySelector('[data-lp-progress]').style.width = `${percent}%`;
      this.root.querySelector('.lusi-perm-progress').setAttribute('aria-valuenow', String(this.step));
      this.root.querySelector('[data-lp-step-label]').textContent = `Passaggio ${this.step} di 6`;
      this.root.querySelector('[data-lp-percent]').textContent = `${percent}%`;
      this.root.querySelector('[data-lp-back]').hidden = this.step === 1;
      this.root.querySelector('[data-lp-next]').hidden = this.step === 6;
      this.root.querySelector('[data-lp-submit]').hidden = this.step !== 6;
      if (this.step === 6) this.buildSummary();
      this.save();
      if (focus) {
        const title = this.steps[this.step - 1].querySelector('h2');
        title && title.focus({ preventScroll: true });
        this.root.scrollIntoView({ behavior: this.reducedMotion() ? 'auto' : 'smooth', block: 'start' });
      }
	  this.announce('');
    }

    validate(step) {
      const section = this.steps[step - 1];
      let valid = true;
      const handledRadios = new Set();
      $all(section, '[required]').forEach((field) => {
        if (field.closest('[hidden]')) return;
        if (field.type === 'radio') {
          if (handledRadios.has(field.name)) return;
          handledRadios.add(field.name);
          if (!section.querySelector(`[name="${CSS.escape(field.name)}"]:checked`)) {
            this.setFieldError(field, field.dataset.error || 'Scegli una delle opzioni.');
            valid = false;
          }
          return;
        }
        if (field.type === 'checkbox' ? !field.checked : !field.checkValidity()) {
          this.setFieldError(field, field.dataset.error || 'Completa questo campo.');
          valid = false;
        }
      });
      if (step === 4 && cfg.photoMode === 'required') {
        ['front', 'rear', 'right', 'left'].forEach((slot) => {
          if (!this.files.some((entry) => entry.slot === slot)) valid = false;
        });
        this.root.querySelector('[data-lp-photo-error]').textContent = valid ? '' : 'Aggiungi le quattro foto principali per continuare.';
      }
      if (!valid) {
        const first = section.querySelector('.is-invalid, [aria-invalid="true"]');
        first && first.focus();
        this.announce('Controlla i campi evidenziati.');
      }
      return valid;
    }

    setFieldError(field, message) {
	  const disclosure = field.closest('details');
	  if (disclosure) disclosure.open = true;
      field.classList.add('is-invalid');
      field.setAttribute('aria-invalid', 'true');
      const container = field.closest('.lusi-perm-field, .lusi-perm-check, .lusi-perm-fieldset');
      const error = container && container.querySelector('.lusi-perm-error');
      if (error) error.textContent = message;
    }

    clearFieldError(field) {
      if (!field || !field.matches('input,select,textarea')) return;
      field.classList.remove('is-invalid');
      field.removeAttribute('aria-invalid');
      const container = field.closest('.lusi-perm-field, .lusi-perm-check, .lusi-perm-fieldset');
      const error = container && container.querySelector('.lusi-perm-error');
      if (error) error.textContent = '';
    }

    updateConditionals() {
      $all(this.form, '[data-condition]').forEach((container) => {
        const [name, value] = container.dataset.condition.split(':');
        const selected = this.form.querySelector(`[name="${CSS.escape(name)}"]:checked`);
        container.hidden = !selected || selected.value !== value;
      });
    }

    values() {
      const values = {};
      new FormData(this.form).forEach((value, key) => {
        if (!(value instanceof File)) values[key] = value;
      });
      values.source_page = this.root.dataset.sourcePage || '';
      values.source_url = this.root.dataset.sourceUrl || location.href;
      values.site_location = this.root.dataset.siteLocation || '';
	  values.category = this.root.dataset.category || '';
	  values.notification_recipient = this.root.dataset.recipient || '';
      if (this.root.dataset.vehicleId) values.interested_vehicle_id = this.root.dataset.vehicleId;
      return values;
    }

    saveDebounced() {
      clearTimeout(this.saveTimer);
      this.saveTimer = setTimeout(() => this.save(), 250);
    }

    save() {
      try {
        localStorage.setItem(this.storageKey, JSON.stringify({ step: this.step, values: this.values(), savedAt: Date.now() }));
      } catch (error) {
        // Browsers may disable storage; the form remains fully functional.
      }
    }

    restore() {
      try {
        const draft = JSON.parse(localStorage.getItem(this.storageKey) || 'null');
        if (!draft || !draft.values || Date.now() - draft.savedAt > 7 * 86400000) return;
        Object.entries(draft.values).forEach(([name, value]) => {
          const fields = $all(this.form, `[name="${CSS.escape(name)}"]`);
          fields.forEach((field) => {
            if (field.type === 'radio' || field.type === 'checkbox') field.checked = field.value === String(value);
            else if (field.type !== 'file') field.value = value;
          });
        });
        this.step = Math.min(6, Math.max(1, Number(draft.step || 1)));
        this.root.querySelector('[data-lp-resume]').hidden = false;
      } catch (error) {
        this.clearDraft(false);
      }
    }

    clearDraft(restart) {
      localStorage.removeItem(this.storageKey);
      if (restart) {
        this.form.reset();
        this.files = [];
        this.root.querySelector('[data-lp-resume]').hidden = true;
        this.renderFiles();
        this.go(1);
      }
    }

    async addFiles(input) {
      const slot = input.closest('[data-upload-slot]').dataset.uploadSlot;
      const incoming = Array.from(input.files || []);
      if (!incoming.length) return;
      if (slot !== 'additional') this.files = this.files.filter((entry) => entry.slot !== slot);
      for (const file of incoming) {
        if (this.files.length >= Number(cfg.maxPhotos || 16)) break;
        if (!/^(image\/(jpeg|png|webp|heic|heif)|application\/pdf)$/.test(file.type)) {
          this.root.querySelector('[data-lp-photo-error]').textContent = cfg.invalidFile;
          continue;
        }
        if (file.size > Number(cfg.maxFileBytes || 8388608)) {
          this.root.querySelector('[data-lp-photo-error]').textContent = cfg.fileTooLarge;
          continue;
        }
        const optimized = file.type.startsWith('image/') ? await this.optimize(file) : file;
        this.files.push({ slot, file: optimized, url: URL.createObjectURL(optimized), id: `${Date.now()}-${Math.random()}` });
      }
      input.value = '';
      this.root.querySelector('[data-lp-photo-error]').textContent = '';
      this.renderFiles();
    }

    optimize(file) {
      if (file.size < 1500000 || file.type === 'image/png') return Promise.resolve(file);
      return new Promise((resolve) => {
        const image = new Image();
        const url = URL.createObjectURL(file);
        image.onload = () => {
          URL.revokeObjectURL(url);
          const scale = Math.min(1, 2000 / Math.max(image.naturalWidth, image.naturalHeight));
          const canvas = document.createElement('canvas');
          canvas.width = Math.round(image.naturalWidth * scale);
          canvas.height = Math.round(image.naturalHeight * scale);
          canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
          canvas.toBlob((blob) => {
            resolve(blob ? new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg', lastModified: Date.now() }) : file);
          }, 'image/jpeg', 0.82);
        };
        image.onerror = () => resolve(file);
        image.src = url;
      });
    }

    removeSlot(slot, id) {
      this.files = this.files.filter((entry) => id ? entry.id !== id : entry.slot !== slot);
      this.renderFiles();
    }

    renderFiles() {
      $all(this.root, '[data-upload-slot]:not(.lusi-perm-upload--wide)').forEach((label) => {
        const entry = this.files.find((item) => item.slot === label.dataset.uploadSlot);
        const preview = label.querySelector('.lusi-perm-upload__preview');
        const remove = label.querySelector('.lusi-perm-upload__remove');
        label.classList.toggle('has-file', Boolean(entry));
        if (entry) {
          preview.style.backgroundImage = `url("${entry.url}")`;
          preview.textContent = '✓';
          remove.hidden = false;
        } else {
          preview.style.backgroundImage = '';
          preview.textContent = '＋';
          remove.hidden = true;
        }
      });
      const target = this.root.querySelector('[data-lp-additional-previews]');
      target.innerHTML = '';
      this.files.filter((entry) => entry.slot === 'additional').forEach((entry) => {
        const item = document.createElement('div');
        item.className = 'lusi-perm-mini-preview';
        item.innerHTML = entry.file.type.startsWith('image/') ? `<img src="${entry.url}" alt=""><span>${this.escape(entry.file.name)}</span>` : `<span class="lusi-perm-mini-preview__file">PDF</span><span>${this.escape(entry.file.name)}</span>`;
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', `Elimina ${entry.file.name}`);
        button.textContent = '×';
        button.addEventListener('click', () => this.removeSlot('additional', entry.id));
        item.appendChild(button);
        target.appendChild(item);
      });
    }

    buildSummary() {
      const values = this.values();
      const sections = [
        ['Dati cliente', 1, [['Nome', `${values.name || ''} ${values.surname || ''}`], ['Email', values.email], ['Telefono', values.phone], ['Contatto preferito', values.preferred_contact]]],
        ['Veicolo', 2, [['Veicolo', `${values.brand || ''} ${values.model || ''}`], ['Anno', values.year], ['Chilometri', values.mileage ? `${values.mileage} km` : ''], ['Alimentazione', values.fuel_type], ['Cambio', values.transmission]]],
		['Condizioni', 3, [['Marciante', this.choiceLabel('running', values.running)], ['Carrozzeria', this.choiceLabel('body_condition', values.body_condition)], ['Interni', this.choiceLabel('interior_condition', values.interior_condition)], ['Incidenti', this.choiceLabel('accidents', values.accidents)]]],
        ['Fotografie', 4, [['File selezionati', String(this.files.length)]]],
		['Richiesta commerciale', 5, [['Tipo', this.choiceLabel('request_type', values.request_type)], ['Valore desiderato', values.desired_value ? `€ ${values.desired_value}` : ''], ['Veicolo di interesse', values.interested_vehicle_id]]]
      ];
      const target = this.root.querySelector('[data-lp-summary]');
      target.innerHTML = '';
      sections.forEach(([title, step, rows]) => {
        const details = document.createElement('details');
        details.open = true;
        const summary = document.createElement('summary');
        summary.innerHTML = `<span>${title}</span>`;
        const edit = document.createElement('button');
        edit.type = 'button';
        edit.textContent = 'Modifica';
        edit.addEventListener('click', (event) => { event.preventDefault(); this.go(step); });
        summary.appendChild(edit);
        details.appendChild(summary);
        const list = document.createElement('dl');
        rows.filter((row) => row[1]).forEach(([label, value]) => {
          const dt = document.createElement('dt'); dt.textContent = label;
          const dd = document.createElement('dd'); dd.textContent = value;
          list.append(dt, dd);
        });
        details.appendChild(list);
        target.appendChild(details);
      });
    }

	choiceLabel(name, fallback) {
	  const selected = this.form.querySelector(`[name="${CSS.escape(name)}"]:checked`);
	  const label = selected && selected.closest('label');
	  const text = label && label.querySelector('b');
	  return text ? text.textContent.trim() : fallback;
	}

    async submit(event) {
      event.preventDefault();
      if (!this.validate(6)) return;
      const button = this.root.querySelector('[data-lp-submit]');
      const spinner = button.querySelector('.lusi-perm-spinner');
      const label = button.querySelector('.lusi-perm-btn__label');
      const errorBox = this.root.querySelector('[data-lp-submit-error]');
      button.disabled = true;
      spinner.hidden = false;
      label.textContent = cfg.uploading || 'Invio in corso…';
      errorBox.hidden = true;
      const body = new FormData();
      body.append('action', 'lusi_perm_submit');
      body.append('nonce', cfg.nonce);
      body.append('website', this.form.elements.website.value);
      body.append('form_started', this.form.elements.form_started.value);
      body.append('payload', JSON.stringify(this.values()));
      this.files.forEach((entry) => {
        body.append('photos[]', entry.file, entry.file.name);
        body.append('photo_slots[]', entry.slot);
      });
      try {
		const json = await this.upload(body, (percent) => { label.textContent = `${cfg.uploading || 'Invio in corso…'} ${percent}%`; });
        if (!json.success) throw new Error(json.data && json.data.message ? json.data.message : cfg.genericError);
        this.complete(json.data);
      } catch (error) {
        errorBox.textContent = error.message || cfg.genericError;
        errorBox.hidden = false;
        button.disabled = false;
        spinner.hidden = true;
        label.textContent = 'Invia la richiesta';
        this.announce(errorBox.textContent);
      }
    }

	upload(body, onProgress) {
	  return new Promise((resolve, reject) => {
		const xhr = new XMLHttpRequest();
		xhr.open('POST', cfg.ajaxUrl, true);
		xhr.withCredentials = true;
		xhr.upload.addEventListener('progress', (event) => {
		  if (event.lengthComputable) onProgress(Math.min(99, Math.round((event.loaded / event.total) * 100)));
		});
		xhr.addEventListener('load', () => {
		  try { resolve(JSON.parse(xhr.responseText)); }
		  catch (error) { reject(new Error(cfg.genericError)); }
		});
		xhr.addEventListener('error', () => reject(new Error(cfg.genericError)));
		xhr.send(body);
	  });
	}

    complete(data) {
      this.clearDraft(false);
      this.form.hidden = true;
      this.success.hidden = false;
      this.root.querySelector('[data-lp-success-title]').textContent = cfg.successTitle || 'Richiesta inviata con successo';
      this.root.querySelector('[data-lp-success-text]').textContent = data.message || cfg.successText;
      this.root.querySelector('[data-success-code]').textContent = data.request_code;
      this.root.querySelector('[data-success-date]').textContent = data.date;
      this.root.querySelector('[data-success-vehicle]').textContent = data.vehicle;
	  const contactLabels = { whatsapp: 'WhatsApp', phone: 'Telefono', email: 'Email' };
	  this.root.querySelector('[data-success-contact]').textContent = contactLabels[data.contact] || data.contact;
	  const summaryCopy = this.root.querySelector('[data-success-summary-content]');
	  summaryCopy.innerHTML = this.root.querySelector('[data-lp-summary]').innerHTML;
	  summaryCopy.querySelectorAll('button').forEach((button) => button.remove());
	  const warnings = this.root.querySelector('[data-success-warnings]');
	  if (data.upload_errors && data.upload_errors.length) {
		warnings.textContent = `La richiesta è stata salvata, ma alcuni allegati non sono stati accettati: ${data.upload_errors.join(' ')}`;
		warnings.hidden = false;
	  } else {
		warnings.hidden = true;
	  }
      const whatsapp = this.root.querySelector('[data-success-whatsapp]');
	  if (data.whatsapp_url && cfg.whatsappSuccess) { whatsapp.href = data.whatsapp_url; whatsapp.hidden = false; }
      this.root.querySelector('[data-success-pdf]').href = data.pdf_url;
      this.root.querySelector('[data-success-return]').href = data.return_url || '/';
      if (cfg.confetti && !this.reducedMotion()) this.confetti();
      this.success.querySelector('h2').setAttribute('tabindex', '-1');
      this.success.querySelector('h2').focus();
      this.success.scrollIntoView({ behavior: this.reducedMotion() ? 'auto' : 'smooth', block: 'start' });
    }

    confetti() {
      const layer = document.createElement('div');
      layer.className = 'lusi-perm-confetti';
      for (let i = 0; i < 28; i += 1) {
        const piece = document.createElement('i');
        piece.style.setProperty('--x', `${Math.random() * 100}%`);
        piece.style.setProperty('--delay', `${Math.random() * 0.5}s`);
        piece.style.setProperty('--color', ['#1b5cff', '#12805c', '#f59e0b', '#8b5cf6'][i % 4]);
        layer.appendChild(piece);
      }
      this.success.appendChild(layer);
      setTimeout(() => layer.remove(), 2400);
    }

    announce(message) {
      this.root.querySelector('[data-lp-status]').textContent = message;
    }

    reducedMotion() {
      return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    escape(value) {
      const span = document.createElement('span');
      span.textContent = value;
      return span.innerHTML;
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.lusi-perm-app').forEach((root) => new LusiPermuteWizard(root));
  });
})();
