/**
 * Build URLSearchParams from a form, omitting empty values.
 */
function buildSearchParams(form) {
  const params = new URLSearchParams();
  const formData = new FormData(form);

  for (const [key, rawValue] of formData.entries()) {
    const value = String(rawValue).trim();
    if (value !== '') {
      params.set(key, value);
    }
  }

  return params;
}


/**
 * Format a numeric value as EUR currency.
 */
function formatEur(value) {
  const amount = Number(value ?? 0);
  return `${amount.toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })} EUR`;
}

/**
 * Read the CSRF token exposed by the layout meta tag.
 */
function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

/**
 * Submit a form as an AJAX request and decode the JSON response.
 */
async function postForm(form, { extra = {} } = {}) {
  const body = new FormData(form);
  Object.entries(extra).forEach(([key, value]) => body.append(key, value));

  const response = await fetch(form.action, {
    method: (form.getAttribute('method') || 'POST').toUpperCase(),
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': getCsrfToken(),
    },
    body,
    credentials: 'same-origin',
  });

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    const error = new Error(data.message || `Request failed (${response.status})`);
    error.status = response.status;
    error.data = data;
    throw error;
  }

  return data;
}

/**
 * Extract the first human-readable validation error from a failed response.
 */
function firstValidationError(data) {
  const errors = data?.errors ?? {};
  const firstError = Object.values(errors)[0];

  if (Array.isArray(firstError)) {
    return firstError[0];
  }

  if (typeof firstError === 'string') {
    return firstError;
  }

  return data?.message || 'Something went wrong. Please try again.';
}

/**
 * Pages to show in the pagination control, including first, last and a
 * window around the current page.
 */
function paginationWindow(currentPage, lastPage) {
  const pages = new Set([
    1,
    lastPage,
    currentPage - 2,
    currentPage - 1,
    currentPage,
    currentPage + 1,
    currentPage + 2,
  ]);

  return [...pages]
    .filter((page) => page >= 1 && page <= lastPage)
    .sort((a, b) => a - b);
}

/**
 * Render a compact Bootstrap pagination control. Replaces the server-rendered
 * links after the first AJAX request.
 */
function renderPagination(container, currentPage, lastPage, onPageChange) {
  if (!container) {
    return;
  }

  container.replaceChildren();

  if (!Number.isFinite(lastPage) || lastPage <= 1) {
    return;
  }

  const nav = document.createElement('nav');
  nav.setAttribute('aria-label', 'Pagination');

  const list = document.createElement('ul');
  list.className = 'pagination justify-content-center flex-wrap gap-1';

  const addControl = (label, page, { disabled = false, active = false, ariaLabel = null } = {}) => {
    const item = document.createElement('li');
    item.className = 'page-item';
    if (disabled) {
      item.classList.add('disabled');
    }
    if (active) {
      item.classList.add('active');
    }

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'page-link';
    button.textContent = label;

    if (ariaLabel) {
      button.setAttribute('aria-label', ariaLabel);
    }
    if (active) {
      button.setAttribute('aria-current', 'page');
    }

    button.disabled = disabled;

    if (!disabled && !active) {
      button.addEventListener('click', () => onPageChange(page));
    }

    item.appendChild(button);
    list.appendChild(item);
  };

  addControl('Previous', currentPage - 1, {
    disabled: currentPage <= 1,
    ariaLabel: 'Previous page',
  });

  const pages = paginationWindow(currentPage, lastPage);
  let previousPage = null;

  pages.forEach((page) => {
    if (previousPage !== null && page - previousPage > 1) {
      const ellipsis = document.createElement('li');
      ellipsis.className = 'page-item disabled';

      const span = document.createElement('span');
      span.className = 'page-link';
      span.textContent = '\u2026';

      ellipsis.appendChild(span);
      list.appendChild(ellipsis);
    }

    addControl(String(page), page, { active: page === currentPage });
    previousPage = page;
  });

  addControl('Next', currentPage + 1, {
    disabled: currentPage >= lastPage,
    ariaLabel: 'Next page',
  });

  nav.appendChild(list);
  container.appendChild(nav);
}

/**
 * Create a decorative icon element.
 */
function createIcon(className) {
  const icon = document.createElement('i');
  icon.className = className;
  return icon;
}

/**
 * Separator used between catalogue card metadata entries.
 */
function createSeparator() {
  const separator = document.createElement('span');
  separator.className = 'mx-1';
  separator.textContent = '\u00b7';
  return separator;
}


/**
 * Build a campaign card for the public catalogue, mirroring the Blade markup.
 */
