const els = {
  progress: document.getElementById('progress'),
  counter: document.getElementById('counter'),
  text: document.getElementById('questionText'),
  choices: document.getElementById('choices'),
  feedback: document.getElementById('feedback'),
  submit: document.getElementById('submitBtn'),
  next: document.getElementById('nextBtn'),
};

let current = 0;
let selected = null;
let finished = false;
let CSRF = '';

async function loadQuestion() {
  const res = await fetch(`api_question.php?index=${current}`);
  const q = await res.json();

  if (q.error) { alert(q.error); return; }
  if (q.done) { location.href = 'result.html'; return; }

  selected = null;
  els.feedback.hidden = true;
  els.next.hidden = true;
  els.submit.hidden = false;
  els.submit.disabled = true;

  els.counter.textContent = `Question ${q.index + 1} of ${q.total}`;
  els.progress.style.width = `${(q.index / q.total) * 100}%`;
  // textContent (not innerHTML) => safe against XSS
  els.text.textContent = q.text;

  els.choices.innerHTML = '';
  q.choices.forEach(c => {
    const label = document.createElement('label');
    label.className = 'choice';
    label.dataset.id = c.id;

    const input = document.createElement('input');
    input.type = 'radio';
    input.name = 'choice';
    input.value = c.id;
    input.addEventListener('change', () => {
      selected = Number(c.id);
      els.submit.disabled = false;
    });

    const span = document.createElement('span');
    span.textContent = c.text;

    label.append(input, span);
    els.choices.appendChild(label);
  });
}

async function submitAnswer() {
  if (selected === null) return;
  els.submit.disabled = true;

  const res = await fetch('api_answer.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ index: current, choice_id: selected, csrf: CSRF }),
  });
  const r = await res.json();
  if (r.error) { alert(r.error); return; }

  // Lock inputs and color the answers
  els.choices.querySelectorAll('input').forEach(i => (i.disabled = true));
  els.choices.querySelectorAll('.choice').forEach(l => {
    const id = Number(l.dataset.id);
    if (id === r.correct_choice_id) l.classList.add('correct');
    else if (id === selected) l.classList.add('wrong');
  });

  els.feedback.hidden = false;
  els.feedback.textContent = r.correct ? 'Correct ✅' : 'Incorrect ❌';
  els.feedback.className = 'feedback ' + (r.correct ? 'ok' : 'bad');

  finished = r.finished;
  els.submit.hidden = true;
  els.next.hidden = false;
  els.next.textContent = finished ? 'Show result' : 'Next';
}

els.submit.addEventListener('click', submitAnswer);
els.next.addEventListener('click', () => {
  if (finished) { location.href = 'result.html'; return; }
  current++;
  loadQuestion();
});

async function start() {
  const p = new URLSearchParams(location.search);
  const subjectId = p.get('subject');
  const year = p.get('year');
  if (!subjectId || !year) { location.href = 'index.html'; return; }

  const res = await fetch(`api_start.php?subject=${encodeURIComponent(subjectId)}&year=${encodeURIComponent(year)}`);
  const s = await res.json();

  if (!res.ok || s.error) { location.href = 'index.html'; return; }
  if (s.empty) { document.getElementById('emptyBox').hidden = false; return; }

  CSRF = s.csrf;
  document.getElementById('quizBox').hidden = false;
  loadQuestion();
}

start();
