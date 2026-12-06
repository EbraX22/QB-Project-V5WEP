const spec = document.getElementById('spec');
const year = document.getElementById('year');
const subject = document.getElementById('subject');
const errorBox = document.getElementById('error');

let subjects = [];

// Subject stays locked until BOTH specialization and year are selected
function updateSubjects() {
  subject.innerHTML = '';
  if (!spec.value || !year.value) {
    subject.disabled = true;
    subject.add(new Option('-- Select specialization and year first --', ''));
    return;
  }
  const list = subjects.filter(s =>
    String(s.specialization_id) === spec.value && String(s.academic_year) === year.value);
  if (list.length === 0) {
    subject.disabled = true;
    subject.add(new Option('-- No subjects available --', ''));
    return;
  }
  subject.disabled = false;
  subject.add(new Option('-- Select --', ''));
  list.forEach(s => subject.add(new Option(s.name, s.id)));
}

async function init() {
  try {
    const res = await fetch('api_catalog.php');
    const data = await res.json();
    subjects = data.subjects;

    spec.innerHTML = '';
    spec.add(new Option('-- Select --', ''));
    data.specializations.forEach(s => spec.add(new Option(s.name, s.id)));
  } catch (e) {
    errorBox.hidden = false;
    errorBox.textContent = 'Could not load data. Make sure the server and database are running.';
  }
}

spec.addEventListener('change', updateSubjects);
year.addEventListener('change', updateSubjects);
init();