function createCatalogueCard(campaign) {
  const column = document.createElement('div');
  column.className = 'col';

  const article = document.createElement('article');
  article.className = 'card dp-card dp-campaign-card h-100';

  const cover = document.createElement(campaign.cover_url ? 'img' : 'div');
  cover.className = 'dp-campaign-cover';
  if (campaign.cover_url) {
    cover.src = campaign.cover_url;
    cover.alt = '';
    cover.loading = 'lazy';
  } else {
    cover.classList.add('dp-campaign-cover-placeholder');
    cover.setAttribute('aria-hidden', 'true');
    cover.appendChild(createIcon('bi bi-controller'));
  }
  article.appendChild(cover);

  const body = document.createElement('div');
  body.className = 'card-body';

  const titleRow = document.createElement('div');
  titleRow.className = 'd-flex justify-content-between align-items-start gap-2';

  const heading = document.createElement('h2');
  heading.className = 'card-title mb-0';
  const link = document.createElement('a');
  link.href = `/campaigns/${campaign.id}`;
  link.textContent = campaign.title;
  heading.appendChild(link);

  const status = campaign.status || 'active';
  const badge = document.createElement('span');
  badge.className = `dp-badge dp-badge-${status}`;
  badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);

  titleRow.append(heading, badge);

  const meta = document.createElement('p');
  meta.className = 'dp-meta mb-0';

  if (campaign.category?.name) {
    meta.append(createIcon('bi bi-tag me-1'), document.createTextNode(campaign.category.name));
  }
  if (campaign.owner?.name) {
    if (meta.childNodes.length) {
      meta.appendChild(createSeparator());
    }
    meta.append(createIcon('bi bi-person me-1'), document.createTextNode(campaign.owner.name));
  }
  if (meta.childNodes.length) {
    meta.appendChild(createSeparator());
  }
  meta.append(
    createIcon('bi bi-newspaper me-1'),
    document.createTextNode(`${Number(campaign.updates_count ?? 0)} updates`)
  );

  const raised = Number(campaign.raised ?? 0);
  const goal = Number(campaign.goal ?? 0);

  const funding = document.createElement('div');
  funding.className = 'dp-funding';

  const raisedSpan = document.createElement('span');
  const raisedStrong = document.createElement('strong');
  raisedStrong.textContent = formatEur(raised);
  raisedSpan.append(raisedStrong, document.createTextNode(' raised'));

  const goalSpan = document.createElement('span');
  goalSpan.className = 'dp-meta';
  goalSpan.textContent = `of ${formatEur(goal)}`;

  funding.append(raisedSpan, goalSpan);

  const deadline = document.createElement('p');
  deadline.className = 'dp-meta mb-0';
  const deadlineLabel = document.createElement('strong');
  deadlineLabel.textContent = 'Deadline:';
  deadline.append(
    deadlineLabel,
    document.createTextNode(` ${campaign.deadline_label || (campaign.deadline ? String(campaign.deadline).slice(0, 10) : '\u2014')}`)
  );

  const viewLink = document.createElement('a');
  viewLink.className = 'btn btn-outline-dp btn-sm mt-2 align-self-start';
  viewLink.href = `/campaigns/${campaign.id}`;
  viewLink.append(
    document.createTextNode('View campaign '),
    createIcon('bi bi-arrow-right ms-1')
  );

  body.append(titleRow, meta, funding, deadline, viewLink);
  article.appendChild(body);
  column.appendChild(article);

  return column;
}

/**
 * Initialize the unified campaign discovery page (search, filters and sorting).
 */
