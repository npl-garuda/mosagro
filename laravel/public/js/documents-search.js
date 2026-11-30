(() => {
  const form = document.querySelector('.docs-search-form');
  const input = document.querySelector('#docs-q');
  const results = document.querySelector('[data-docs-results]');
  if (!form || !input || !results) return;
  let timer = null;
  let controller = null;
  let hadQuery = input.value.trim() !== '';
  const normalizePath = (path) => {
    const clean = (path || '/').replace(/\/$/, '');
    return clean || '/';
  };
  const searchIndexUrl = (() => {
    try {
      const url = new URL(form.action, window.location.origin);
      url.search = '';
      url.hash = '';
      return normalizePath(url.pathname) || '/documents';
    } catch (e) {
      return '/documents';
    }
  })();
  const currentPath = () => normalizePath(window.location.pathname);
  const isOnSearchIndex = () => currentPath() === searchIndexUrl;
  const buildUrl = () => {
    const url = new URL(form.action, window.location.origin);
    const q = input.value.trim();
    if (q) url.searchParams.set('q', q);
    else url.searchParams.delete('q');
    return url.pathname + url.search + url.hash;
  };
  const load = (href) => {
    if (!isOnSearchIndex()) {
      window.location.assign(href);
      return;
    }
    if (controller) controller.abort();
    controller = new AbortController();
    results.classList.add('is-loading');
    results.setAttribute('aria-busy', 'true');
    fetch(href, {
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'text/html',
      },
      signal: controller.signal,
      credentials: 'same-origin',
    })
      .then((response) => {
        if (!response.ok) throw new Error('search failed');
        return response.text();
      })
      .then((html) => {
        results.innerHTML = html.trim() || '<p class="docs-empty">Таких документов не найдено, проверьте правильность поиска ...</p>';
        history.replaceState(null, '', href);
      })
      .catch((error) => {
        if (error.name === 'AbortError') return;
      })
      .finally(() => {
        results.classList.remove('is-loading');
        results.removeAttribute('aria-busy');
      });
  };
  const resetPage = () => {
    if (!isOnSearchIndex()) return;
    load(searchIndexUrl);
  };
  const onQueryChange = () => {
    const q = input.value.trim();
    clearTimeout(timer);
    if (!q) {
      const shouldReset = hadQuery || new URLSearchParams(window.location.search).has('q');
      hadQuery = false;
      if (shouldReset) resetPage();
      return;
    }
    hadQuery = true;
    timer = setTimeout(() => load(buildUrl()), 320);
  };
  input.addEventListener('input', onQueryChange);
  input.addEventListener('search', onQueryChange);
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(timer);
    const q = input.value.trim();
    if (!q) {
      hadQuery = false;
      resetPage();
      return;
    }
    hadQuery = true;
    load(buildUrl());
  });
})();
