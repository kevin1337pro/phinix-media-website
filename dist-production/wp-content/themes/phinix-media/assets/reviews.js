// Native scrolling keeps every review readable with touch, keyboard or no script.
document.querySelectorAll('[data-reviews]').forEach(section => {
  const track = section.querySelector('.reviews__track');
  const controls = section.querySelector('.reviews__controls');
  const position = controls.querySelector('.reviews__position');
  const slides = [...track.children];
  if (slides.length < 2) return;

  let current = -1;
  const number = value => String(value).padStart(2, '0');
  const step = () => slides[1].offsetLeft - slides[0].offsetLeft;
  function update() {
    const index = Math.max(0, Math.min(slides.length - 1, Math.round(track.scrollLeft / step())));
    if (index === current) return;
    current = index;
    position.textContent = number(current + 1) + ' / ' + number(slides.length);
    controls.style.setProperty('--active', current);
  }
  function show(index) {
    const next = (index + slides.length) % slides.length;
    track.scrollTo({ left: next * step() });
  }
  controls.style.setProperty('--total', slides.length);
  controls.querySelector('[data-review="prev"]').addEventListener('click', () => show(current - 1));
  controls.querySelector('[data-review="next"]').addEventListener('click', () => show(current + 1));
  track.addEventListener('scroll', update, { passive: true });
  section.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    const keys = { ArrowLeft: current - 1, ArrowRight: current + 1, Home: 0, End: slides.length - 1 };
    if (!Object.hasOwn(keys, event.key)) return;
    event.preventDefault();
    if (event.target.closest('.review')) track.focus({ preventScroll: true });
    show(keys[event.key]);
  });
  update();
  controls.hidden = false;
  section.classList.add('is-ready');
});