function initCampaignCatalogue() {
  const form = document.getElementById('campaigns-filter-form');
  const resultsContainer = document.getElementById('catalogue-results');
  const statusElement = document.getElementById('catalogue-status');
  const paginationContainer = document.getElementById('catalogue-pagination');

  if (!form || !resultsContainer) {
    return;
  }

  const apiUrl = form.dataset.apiUrl || '/api/campaigns';
  const pageBase = form.getAttribute('action') || '/campaigns';
  let activeController = null;
  let debounceTimer = null;

  const hasActiveFilters = () => {
    const q = form.elements.namedItem('q');
    const mode = form.elements.namedItem('mode');
    const creator = form.elements.namedItem('creator');
    const minGoal = form.elements.namedItem('min_goal');
    const maxGoal = form.elements.namedItem('max_goal');
    const category = form.elements.namedItem('category');
    const status = form.elements.namedItem('status');
    const deadline = form.elements.namedItem('deadline');
    const sort = form.elements.namedItem('sort');

    return Boolean(
      q?.value.trim()
      || (mode?.value && mode.value !== 'fulltext')
      || creator?.value.trim()
      || minGoal?.value
      || maxGoal?.value
      || category?.value
      || status?.value
      || deadline?.value
      || (sort?.value && sort.value !== 'recent')
    );
  };

  const renderEmptyState = () => {
    const empty = document.createElement('div');
    empty.className = 'dp-empty';

    const text = document.createElement('p');
    text.className = 'mb-0';
    text.textContent = hasActiveFilters()
      ? 'No campaigns match your search or filters.'
      : 'No active campaigns are currently available.';

    empty.append(createIcon('bi bi-inbox fs-3 d-block mb-2'), text);
    resultsContainer.replaceChildren(empty);
  };

  const run = async (page = 1) => {
    clearTimeout(debounceTimer);
    const params = buildSearchParams(form);
    if (page > 1) {
      params.set('page', String(page));
    }

    const queryString = params.toString();
    const requestUrl = queryString ? `${apiUrl}?${queryString}` : apiUrl;
    const queryTerm = params.get('q');

    if (activeController) {
      activeController.abort();
    }
    const request = new AbortController();
    activeController = request;

    if (statusElement) {
      statusElement.textContent = 'Loading campaigns...';
    }

    try {
      const response = await fetch(requestUrl, {
        method: 'GET',
        headers: {
          Accept: 'application/json',
        },
        signal: request.signal,
        credentials: 'same-origin',
      });

      if (!response.ok) {
        throw new Error(`Catalogue request failed (${response.status})`);
      }

      const campaigns = await response.json();
      if (request.signal.aborted) {
        return;
      }
      const total = Number(response.headers.get('X-Total-Count') ?? campaigns.length);
      const currentPage = Math.max(1, Number(response.headers.get('X-Current-Page') ?? page));
      const lastPage = Math.max(1, Number(response.headers.get('X-Last-Page') ?? 1));

      window.history.replaceState({}, '', queryString ? `${pageBase}?${queryString}` : pageBase);

      resultsContainer.replaceChildren();

      if (campaigns.length === 0) {
        renderEmptyState();
      } else {
        const row = document.createElement('div');
        row.className = 'row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4';

        campaigns.forEach((campaign) => {
          row.appendChild(createCatalogueCard(campaign));
        });

        resultsContainer.appendChild(row);
      }

      if (statusElement) {
        const noun = total === 1 ? 'campaign' : 'campaigns';
        statusElement.textContent = queryTerm
          ? `Showing ${total} ${noun} for \u201c${queryTerm}\u201d`
          : `Showing ${total} ${noun}`;
      }

      renderPagination(paginationContainer, currentPage, lastPage, (nextPage) => {
        run(nextPage);
      });
    } catch (error) {
      if (request.signal.aborted || error.name === 'AbortError') {
        return;
      }
      if (statusElement) {
        statusElement.textContent = 'Unable to refresh campaigns right now. Please submit the form to reload.';
      }
    }
  };

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(debounceTimer);
    run(1);
  });

  form
    .querySelectorAll('#search-q, #search-creator, #search-min-goal, #search-max-goal')
    .forEach((input) => {
      input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        activeController?.abort();
        debounceTimer = setTimeout(() => run(1), 250);
      });
    });

  form.querySelectorAll('select').forEach((select) => {
    select.addEventListener('change', () => {
      clearTimeout(debounceTimer);
      run(1);
    });
  });

  const resetLink = form.querySelector('[data-catalogue-reset]');
  if (resetLink) {
    resetLink.addEventListener('click', (event) => {
      if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) {
        return;
      }

      event.preventDefault();
      for (const field of form.elements) {
        if (field.name === 'mode') {
          field.value = 'fulltext';
        } else if (field.name === 'sort') {
          field.value = 'recent';
        } else if (field.name) {
          field.value = '';
        }
      }
      run(1);
    });
  }

  if (paginationContainer) {
    paginationContainer.addEventListener('click', (event) => {
      const link = event.target.closest('a');
      if (!link) {
        return;
      }

      const url = new URL(link.href, window.location.origin);
      const page = Number(url.searchParams.get('page') || '1');

      if (!Number.isInteger(page) || page < 1) {
        return;
      }

      event.preventDefault();
      run(page);
    });
  }
}

/**
 * Follow or unfollow a campaign without reloading the details page.
 */
function initCampaignFollowToggle() {
  const container = document.getElementById('campaign-follow-actions');
  if (!container) {
    return;
  }

  const feedback = document.getElementById('follow-feedback');
  const followersElement = document.getElementById('campaign-followers');

  const setFeedback = (message, isError = false) => {
    if (!feedback) {
      return;
    }
    feedback.textContent = message || '';
    feedback.classList.toggle('text-danger', isError);
  };

  const updateFollowers = (count) => {
    if (!followersElement || !Number.isFinite(count)) {
      return;
    }

    followersElement.replaceChildren(
      createIcon('bi bi-bookmark-heart me-1'),
      document.createTextNode(`${count} ${count === 1 ? 'follower' : 'followers'}`)
    );
  };

  const buildForm = (following) => {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = following ? container.dataset.unfollowUrl : container.dataset.followUrl;
    form.className = 'js-follow-form';

    const token = document.createElement('input');
    token.type = 'hidden';
    token.name = '_token';
    token.value = getCsrfToken();
    form.appendChild(token);

    const button = document.createElement('button');
    button.type = 'submit';
    button.className = following ? 'btn btn-outline-dp' : 'btn btn-dp-primary';

    button.append(
      createIcon(following ? 'bi bi-bookmark-dash me-1' : 'bi bi-bookmark-plus me-1'),
      document.createTextNode(following ? 'Unfollow campaign' : 'Follow campaign')
    );

    form.appendChild(button);

    return form;
  };

  const attach = (form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      const button = form.querySelector('button[type="submit"]');
      if (button?.disabled) {
        return;
      }
      if (button) {
        button.disabled = true;
      }

      setFeedback('');

      try {
        const data = await postForm(form);
        const following = Boolean(data.following);
        const currentForm = container.querySelector('form');
        const replacement = buildForm(following);

        if (currentForm) {
          currentForm.replaceWith(replacement);
        } else {
          container.appendChild(replacement);
        }

        attach(replacement);
        container.dataset.following = following ? 'true' : 'false';
        updateFollowers(Number(data.followers));
        setFeedback(data.message || '');
      } catch (error) {
        setFeedback(firstValidationError(error.data), true);
      } finally {
        if (button) {
          button.disabled = false;
        }
      }
    });
  };

  container.querySelectorAll('form').forEach(attach);
}

/**
 * Refresh the first page after adding a comment or changing support.
 */
