(() => {
  'use strict';
  const menu = document.getElementById('menu-toggle');
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.querySelector('.nav-backdrop');
  const mobileNavigation = window.matchMedia('(max-width: 850px)');
  // Keep the navigation list where the user left it when a sidebar link
  // loads the next CRM page. This avoids jumping back to the first item.
  const sidebarScrollKey = 'crm.sidebar.scroll-top';
  if (sidebar) {
    try {
      // The inner nav, rather than the sidebar shell, owns the desktop
      // scrollbar. Persist that exact position so opening a selected item
      // does not make the sidebar jump to a different menu item.
      const navigation = sidebar.querySelector('nav');
      const scrollTarget = navigation || sidebar;
      const savedSidebarTop = Number(sessionStorage.getItem(sidebarScrollKey));
      if (Number.isFinite(savedSidebarTop) && savedSidebarTop > 0) {
        requestAnimationFrame(() => { scrollTarget.scrollTop = savedSidebarTop; });
      }
      scrollTarget.addEventListener('scroll', () => sessionStorage.setItem(sidebarScrollKey, String(scrollTarget.scrollTop)), { passive: true });
      sidebar.addEventListener('click', event => {
        if (event.target.closest('a[href]')) sessionStorage.setItem(sidebarScrollKey, String(scrollTarget.scrollTop));
      });
    } catch (_) {
      // Storage can be unavailable in restrictive browser modes.
    }
  }
  const setNavigation = expanded => {
    menu?.setAttribute('aria-expanded', String(expanded));
    document.body.classList.toggle('nav-open', expanded);
    if (backdrop) backdrop.hidden = !expanded;
    if (sidebar) sidebar.inert = mobileNavigation.matches && !expanded;
  };
  const closeNavigation = () => { setNavigation(false); menu?.focus(); };
  document.querySelector('.sidebar-close')?.addEventListener('click', closeNavigation);
  backdrop?.addEventListener('click', closeNavigation);
  mobileNavigation.addEventListener('change', () => setNavigation(false));
  setNavigation(false);
  const accountControl = document.querySelector('[data-dashboard-account-control]');
  if (accountControl) {
    const accountTrigger = accountControl.querySelector('summary');
    document.addEventListener('click', event => {
      if (accountControl.open && !accountControl.contains(event.target)) accountControl.open = false;
    });
    document.addEventListener('keydown', event => {
      if (event.key !== 'Escape' || !accountControl.open) return;
      accountControl.open = false;
      accountTrigger?.focus();
    });
  }
  menu?.addEventListener('click', () => {
    const expanded = menu.getAttribute('aria-expanded') === 'true';
    setNavigation(!expanded);
    if (!expanded) sidebar?.querySelector('.sidebar-close')?.focus();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && document.body.classList.contains('nav-open')) closeNavigation();
    if (event.key === 'Tab' && mobileNavigation.matches && document.body.classList.contains('nav-open')) {
      const links = Array.from(sidebar.querySelectorAll('a, button')).filter(element => element.getClientRects().length);
      const first = links[0], last = links[links.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }
  });
  const dialog = document.getElementById('delete-dialog');
  let pendingForm = null;
  document.querySelectorAll('[data-delete-trigger]').forEach(button => { button.disabled = false; });
  document.addEventListener('submit', event => {
      const form = event.target;
      if (!form.matches('[data-delete-form]')) return;
      event.preventDefault();
      pendingForm = form;
      document.getElementById('delete-description').textContent = form.dataset.description;
      dialog.showModal();
  });
  document.getElementById('cancel-delete')?.addEventListener('click', () => dialog.close());
  dialog?.addEventListener('close', () => { pendingForm = null; });
  document.getElementById('confirm-delete')?.addEventListener('click', event => {
    if (!pendingForm) return;
    event.currentTarget.disabled = true;
    event.currentTarget.textContent = event.currentTarget.dataset.busyLabel || 'Deleting…';
    HTMLFormElement.prototype.submit.call(pendingForm);
  });
  document.querySelectorAll('[data-searchable-select]').forEach(wrapper => {
    const select = wrapper.querySelector('select');
    const inlineSearch = wrapper.hasAttribute('data-inline-search');
    const trigger = document.createElement(inlineSearch ? 'input' : 'button');
    if (inlineSearch) {
      trigger.type = 'search';
      trigger.autocomplete = 'off';
      trigger.placeholder = select.options[0]?.textContent || 'Search transporters';
      trigger.className = 'select-trigger select-inline-search';
    } else {
      trigger.type = 'button';
      trigger.className = 'select-trigger';
    }
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    const popup = document.createElement('div');
    popup.className = 'select-popup';
    popup.hidden = true;
    const search = inlineSearch ? trigger : document.createElement('input');
    if (!inlineSearch) {
      search.type = 'search';
      search.placeholder = 'Search transporters…';
      search.autocomplete = 'off';
    }
    search.setAttribute('aria-label', 'Search ' + select.getAttribute('aria-label').toLowerCase());
    search.setAttribute('role', 'combobox');
    search.setAttribute('aria-autocomplete', 'list');
    search.setAttribute('aria-expanded', 'false');
    const list = document.createElement('div');
    list.id = select.id + '-options';
    list.className = 'select-options';
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', select.getAttribute('aria-label'));
    search.setAttribute('aria-controls', list.id);
    trigger.setAttribute('aria-controls', list.id);
    const status = document.createElement('p');
    status.className = 'select-status';
    status.setAttribute('role', 'status');
    if (inlineSearch) popup.append(list, status);
    else popup.append(search, list, status);
    wrapper.append(trigger, popup);
    select.classList.add('sr-only');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    let active = -1;
    let buttons = [];
    const update = () => {
      const label = select.selectedOptions[0]?.textContent || 'Select transporter';
      if (inlineSearch) trigger.value = select.value ? label : '';
      else trigger.textContent = label + ' ▾';
      trigger.setAttribute('aria-label', select.getAttribute('aria-label') + ': ' + label);
    };
    const close = (focus = false) => {
      popup.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
      search.setAttribute('aria-expanded', 'false');
      search.removeAttribute('aria-activedescendant');
      if (focus) trigger.focus();
    };
    const choose = value => {
      select.value = value;
      select.dispatchEvent(new Event('change', { bubbles: true }));
      update();
      close(true);
    };
    const render = () => {
      list.replaceChildren();
      active = -1;
      search.removeAttribute('aria-activedescendant');
      const term = search.value.trim().toLocaleLowerCase();
      const options = Array.from(select.options).filter(option =>
        (!select.required || option.value !== '') && option.textContent.toLocaleLowerCase().includes(term));
      buttons = options.map((option, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.tabIndex = -1;
        button.id = list.id + '-' + index;
        button.textContent = option.textContent;
        button.setAttribute('role', 'option');
        button.setAttribute('aria-selected', String(select.value === option.value));
        button.addEventListener('click', () => choose(option.value));
        list.append(button);
        return button;
      });
      status.textContent = buttons.length ? '' : 'No matching transporters. Add a name on the Transporters page.';
    };
    let loadVersion = 0;
    const open = async () => {
      popup.hidden = false;
      trigger.setAttribute('aria-expanded', 'true');
      search.setAttribute('aria-expanded', 'true');
      if (!inlineSearch) search.value = '';
      else if (search.value === (select.selectedOptions[0]?.textContent || '')) search.value = '';
      render();
      if (!inlineSearch) search.focus();
      const version = ++loadVersion;
      try {
        const response = await fetch(wrapper.dataset.optionsUrl, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Could not load transporters');
        const names = await response.json();
        if (version !== loadVersion || !Array.isArray(names)) return;
        const value = select.value;
        const placeholder = select.options[0].textContent;
        select.replaceChildren(new Option(placeholder, ''));
        names.forEach(name => select.add(new Option(name, name)));
        select.value = value;
        if (select.selectedIndex < 0) select.selectedIndex = 0;
        const searchTerm = search.value;
        update();
        if (inlineSearch && searchTerm) search.value = searchTerm;
        if (!popup.hidden) render();
      } catch {
        if (!popup.hidden) status.textContent = 'Could not refresh names. Showing previously loaded transporters.';
        window.crmToast?.('Could not refresh transporter names. Showing previously loaded transporters. Try opening the list again.', 'warning');
      }
    };
    if (inlineSearch) {
      trigger.addEventListener('focus', () => { if (popup.hidden) open(); });
      trigger.addEventListener('input', () => { if (popup.hidden) open(); else render(); });
    } else {
      trigger.addEventListener('click', () => popup.hidden ? open() : close());
      trigger.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown') { event.preventDefault(); open(); }
      });
    }
    search.addEventListener('input', render);
    search.addEventListener('keydown', event => {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (!buttons.length) return;
        active = (active + (event.key === 'ArrowDown' ? 1 : -1) + buttons.length) % buttons.length;
        buttons.forEach((button, index) => button.classList.toggle('option-active', index === active));
        search.setAttribute('aria-activedescendant', buttons[active].id);
        buttons[active].scrollIntoView({ block: 'nearest' });
      }
      if (event.key === 'Enter') {
        event.preventDefault();
        if (buttons.length) buttons[active < 0 ? 0 : active].click();
      }
    });
    wrapper.addEventListener('keydown', event => {
      if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); close(true); }
    });
    wrapper.addEventListener('focusout', event => { if (!wrapper.contains(event.relatedTarget)) close(); });
    document.addEventListener('click', event => { if (!wrapper.contains(event.target)) close(); });
    select.addEventListener('invalid', event => { event.preventDefault(); open(); });
    select.addEventListener('change', update);
    select.labels.forEach(label => label.addEventListener('click', event => { event.preventDefault(); open(); }));
    update();
  });
  document.querySelectorAll('[data-save-form]').forEach(form => {
    form.addEventListener('submit', () => {
      const button = form.querySelector('[data-submit]');
      button.disabled = true;
      button.querySelector('span').textContent = 'Saving…';
    });
  });
  const reorderNavigation = document.querySelector('[data-sidebar-reorder-url]');
  if (reorderNavigation) {
    let dragged = null;
    let dragAllowed = false;
    const containers = [reorderNavigation, ...reorderNavigation.querySelectorAll('.sidebar-group-items')];
    reorderNavigation.querySelectorAll('[data-sidebar-key]').forEach(item => {
      // The visual reorder button is intentionally hidden. Administrators can
      // still drag any sidebar item directly, so the saved shared order works
      // without adding clutter beside every navigation item.
      item.addEventListener('pointerdown', () => { dragAllowed = true; });
      item.addEventListener('dragstart', event => {
        if (!dragAllowed) { event.preventDefault(); return; }
        dragged = item;
        item.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', item.dataset.sidebarKey);
      });
      item.addEventListener('dragend', async () => {
        dragAllowed = false;
        item.classList.remove('is-dragging');
        if (!dragged) return;
        dragged = null;
        const order = Array.from(reorderNavigation.querySelectorAll('[data-sidebar-key]'), element => element.dataset.sidebarKey);
        reorderNavigation.classList.add('is-saving-order');
        try {
          const response = await fetch(reorderNavigation.dataset.sidebarReorderUrl, {
            method: 'POST', credentials: 'same-origin',
            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
            body: JSON.stringify({order})
          });
          if (!response.ok) throw new Error('Could not save sidebar order.');
          reorderNavigation.classList.add('order-saved');
          setTimeout(() => reorderNavigation.classList.remove('order-saved'), 900);
        } catch (error) {
          window.alert(error.message + ' The previous order will be restored.');
          window.location.reload();
        } finally {
          reorderNavigation.classList.remove('is-saving-order');
        }
      });
    });
    containers.forEach(container => container.addEventListener('dragover', event => {
      if (!dragged || dragged.parentElement !== container) return;
      event.preventDefault();
      const target = event.target.closest('[data-sidebar-key]');
      if (!target || target === dragged || target.parentElement !== container) return;
      const box = target.getBoundingClientRect();
      container.insertBefore(dragged, event.clientY > box.top + box.height / 2 ? target.nextSibling : target);
    }));
    document.addEventListener('pointerup', () => { dragAllowed = false; });
  }
  window.addEventListener('pageshow', event => {
    const activeCall = document.querySelector('[data-lead-call-dialog][open], [data-lead-call-dialog][data-call-active="1"]');
    if (event.persisted && !activeCall) window.location.reload();
  });
  document.querySelectorAll('[data-auto-global-search]').forEach(form => {
    const input = form.querySelector('input[type="search"]');
    if (!input) return;
    let timer = null;
    input.addEventListener('input', () => {
      window.clearTimeout(timer);
      const term = input.value.trim();
      if (!term) return;
      timer = window.setTimeout(() => form.requestSubmit(), 350);
    });
  });

  // Consistent CRM back navigation: Esc or a right mouse click returns to
  // the immediately previous page instead of opening the browser menu.
  const goToPreviousPage = event => {
    if (event.type === 'keydown' && (event.key !== 'Escape' || event.repeat)) return;
    if (event.type === 'keydown') {
      event.preventDefault();
      const openDialog = document.querySelector('dialog[open]');
      if (openDialog) {
        openDialog.close();
        return;
      }
    }
    if (event.type === 'contextmenu') event.preventDefault();
    const openDropdowns = [...document.querySelectorAll('details[open]')];
    if (openDropdowns.length) {
      openDropdowns.forEach(dropdown => dropdown.removeAttribute('open'));
      return;
    }
    if (window.history.length > 1) window.history.back();
  };
  // Capture Esc before dialogs or component handlers consume it.
  window.addEventListener('keydown', goToPreviousPage, true);
  document.addEventListener('contextmenu', goToPreviousPage);
})();

