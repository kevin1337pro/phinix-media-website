// The server-rendered, dated excerpts also work offline and without JavaScript.
document.querySelectorAll('[data-reviews]').forEach(section => {
  const track = section.querySelector('.reviews__track');
  const controls = section.querySelector('.reviews__controls');
  const position = controls.querySelector('.reviews__position');
  const slides = track.children;
  const template = track.querySelector('.review').cloneNode(true);
  const score = section.querySelector('.reviews__score');
  const link = score.querySelector('a');
  const stamp = section.querySelector('.reviews__date');
  const month = new Intl.DateTimeFormat('de-DE', { month: 'long', year: 'numeric', timeZone: 'Europe/Berlin' });
  const date = new Intl.DateTimeFormat('de-DE', { dateStyle: 'long', timeZone: 'Europe/Berlin' });
  let current = -1;
  let previous = '';
  const number = value => String(value).padStart(2, '0');
  const step = () => slides.length > 1 ? slides[1].offsetLeft - slides[0].offsetLeft : 0;
  function update() {
    const index = step() ? Math.max(0, Math.min(slides.length - 1, Math.round(track.scrollLeft / step()))) : 0;
    if (index === current) return;
    current = index;
    position.textContent = number(current + 1) + ' / ' + number(slides.length);
    controls.style.setProperty('--active', current);
  }
  function show(index) {
    if (slides.length < 2) return;
    const next = (index + slides.length) % slides.length;
    track.scrollTo({ left: next * step() });
  }
  function refreshControls() {
    current = -1;
    controls.style.setProperty('--total', Math.max(slides.length, 1));
    controls.hidden = slides.length < 2;
    section.querySelector('.reviews__slider').hidden = !slides.length;
    update();
    section.classList.add('is-ready');
  }
  controls.querySelector('[data-review="prev"]').addEventListener('click', () => show(current - 1));
  controls.querySelector('[data-review="next"]').addEventListener('click', () => show(current + 1));
  track.addEventListener('scroll', update, { passive: true });
  section.addEventListener('keydown', event => {
    if (slides.length < 2 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    const keys = { ArrowLeft: current - 1, ArrowRight: current + 1, Home: 0, End: slides.length - 1 };
    if (!Object.hasOwn(keys, event.key)) return;
    event.preventDefault();
    if (event.target.closest('.review')) track.focus({ preventScroll: true });
    show(keys[event.key]);
  });
  refreshControls();

  const feed = section.dataset.reviewFeed;
  if (!feed || !window.fetch) return;

  function stars(container, rating) {
    container.querySelectorAll('.reviews__stars span').forEach((star, i) => {
      const percent = Math.round(100 * Math.max(0, Math.min(1, rating - i)));
      star.style.setProperty('--star-fill', percent + '%');
    });
  }
  function display({ reviews, averageRating, totalReviewCount: count, fetchedAt }) {
    if (!Array.isArray(reviews) || reviews.length > 10 || !Number.isInteger(count) || count < reviews.length ||
        (count > 0) !== (reviews.length > 0) || !Number.isFinite(averageRating) ||
        (count ? averageRating < 1 || averageRating > 5 : averageRating !== 0) ||
        !Number.isFinite(Date.parse(fetchedAt))) return;
    const snapshot = JSON.stringify([reviews, averageRating, count]);
    const asOf = 'Stand ' + date.format(new Date(fetchedAt));
    if (snapshot === previous) {
      stamp.textContent = asOf;
      return;
    }
    // Validate the entire list before replacing any part of the last good view.
    const cards = reviews.map(({ name, stars: rating, text, date: created }, index) => {
      if (typeof name !== 'string' || typeof text !== 'string' || !Number.isInteger(rating) ||
          rating < 1 || rating > 5 || !Number.isFinite(Date.parse(created))) throw new Error('Invalid review');
      const card = template.cloneNode(true);
      card.setAttribute('aria-label', (index + 1) + ' von ' + reviews.length);
      stars(card, rating);
      card.querySelector('.screen-reader-text').textContent = rating + ' von 5 Sternen';
      const quote = card.querySelector('blockquote');
      quote.cite = link.href;
      quote.textContent = text || 'Bewertung ohne Text';
      if (text.length > 145) {
        quote.classList.add('is-long');
        quote.tabIndex = 0;
        quote.setAttribute('aria-label', 'Rezension von ' + name + ' lesen');
      }
      if (!text) card.classList.add('is-rating-only');
      const author = card.querySelector('a');
      author.textContent = name;
      author.href = link.href;
      author.setAttribute('aria-label', name + ' · Rezensionen auf Google ansehen');
      card.querySelector('figcaption span').textContent = month.format(new Date(created));
      return card;
    });
    if (track.contains(document.activeElement) && document.activeElement !== track) track.focus({ preventScroll: true });
    track.replaceChildren(...cards);
    track.scrollTo({ left: 0, behavior: 'instant' });
    const rounded = Math.round(averageRating * 10) / 10;
    score.querySelector('strong').firstChild.nodeValue = rounded.toFixed(1).replace('.', ',');
    score.querySelector('strong').hidden = !count;
    score.querySelector('.reviews__stars').hidden = !count;
    stars(score, rounded);
    link.textContent = count + (count === 1 ? ' Rezension auf Google' : ' Rezensionen auf Google');
    stamp.textContent = asOf;
    previous = snapshot;
    refreshControls();
  }

  let pending = false;
  let disabled = false;
  let lastCheck = 0;
  async function check() {
    if (disabled || pending || document.hidden || Date.now() - lastCheck < 30000) return;
    pending = true;
    lastCheck = Date.now();
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 11000);
    try {
      const response = await fetch(feed, {
        credentials: 'omit', cache: 'no-store', mode: 'same-origin', redirect: 'error', signal: controller.signal
      });
      if (response.status === 204) disabled = true;
      if (response.status === 200) display(await response.json());
    } catch {
      // Keep the dated view on timeout, offline, or a malformed response.
    } finally {
      clearTimeout(timeout);
      pending = false;
    }
  }
  check();
  setInterval(check, 60000);
  document.addEventListener('visibilitychange', check);
  window.addEventListener('pageshow', check);
});