async function refreshCampaignList(container, pageParameter) {
  const url = new URL(window.location.href);
  url.hash = '';
  url.searchParams.delete(pageParameter);
  const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
  if (!response.ok) return;
  const html = new DOMParser().parseFromString(await response.text(), 'text/html');
  const replacement = html.getElementById(container.id);
  if (!replacement) return;
  container.replaceChildren(...replacement.childNodes);
  const current = new URL(window.location.href);
  if (current.searchParams.has(pageParameter)) {
    current.searchParams.delete(pageParameter);
    history.replaceState(history.state, '', current);
  }
}

function initCampaignDetailTabs() {
  const nav = document.querySelector('[data-campaign-tabs]');
  if (!nav) return;
  const panels = Array.from(document.querySelectorAll('[data-campaign-panel]'));
  const links = Array.from(nav.querySelectorAll('a'));
  // Keep the confirmation visible when scrolling to the contribution list.
  const confirmation = document.getElementById('success-message');
  if (confirmation && nav.dataset.initialPanel === 'campaign-contribution-panel') {
    document.getElementById('campaign-contribution-panel').prepend(confirmation);
  }

  // Keep the anchors usable without JavaScript and enhance them as a tablist.
  nav.setAttribute('role', 'tablist');
  links.forEach(link => {
    const panel = document.getElementById(link.hash.slice(1));
    link.id = panel.id + '-tab';
    link.setAttribute('role', 'tab');
    link.setAttribute('aria-controls', panel.id);
    panel.setAttribute('role', 'tabpanel');
    panel.setAttribute('aria-labelledby', link.id);
    panel.tabIndex = 0;
  });

  const select = (scroll) => {
    const target = document.getElementById(window.location.hash.slice(1));
    const panel = target?.closest('[data-campaign-panel]');
    const selected = panel?.id || nav.dataset.initialPanel || 'campaign-overview';
    panels.forEach(panel => { panel.hidden = panel.id !== selected; });
    links.forEach(link => {
      const active = link.hash === '#' + selected;
      link.classList.toggle('active', active);
      link.setAttribute('aria-selected', String(active));
      link.tabIndex = active ? 0 : -1;
    });
    if (scroll && (panel || (!target && selected !== 'campaign-overview'))) {
      const anchor = target?.id === 'post-update' ? target : nav;
      requestAnimationFrame(() => anchor.scrollIntoView({ block: 'start', behavior: 'instant' }));
    }
  };

  // Select hidden panels before scrolling, including when revisiting a hash.
  document.querySelectorAll('[data-campaign-tabs] a, a[href="#campaign-support"]').forEach(link => {
    link.addEventListener('click', event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
      event.preventDefault();
      const fromNav = nav.contains(link);
      if (link.hash !== location.hash) history.pushState({ fromNav }, '', link.hash);
      select(!fromNav);
      nav.querySelector('[aria-selected="true"]')?.focus({ preventScroll: true });
    });
  });
  nav.addEventListener('keydown', event => {
    const index = links.indexOf(event.target);
    if (index < 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;

    let next;
    switch (event.key) {
      case 'ArrowRight': next = (index + 1) % links.length; break;
      case 'ArrowLeft': next = (index + links.length - 1) % links.length; break;
      case 'Home': next = 0; break;
      case 'End': next = links.length - 1; break;
      case ' ': next = index; break;
      default: return;
    }
    event.preventDefault();
    links[next].click();
    links[next].scrollIntoView({ block: 'nearest', inline: 'nearest' });
  });

  window.addEventListener('popstate', () => select(false));
  window.addEventListener('hashchange', () => select(!history.state?.fromNav));
  select(true);
}

function initCampaignComments() {
  const form = document.getElementById('comment-form');
  if (!form) {
    return;
  }

  const container = document.getElementById('comments-container');
  const countElement = document.getElementById('comments-count');
  const errorsElement = document.getElementById('comment-errors');
  const charCountElement = document.getElementById('comment-char-count');
  const textarea = form.querySelector('textarea[name="content"]');
  const submitButton = form.querySelector('button[type="submit"]');
  const maxLength = Number(textarea?.getAttribute('maxlength')) || 500;

  const updateCharCount = () => {
    if (!charCountElement || !textarea) {
      return;
    }

    const length = textarea.value.length;
    charCountElement.textContent = `${length} / ${maxLength}`;
    charCountElement.classList.toggle('text-danger', length >= maxLength);
  };

  updateCharCount();
  if (textarea) {
    textarea.addEventListener('input', updateCharCount);
  }

  const setErrors = (message) => {
    if (errorsElement) {
      errorsElement.textContent = message || '';
      errorsElement.hidden = !message;
    }

    if (textarea) {
      textarea.classList.toggle('is-invalid', Boolean(message));
    }

    if (!message) {
      form.querySelectorAll('.invalid-feedback').forEach((element) => {
        if (element !== errorsElement) {
          element.remove();
        }
      });
    }
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    setErrors('');

    if (submitButton) {
      submitButton.disabled = true;
    }

    try {
      const data = await postForm(form);

      if (textarea) {
        textarea.value = '';
      }
      updateCharCount();
      setErrors('');

      if (countElement && Number.isFinite(Number(data.comments_count))) {
        countElement.textContent = String(data.comments_count);
      }

      const tabCount = document.querySelector('[data-tab-comment-count]');
      if (tabCount) tabCount.textContent = '(' + data.comments_count + ')';
      try {
        await refreshCampaignList(container, 'comments_page');
      } catch {
        // The comment was posted. The list will refresh on navigation.
      }

    } catch (error) {
      setErrors(firstValidationError(error.data));
    } finally {
      if (submitButton) {
        submitButton.disabled = false;
      }
    }
  });
}

