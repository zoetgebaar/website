// Team portal, photos: crop and shrink the chosen photo in the browser, then upload the result.
// This keeps uploads small, turns phone photos upright and drops hidden data such as the location.
document.querySelectorAll('[data-foto]').forEach(form => {
  const width = Number(form.dataset.breed), height = Number(form.dataset.hoog);
  const input = form.querySelector('input[type=file]');
  const crop = form.querySelector('.bijsnijden');
  const canvas = form.querySelector('canvas');
  const zoom = form.querySelector('input[type=range]');
  const error = form.querySelector('.fout');
  const submit = form.querySelector('[type=submit]');
  const ctx = canvas.getContext('2d');
  let image = null, x = 0, y = 0; // centre of the photo relative to the centre of the frame

  const fail = text => { error.textContent = text; error.hidden = !text; };
  const close = () => { image = null; input.value = ''; crop.hidden = true; };

  function draw() {
    if (!image) return;
    const scale = Math.max(width / image.naturalWidth, height / image.naturalHeight) * Number(zoom.value);
    const w = image.naturalWidth * scale, h = image.naturalHeight * scale;
    // The photo always fills the frame.
    x = Math.min((w - width) / 2, Math.max((width - w) / 2, x));
    y = Math.min((h - height) / 2, Math.max((height - h) / 2, y));
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, width, height);
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(image, (width - w) / 2 + x, (height - h) / 2 + y, w, h);
  }

  input.addEventListener('change', () => {
    const file = input.files[0];
    if (!file) return;
    fail('');
    const url = URL.createObjectURL(file), next = new Image();
    next.onload = () => {
      URL.revokeObjectURL(url);
      image = next; x = y = 0; zoom.value = 1; crop.hidden = false; draw();
      if (image.naturalWidth < width * .7 || image.naturalHeight < height * .7) fail('Let op: deze foto is klein en kan wazig worden op de website.');
      canvas.focus({preventScroll: true});
    };
    next.onerror = () => { URL.revokeObjectURL(url); close(); fail('Deze foto kan je browser niet openen. Kies een JPG of PNG.'); };
    next.src = url;
  });

  zoom.addEventListener('input', draw);
  form.querySelector('[data-annuleer]').addEventListener('click', () => { close(); fail(''); });

  let last = null;
  canvas.addEventListener('pointerdown', event => { last = event; canvas.setPointerCapture(event.pointerId); });
  canvas.addEventListener('pointermove', event => {
    if (!last) return;
    const ratio = width / canvas.clientWidth;
    x += (event.clientX - last.clientX) * ratio; y += (event.clientY - last.clientY) * ratio;
    last = event; draw();
  });
  for (const type of ['pointerup', 'pointercancel']) canvas.addEventListener(type, () => { last = null; });
  canvas.addEventListener('keydown', event => {
    const step = {ArrowLeft: [-20, 0], ArrowRight: [20, 0], ArrowUp: [0, -20], ArrowDown: [0, 20]}[event.key];
    if (!step) return;
    event.preventDefault(); x += step[0]; y += step[1]; draw();
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (!image) return;
    submit.disabled = true; submit.textContent = 'Bezig...';
    try {
      const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', .88));
      const data = new FormData(form);
      data.append('bestand', blob, 'foto.jpg');
      const response = await fetch('fotos.php', {method: 'POST', body: data, redirect: 'manual'});
      // The server answers with a redirect; the message shows after reloading.
      if (response.type !== 'opaqueredirect' && !response.ok) throw new Error();
      location.hash = data.get('foto');
      location.reload();
    } catch {
      submit.disabled = false; submit.textContent = 'Op de website zetten';
      fail('Uploaden lukte niet. Controleer je internet en probeer het opnieuw.');
    }
  });
});
