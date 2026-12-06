(async function () {
  const res = await fetch('api_result.php');
  if (!res.ok) { location.href = 'index.html'; return; }  // no finished quiz
  const r = await res.json();

  document.getElementById('score').textContent = r.percent + '%';
  document.getElementById('score').classList.add(r.percent >= 50 ? 'ok' : 'bad');
  document.getElementById('summary').textContent = `${r.correct} / ${r.total} correct`;
  document.getElementById('correct').textContent = r.correct;
  document.getElementById('wrong').textContent = r.wrong;
  document.getElementById('total').textContent = r.total;
})();