/**
 * Send likes and social support without reloading the campaign page.
 */
function initCampaignNonMonetarySupport() {
  const form = document.getElementById('non-monetary-form');
  if (!form) {
    return;
  }

  const feedback = document.getElementById('support-feedback');
  const likesElement = document.getElementById('campaign-likes-count');
  const likesLabel = document.getElementById('campaign-likes-label');
  const socialSupportElement = document.getElementById('campaign-social-support-count');
  const socialSupportLabel = document.getElementById('campaign-social-support-label');
  const contributionsCountElement = document.getElementById('campaign-contributions-count');
  const contributionsContainer = document.getElementById('campaign-contributions-container');

  const setFeedback = (message, isError = false) => {
    if (!feedback) {
      return;
    }
    feedback.textContent = message || '';
    feedback.classList.toggle('text-danger', isError);
  };

  const applySupportState = (button, supported) => {
    if (!button) {
      return;
    }

    button.dataset.supported = supported ? 'true' : 'false';
    button.setAttribute('aria-pressed', supported ? 'true' : 'false');

    const label = button.querySelector('.dp-support-label');
    if (label) {
      label.textContent = supported
        ? (button.dataset.supportedLabel || 'Supported')
        : (button.dataset.defaultLabel || 'Support');
    }
  };

  form.addEventListener('submit', async (event) => {
    const submitter = event.submitter;
    if (!submitter || !submitter.value) {
      return;
    }

    event.preventDefault();

    const buttons = form.querySelectorAll('button[type="submit"]');
    buttons.forEach((button) => {
      button.disabled = true;
    });

    setFeedback('Recording your support...');

    try {
      const data = await postForm(form, { extra: { type: submitter.value } });
      const counts = data.counts ?? {};

      // The same button toggles the support: like/remove like, social support/remove.
      applySupportState(submitter, Boolean(data.supported));

      if (likesElement && Number.isFinite(Number(counts.likes))) {
        likesElement.textContent = String(counts.likes);
        if (likesLabel) {
          likesLabel.textContent = Number(counts.likes) === 1 ? 'Like' : 'Likes';
        }
      }
      if (socialSupportElement && Number.isFinite(Number(counts.social_support))) {
        socialSupportElement.textContent = String(counts.social_support);
        if (socialSupportLabel) {
          socialSupportLabel.textContent = Number(counts.social_support) === 1 ? 'Social support' : 'Social supports';
        }
      }
      if (contributionsCountElement && Number.isFinite(Number(counts.contributions))) {
        contributionsCountElement.textContent = String(counts.contributions);
      }

      const tabCount = document.querySelector('[data-tab-contribution-count]');
      if (tabCount) tabCount.textContent = '(' + counts.contributions + ')';
      try {
        if (contributionsContainer) await refreshCampaignList(contributionsContainer, 'contributions_page');
      } catch {
        // The support was recorded. The list will refresh on navigation.
      }

      setFeedback(data.message || 'Thank you! Your support has been recorded.');
    } catch (error) {
      setFeedback(firstValidationError(error.data), true);
    } finally {
      buttons.forEach((button) => {
        button.disabled = false;
      });
    }
  });
}

/**
 * US06: Guided forms.
 *
 * Shows a contextual message next to the field being completed instead of
 * relying only on the browser tooltip, and keeps it linked through
 * aria-describedby / aria-invalid so assistive technology announces it.
 */
function initGuidedForms() {
  const forms = document.querySelectorAll('form[data-guided-form]');
  if (forms.length === 0) {
    return;
  }

  const fieldsIn = (form) =>
    Array.from(
      form.querySelectorAll(
        'input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea'
      )
    );

  const linkDescribedBy = (field, id) => {
    const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    if (!ids.includes(id)) {
      ids.push(id);
      field.setAttribute('aria-describedby', ids.join(' '));
    }
  };

  const errorSlotFor = (form, field) => {
    const existingId = (field.getAttribute('aria-describedby') || '')
      .split(/\s+/)
      .find((id) => id.endsWith('-error'));

    if (existingId) {
      const existing = document.getElementById(existingId);
      if (existing) {
        return existing;
      }
    }

    const key = field.id || field.name;
    let slot = form.querySelector(`[data-guided-error-for="${CSS.escape(key)}"]`);

    if (!slot) {
      slot = document.createElement('div');
      slot.className = 'invalid-feedback d-block';
      slot.id = `${key}-js-error`;
      slot.dataset.guidedErrorFor = key;
      slot.setAttribute('role', 'alert');

      const wrapper = field.closest('.mb-3') || field.parentElement;
      wrapper.appendChild(slot);
    }

    linkDescribedBy(field, slot.id);
    return slot;
  };

  const fieldLabel = (field) => {
    const raw = field.dataset.fieldLabel
      || field.labels?.[0]?.textContent
      || field.getAttribute('aria-label')
      || 'This field';

    return raw.replace(/\s*\(required\)/i, '').replace(/\s*\*$/, '').trim();
  };

  const messageFor = (field) => {
    const validity = field.validity;
    if (!validity || validity.valid) {
      return '';
    }

    const label = fieldLabel(field);

    if (field.type === 'checkbox') {
      return 'Please tick this confirmation before continuing.';
    }

    if (field.type === 'radio') {
      return 'Please choose one of the options.';
    }

    if (validity.valueMissing) {
      return field.tagName === 'SELECT'
        ? `Choose a ${label.toLowerCase()} from the list.`
        : `${label} is required.`;
    }
    if (validity.typeMismatch && field.type === 'email') {
      return 'Enter a valid e-mail address, like name@example.com.';
    }
    if (validity.typeMismatch && field.type === 'url') {
      return 'Enter a full URL, including https://.';
    }
    if (validity.tooShort) {
      return `${label} must have at least ${field.minLength} characters.`;
    }
    if (validity.tooLong) {
      return `${label} must have at most ${field.maxLength} characters.`;
    }
    if (validity.rangeUnderflow) {
      return `${label} must be at least ${field.min}.`;
    }
    if (validity.rangeOverflow) {
      return `${label} must be no more than ${field.max}.`;
    }
    if (validity.stepMismatch) {
      return `${label} must use increments of ${field.step}.`;
    }
    if (validity.badInput) {
      return `Enter ${label.toLowerCase()} as a number.`;
    }
    if (validity.patternMismatch) {
      return field.title || `${label} does not match the expected format.`;
    }

    return field.validationMessage || '';
  };

  const formOf = (field) => field.form || field.closest('form');

  const clear = (field) => {
    field.classList.remove('is-invalid');
    field.removeAttribute('aria-invalid');

    (field.getAttribute('aria-describedby') || '')
      .split(/\s+/)
      .filter(Boolean)
      .forEach((id) => {
        const slot = document.getElementById(id);
        if (slot && slot.classList.contains('invalid-feedback')) {
          slot.textContent = '';
          slot.hidden = true;
        }
      });
  };

  const show = (field) => {
    const message = messageFor(field);

    if (!message) {
      clear(field);
      return;
    }

    field.classList.add('is-invalid');
    field.setAttribute('aria-invalid', 'true');

    const slot = errorSlotFor(formOf(field), field);
    slot.textContent = message;
    slot.hidden = false;
  };

  forms.forEach((form) => {
    const fields = fieldsIn(form);

    fields.forEach((field) => {
      field.addEventListener('blur', () => {
        if (field.value !== '') {
          show(field);
        }
      });

      field.addEventListener('input', () => {
        if (field.validity.valid) {
          clear(field);
        } else if (field.value !== '') {
          show(field);
        }
      });

      field.addEventListener('change', () => {
        if (field.validity.valid) {
          clear(field);
        }
      });
    });

    form.addEventListener('submit', (event) => {
      const invalidFields = fields.filter((field) => !field.validity.valid);

      if (invalidFields.length === 0) {
        return;
      }

      event.preventDefault();
      event.stopImmediatePropagation();

      invalidFields.forEach(show);
      invalidFields[0].focus({ preventScroll: true });
      invalidFields[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
    });
  });
}

/**
 * Bind live character counters for any field annotated with data-char-counter.
 */
function initCharacterCounters() {
  document.querySelectorAll('[data-char-counter]').forEach((field) => {
    const counterId = field.getAttribute('data-char-counter');
    const counter = counterId ? document.getElementById(counterId) : null;
    const maxLength = Number(field.getAttribute('maxlength')) || 0;

    if (!counter || maxLength <= 0) {
      return;
    }

    const update = () => {
      const length = field.value.length;
      counter.textContent = `${length} / ${maxLength}`;
      counter.classList.toggle('text-danger', length >= maxLength);
    };

    update();
    field.addEventListener('input', update);
  });
}

/**
 * Intercept destructive form submissions and show the centered Bootstrap confirmation modal.
 */
function initConfirmModals() {
  const modalEl = document.getElementById('dp-confirm-modal');
  const titleEl = document.getElementById('dp-confirm-modal-title');
  const messageEl = document.getElementById('dp-confirm-modal-message');
  const submitBtn = document.getElementById('dp-confirm-modal-submit');

  if (!modalEl || !titleEl || !messageEl || !submitBtn || typeof window.bootstrap === 'undefined') {
    return;
  }

  const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
  let pendingForm = null;

  document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm-message]');
    if (!form || form.dataset.confirmed === 'true') {
      return;
    }

    event.preventDefault();
    pendingForm = form;
    titleEl.textContent = form.dataset.confirmTitle || 'Confirm action';
    messageEl.textContent = form.dataset.confirmMessage;
    submitBtn.textContent = form.dataset.confirmButton || 'Confirm';
    modal.show();
  });

  submitBtn.addEventListener('click', () => {
    if (!pendingForm) {
      return;
    }

    const formToSubmit = pendingForm;
    pendingForm = null;
    formToSubmit.dataset.confirmed = 'true';
    modal.hide();
    formToSubmit.submit();
  });

  modalEl.addEventListener('hidden.bs.modal', () => {
    pendingForm = null;
  });
}

/**
 * Subscribe to the authenticated user's private Pusher channel for live notifications.
 */
function initRealtimeNotifications() {
  const userId = document.querySelector('meta[name="auth-user-id"]')?.content;
  const pusherKey = document.querySelector('meta[name="pusher-key"]')?.content;
  const pusherCluster = document.querySelector('meta[name="pusher-cluster"]')?.content || 'eu';

  if (!userId || !pusherKey || typeof window.Pusher === 'undefined') {
    return;
  }

  const badge = document.getElementById('nav-notifications-badge');
  const toastContainer = document.getElementById('dp-toast-container');

  const incrementBadge = () => {
    if (!badge) {
      return;
    }

    const current = Number.parseInt(badge.textContent || '0', 10) || 0;
    const next = current + 1;
    badge.textContent = String(next);
    badge.classList.remove('d-none');
  };

  const showToast = (payload) => {
    if (!toastContainer) {
      return;
    }

    const card = document.createElement('div');
    card.className = 'card dp-card p-3 shadow-sm';
    card.setAttribute('role', 'status');

    const title = document.createElement('strong');
    title.className = 'd-block mb-1';
    title.textContent = payload?.type_label || 'New notification';

    const message = document.createElement('p');
    message.className = 'small mb-0';
    message.textContent = payload?.message || 'You have a new notification.';

    card.append(title, message);
    toastContainer.appendChild(card);

    window.setTimeout(() => {
      card.remove();
    }, 6000);
  };

  const pusher = new window.Pusher(pusherKey, {
    cluster: pusherCluster,
    authEndpoint: '/broadcasting/auth',
    auth: {
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(),
      },
    },
  });

  const channel = pusher.subscribe(`private-user.${userId}`);
  channel.bind('notification.created', (payload) => {
    incrementBadge();
    showToast(payload);
  });
}

/**
 * Mark single or all notifications as read via AJAX on the notifications page.
 */
function initNotificationReadActions() {
  const page = document.getElementById('notifications-page');
  if (!page) {
    return;
  }

  const navBadge = document.getElementById('nav-notifications-badge');
  const pageUnread = document.getElementById('notifications-unread-count');

  const syncUnreadCount = (count) => {
    const safeCount = Math.max(0, Number(count) || 0);

    if (pageUnread) {
      pageUnread.textContent = safeCount.toLocaleString('en-US');
    }

    if (navBadge) {
      navBadge.textContent = String(safeCount);
      navBadge.classList.toggle('d-none', safeCount <= 0);
    }

    if (safeCount <= 0) {
      page.querySelectorAll('.js-mark-all-read-form').forEach((form) => form.remove());
    }
  };

  const markCardAsRead = (card) => {
    if (!card) {
      return;
    }

    card.classList.remove('dp-notif-unread');
    const badge = card.querySelector('.js-notif-status-badge');
    if (badge) {
      badge.className = 'dp-badge js-notif-status-badge bg-secondary-subtle text-secondary-emphasis';
      badge.textContent = 'Read';
    }
  };

  page.addEventListener('submit', async (event) => {
    const singleForm = event.target.closest('.js-mark-notification-read-form');
    const allForm = event.target.closest('.js-mark-all-read-form');
    const form = singleForm || allForm;

    if (!form) {
      return;
    }

    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    if (button) {
      button.disabled = true;
    }

    try {
      const data = await postForm(form);

      if (singleForm) {
        markCardAsRead(singleForm.closest('article'));
        singleForm.remove();
      } else if (allForm) {
        page.querySelectorAll('.dp-notif-unread').forEach(markCardAsRead);
        page.querySelectorAll('.js-mark-notification-read-form').forEach((item) => item.remove());
      }

      syncUnreadCount(data.unread_count ?? 0);
    } catch {
      if (button) {
        button.disabled = false;
      }
    }
  });
}

/**
 * Progressive-enhancement AJAX filtering for GET filter forms
 * (campaign backers, notifications, etc.).
 */
function initAjaxFilterForms() {
  const forms = Array.from(document.querySelectorAll('form[data-ajax-filter-form], [data-ajax-filter-nav]'));
  if (forms.length === 0) {
    return;
  }

  forms.forEach((form) => {
    const targetId = form.dataset.ajaxFilterTarget;
    const target = targetId ? document.getElementById(targetId) : null;
    if (!target) {
      return;
    }

    const syncIds = (form.dataset.ajaxFilterSync || '')
      .split(',')
      .map((id) => id.trim())
      .filter(Boolean);

    const resetLink = form.querySelector('[data-ajax-filter-reset]');
    let controller = null;
    let debounceTimer = null;

    const buildUrlFromForm = () => {
      const url = new URL(form.action, window.location.origin);
      const params = new URLSearchParams();

      for (const [key, value] of new FormData(form).entries()) {
        const trimmed = String(value).trim();
        if (trimmed !== '') {
          params.set(key, trimmed);
        }
      }

      url.search = params.toString();
      return url.toString();
    };

    const syncResetVisibility = () => {
      if (!resetLink || resetLink.hasAttribute('data-ajax-filter-reset-static')) {
        return;
      }

      const hasActiveFilter = Array.from(form.elements || []).some((el) => {
        if (!el.name || el.disabled) {
          return false;
        }
        return String(el.value).trim() !== '';
      });

      resetLink.classList.toggle('d-none', !hasActiveFilter);
    };

    const syncFormFromUrl = (urlString) => {
      const params = new URL(urlString, window.location.origin).searchParams;
      Array.from(form.elements || []).forEach((el) => {
        if (!el.name || el.disabled) {
          return;
        }
        el.value = params.get(el.name) ?? '';
      });
      syncResetVisibility();
    };

    const fetchAndRender = async (url, { pushHistory = true, scrollTop = false } = {}) => {
      window.clearTimeout(debounceTimer);
      if (controller) {
        controller.abort();
      }
      const request = new AbortController();
      controller = request;

      target.setAttribute('aria-busy', 'true');
      target.style.opacity = '0.6';

      try {
        const response = await fetch(url, {
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'text/html',
          },
          signal: request.signal,
        });

        if (!response.ok) {
          throw new Error(`Request failed with status ${response.status}`);
        }

        const html = await response.text();
        if (request.signal.aborted) {
          return;
        }
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nextTarget = doc.getElementById(targetId);

        if (!nextTarget) {
          window.location.assign(url);
          return;
        }

        target.innerHTML = nextTarget.innerHTML;
        syncIds.forEach((id) => {
          const currentEl = document.getElementById(id);
          const nextEl = doc.getElementById(id);
          if (currentEl && nextEl) {
            currentEl.innerHTML = nextEl.innerHTML;
          }
        });
        syncResetVisibility();

        if (pushHistory && url !== window.location.href) {
          window.history.pushState({ ajaxFilter: true }, '', url);
        }

        if (scrollTop) {
          form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      } catch (error) {
        if (!request.signal.aborted && error.name !== 'AbortError') {
          window.location.assign(url);
        }
      } finally {
        if (controller === request) {
          controller = null;
          target.removeAttribute('aria-busy');
          target.style.opacity = '';
        }
      }
    };

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      fetchAndRender(buildUrlFromForm());
    });

    form.addEventListener('change', (event) => {
      if (event.target.matches('select')) {
        fetchAndRender(buildUrlFromForm());
      }
    });

    form.addEventListener('input', (event) => {
      if (event.target.matches('input[type="search"], input[type="text"]')) {
        window.clearTimeout(debounceTimer);
        // An older response must not overwrite results for the new search.
        if (controller) {
          controller.abort();
        }
        debounceTimer = window.setTimeout(() => {
          fetchAndRender(buildUrlFromForm());
        }, 300);
      }
    });

    const handleResetClick = (event) => {
      const link = event.target.closest('a[data-ajax-filter-reset]');
      if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) {
        return;
      }

      event.preventDefault();
      Array.from(form.elements || []).forEach((el) => {
        if (el.name && !el.disabled) {
          el.value = '';
        }
      });
      fetchAndRender(link.href);
    };

    const handleFilterLink = (event) => {
      const link = event.target.closest('a[data-ajax-filter-link]');
      if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) {
        return false;
      }
      event.preventDefault();
      syncFormFromUrl(link.href);
      fetchAndRender(link.href);
      return true;
    };

    form.addEventListener('click', (event) => {
      if (!handleFilterLink(event)) {
        handleResetClick(event);
      }
    });
    target.addEventListener('click', (event) => {
      if (handleFilterLink(event)) {
        return;
      }

      const resetTarget = event.target.closest('a[data-ajax-filter-reset]');
      if (resetTarget) {
        handleResetClick(event);
        return;
      }

      const pageLink = event.target.closest('.pagination a[href]');
      if (pageLink && !event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0) {
        event.preventDefault();
        syncFormFromUrl(pageLink.href);
        fetchAndRender(pageLink.href, { scrollTop: true });
      }
    });

    window.addEventListener('popstate', () => {
      const currentUrl = window.location.href;
      syncFormFromUrl(currentUrl);
      fetchAndRender(currentUrl, { pushHistory: false });
    });
  });
}

/**
 * US50: Live preview of the calculated campaign opening fee (5% of goal, 5.00 - 250.00 EUR).
 */
function initOpeningFeePreview() {
  const goalInput = document.getElementById('goal');
  const preview = document.getElementById('opening-fee-preview');
  if (!goalInput || !preview) {
    return;
  }

  const updatePreview = () => {
    const goal = Number.parseFloat(goalInput.value);
    const raw = Number.isFinite(goal) && goal > 0 ? goal * 0.05 : 5.0;
    const fee = Math.min(250.0, Math.max(5.0, raw));
    preview.textContent = `${fee.toFixed(2)} EUR`;
  };

  goalInput.addEventListener('input', updatePreview);
  updatePreview();
}

/**
 * US49: populate the platform donation amount input when clicking a preset button.
 */
function initDonationPresets() {
  const buttons = Array.from(document.querySelectorAll('[data-donation-preset]'));
  const amountInput = document.getElementById('platform-donation-amount');
  if (buttons.length === 0 || !amountInput) {
    return;
  }

  buttons.forEach((button) => {
    button.addEventListener('click', () => {
      const preset = Number(button.dataset.donationPreset);
      if (!Number.isFinite(preset) || preset <= 0) {
        return;
      }

      amountInput.value = preset.toFixed(2);
      amountInput.classList.remove('is-invalid');
      amountInput.removeAttribute('aria-invalid');
      buttons.forEach((candidate) => candidate.classList.toggle('active', candidate === button));
      amountInput.focus();
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initCharacterCounters();
  initConfirmModals();
  initGuidedForms();
  initCampaignCatalogue();
  initCampaignFollowToggle();
  initCampaignDetailTabs();
  initCampaignComments();
  initCampaignNonMonetarySupport();
  initRealtimeNotifications();
  initNotificationReadActions();
  initAjaxFilterForms();
  initOpeningFeePreview();
  initDonationPresets();
});
