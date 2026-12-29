<?php
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Flash messages
$successMessage = null;
$errorMessage = null;
if (!empty($_SESSION['flash_success'])) {
    $successMessage = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    $errorMessage = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

$courses = [];
$students = [];
$quizzes = [];
$editQuiz = null;

try {
    $stmt = $pdo->query('SELECT idCours, titre, typeContenu, fichier FROM cours ORDER BY dateAjout DESC, idCours DESC');
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Failed loading courses for quiz page: ' . $e->getMessage());
}

try {
    $stmt = $pdo->query("SELECT DISTINCT classe FROM eleve WHERE classe IS NOT NULL AND classe != '' ORDER BY classe ASC");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Failed loading classes for quiz page: ' . $e->getMessage());
}

try {
    $stmt = $pdo->query("SELECT q.*, c.titre AS cours_titre FROM quiz q LEFT JOIN cours c ON c.idCours = q.idCours ORDER BY q.created_at DESC, q.idQuiz DESC");
    $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // table might not exist yet (migration not executed)
    error_log('Failed loading quizzes: ' . $e->getMessage());
}

if (!empty($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare('SELECT q.*, c.titre AS cours_titre FROM quiz q LEFT JOIN cours c ON c.idCours = q.idCours WHERE q.idQuiz = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $editQuiz = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log('Failed loading edit quiz: ' . $e->getMessage());
    }
}

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$editQuizPayload = null;
if (!empty($editQuiz['questions_json'])) {
    // Certains quiz générés sont une simple liste avec d'autres noms de champs
    $decoded = json_decode($editQuiz['questions_json'], true);
    $editQuizPayload = is_array($decoded) && isset($decoded['questions']) ? $decoded : ['title' => $editQuiz['titre']];
    $editQuizPayload['questions'] = eb_quiz_questions($editQuiz['questions_json']);
}
?>

<div class="content<?= (isset($currentPage) && $currentPage==='quiz') ? ' active' : '' ?>" id="page-quiz">
  <?php if (!empty($successMessage)): ?>
    <div class="alert-item success" style="margin-bottom:16px">
      <div class="alert-icon" style="background:rgba(16,185,129,.12);color:var(--success)"><i class="fas fa-check"></i></div>
      <div style="flex:1">
        <div class="alert-title" style="color:var(--success)">Succès</div>
        <div class="alert-msg"><?= h($successMessage) ?></div>
      </div>
    </div>
  <?php endif; ?>
  <?php if (!empty($errorMessage)): ?>
    <div class="alert-item danger" style="margin-bottom:16px">
      <div class="alert-icon" style="background:rgba(239,68,68,.12);color:var(--danger)"><i class="fas fa-exclamation-triangle"></i></div>
      <div style="flex:1">
        <div class="alert-title" style="color:var(--danger)">Erreur</div>
        <div class="alert-msg"><?= h($errorMessage) ?></div>
      </div>
    </div>
  <?php endif; ?>

  <div class="section-header">
    <div>
      <div class="section-title">Quiz (AI)</div>
      <div class="section-subtitle">Générer depuis un cours (PDF/TXT/MD), éditer puis publier / assigner aux élèves</div>
    </div>
    <?php if ($editQuiz): ?>
      <a class="btn btn-secondary" href="?page=quiz"><i class="fas fa-times"></i> Quitter l'édition</a>
    <?php endif; ?>
  </div>

  <div class="card" style="margin-bottom:24px">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-magic"></i> Générer et éditer</div>
      <div style="display:flex;gap:8px;align-items:center">
        <span id="quiz-ai-status" style="font-size:.85rem;color:var(--text3)"></span>
      </div>
    </div>
    <div class="card-body">
      <?php if (empty($courses)): ?>
        <div style="padding:10px 12px;color:var(--text2)">Aucun cours trouvé. Ajoutez d'abord un cours dans <a href="?page=education" style="color:var(--accent);text-decoration:none">Éducation</a>.</div>
      <?php endif; ?>

      <div class="form-row" style="grid-template-columns: 1.4fr .6fr;align-items:end">
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label" for="ai-idCours">Cours source</label>
          <select id="ai-idCours" class="form-control">
            <option value="">— Sélectionner un cours —</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int)$c['idCours'] ?>" data-type="<?= h($c['typeContenu'] ?? '') ?>">
                <?= h(($c['titre'] ?? '') . ' — ' . ($c['typeContenu'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div style="font-size:.75rem;color:var(--text3);margin-top:6px">Support AI: PDF/TXT/MD/PPTX. Pour vidéo/audio: ajouter une transcription (à venir).</div>
        </div>

        <div class="form-group" style="margin-bottom:0">
          <label class="form-label" for="ai-n">Questions</label>
          <input id="ai-n" class="form-control" type="number" min="1" max="30" value="8" />
        </div>
      </div>

      <div style="height:12px"></div>

      <div style="display:flex;justify-content:flex-end">
        <button id="btn-generate" class="btn btn-primary">
          <i class="fas fa-bolt"></i> Générer
        </button>
      </div>

      <div style="height:16px"></div>

      <form method="post" id="quiz-save-form">
        <?php if ($editQuiz): ?>
          <input type="hidden" name="update_quiz" value="<?= (int)$editQuiz['idQuiz'] ?>" />
        <?php else: ?>
          <input type="hidden" name="add_quiz" value="1" />
        <?php endif; ?>

        <input type="hidden" name="idCours" id="form-idCours" value="<?= $editQuiz ? (int)$editQuiz['idCours'] ?: '' : '' ?>" />
        <input type="hidden" name="questions_json" id="questions_json" value="" />

        <div class="form-row">
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label" for="quiz-titre">Titre</label>
            <input class="form-control" type="text" name="titre" id="quiz-titre" value="<?= h($editQuiz['titre'] ?? '') ?>" placeholder="Titre du quiz" />
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label" for="quiz-status">Statut</label>
            <select class="form-control" name="status" id="quiz-status">
              <option value="draft" <?= (($editQuiz['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Brouillon</option>
              <option value="published" <?= (($editQuiz['status'] ?? '') === 'published') ? 'selected' : '' ?>>Publié</option>
            </select>
          </div>
        </div>

        <div class="form-group" style="margin-top:12px">
          <label class="form-label" for="quiz-description">Description (optionnel)</label>
          <textarea class="form-control" name="description" id="quiz-description" style="min-height:70px" placeholder="Description..."><?= h($editQuiz['description'] ?? '') ?></textarea>
        </div>

        <div style="margin-top:14px">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <div style="font-weight:700;color:var(--text)">Questions</div>
            <button type="button" class="btn btn-secondary btn-sm" id="btn-add-question"><i class="fas fa-plus"></i> Ajouter question</button>
          </div>

          <div id="quiz-questions"></div>

          <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:14px">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
          </div>
        </div>
      </form>

    </div>
  </div>

  <div class="grid-2" style="gap:24px">
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-list"></i> Quizzes enregistrés</div>
      </div>
      <div class="card-body">
        <?php if (empty($quizzes)): ?>
          <div style="padding:10px 12px;color:var(--text2)">Aucun quiz enregistré.</div>
        <?php else: ?>
          <div class="table-wrap" style="max-height:420px;overflow:auto">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Titre</th>
                  <th>Statut</th>
                  <th>Cours</th>
                  <th>Date</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($quizzes as $q): ?>
                  <tr>
                    <td style="font-family:monospace"><?= (int)$q['idQuiz'] ?></td>
                    <td style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($q['titre'] ?? '') ?></td>
                    <td>
                      <?php if (($q['status'] ?? '') === 'published'): ?>
                        <span class="badge green">Publié</span>
                      <?php else: ?>
                        <span class="badge yellow">Brouillon</span>
                      <?php endif; ?>
                    </td>
                    <td style="max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($q['cours_titre'] ?? '—') ?></td>
                    <td style="font-size:.82rem;color:var(--text2)"><?= !empty($q['created_at']) ? h(date('d/m/Y H:i', strtotime($q['created_at']))) : '—' ?></td>
                    <td style="white-space:nowrap">
                      <a class="btn btn-secondary btn-sm" href="?page=quiz&edit=<?= (int)$q['idQuiz'] ?>"><i class="fas fa-edit"></i></a>

                      <form method="post" style="display:inline">
                        <input type="hidden" name="idQuiz" value="<?= (int)$q['idQuiz'] ?>" />
                        <button class="btn btn-secondary btn-sm" type="submit" name="set_quiz_status" value="<?= (($q['status'] ?? '') === 'published') ? 'draft' : 'published' ?>">
                          <i class="fas <?= (($q['status'] ?? '') === 'published') ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                        </button>
                      </form>

                      <form method="post" style="display:inline" onsubmit="return confirm('Supprimer ce quiz ?');">
                        <button class="btn btn-danger btn-sm" type="submit" name="delete_quiz" value="<?= (int)$q['idQuiz'] ?>">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-users"></i> Assigner à une classe</div>
      </div>
      <div class="card-body">
        <?php if (empty($quizzes) || empty($classes)): ?>
          <div style="padding:10px 12px;color:var(--text2)">Ajoutez au moins 1 quiz et 1 classe contenant des élèves pour pouvoir assigner.</div>
        <?php else: ?>
          <form method="post">
            <input type="hidden" name="assign_quiz" value="1" />

            <div class="form-group">
              <label class="form-label">Quiz</label>
              <select class="form-control" name="idQuiz">
              <option value="">— Sélectionner un quiz —</option>
              <?php foreach ($quizzes as $q): ?>
                <option value="<?= (int)$q['idQuiz'] ?>"><?= h('#' . (int)$q['idQuiz'] . ' — ' . ($q['titre'] ?? '') . ' (' . ($q['status'] ?? 'draft') . ')') ?></option>
              <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Classe</label>
              <select class="form-control" name="classe" required>
                <option value="">— Sélectionner une classe —</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= h($c['classe']) ?>">
                    <?= h($c['classe']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="display:flex;justify-content:flex-end;margin-top:12px">
              <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Assigner</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="card" style="margin-top:20px">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-user-minus"></i> Retirer une assignation</div>
      </div>
      <div class="card-body">
        <?php if (empty($quizzes) || empty($classes)): ?>
          <div style="padding:10px 12px;color:var(--text2)">Aucune assignation à retirer.</div>
        <?php else: ?>
          <form method="post" onsubmit="return confirm('Retirer les assignations de cette classe ?')">
            <input type="hidden" name="unassign_quiz" value="1" />
            <div class="form-group">
              <label class="form-label">Quiz</label>
              <select class="form-control" name="idQuiz" required>
                <option value="">— Sélectionner un quiz —</option>
                <?php foreach ($quizzes as $q): ?>
                  <option value="<?= (int)$q['idQuiz'] ?>"><?= h('#' . (int)$q['idQuiz'] . ' — ' . ($q['titre'] ?? '')) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Classe</label>
              <select class="form-control" name="classe" required>
                <option value="">— Sélectionner une classe —</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= h($c['classe']) ?>"><?= h($c['classe']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:12px">
              <button class="btn btn-danger" type="submit"><i class="fas fa-user-minus"></i> Retirer assignations</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<script>
(function(){
  const editPayload = <?php echo eb_js($editQuizPayload); ?>;

  const state = {
    quiz: editPayload || null,
  };

  const elStatus = document.getElementById('quiz-ai-status');
  const elQuestions = document.getElementById('quiz-questions');
  const elHidden = document.getElementById('questions_json');
  const elTitre = document.getElementById('quiz-titre');
  const elDesc = document.getElementById('quiz-description');
  const elFormIdCours = document.getElementById('form-idCours');

  const elCourseSelect = document.getElementById('ai-idCours');
  const elN = document.getElementById('ai-n');
  const btnGenerate = document.getElementById('btn-generate');
  const btnAddQ = document.getElementById('btn-add-question');

  function setStatus(msg, type){
    if(!elStatus) return;
    elStatus.textContent = msg || '';
    elStatus.style.color = type==='error' ? 'var(--danger)' : type==='ok' ? 'var(--success)' : 'var(--text3)';
  }

  function ensureQuiz(){
    if(!state.quiz){
      state.quiz = { title: '', questions: [], meta: { language: 'fr' } };
    }
    if(!Array.isArray(state.quiz.questions)) state.quiz.questions = [];
  }

  function mkChoiceInput(qi, ci, value){
    const wrap = document.createElement('div');
    wrap.style.display = 'grid';
    wrap.style.gridTemplateColumns = '22px 1fr';
    wrap.style.gap = '10px';
    wrap.style.alignItems = 'center';

    const badge = document.createElement('div');
    badge.className = 'badge blue';
    badge.style.justifySelf = 'start';
    badge.textContent = String.fromCharCode(65 + ci);

    const input = document.createElement('input');
    input.className = 'form-control';
    input.type = 'text';
    input.value = value || '';
    input.addEventListener('input', () => {
      ensureQuiz();
      state.quiz.questions[qi].choices[ci] = input.value;
      syncHidden();
    });

    wrap.appendChild(badge);
    wrap.appendChild(input);
    return wrap;
  }

  function render(){
    ensureQuiz();

    elQuestions.innerHTML = '';

    state.quiz.questions.forEach((q, idx) => {
      const card = document.createElement('div');
      card.className = 'alert-item info';
      card.style.marginBottom = '10px';

      const icon = document.createElement('div');
      icon.className = 'alert-icon';
      icon.style.background = 'var(--surface3)';
      icon.style.color = 'var(--accent2)';
      icon.innerHTML = '<i class="fas fa-question-circle"></i>';

      const body = document.createElement('div');
      body.style.flex = '1';

      const head = document.createElement('div');
      head.style.display = 'flex';
      head.style.justifyContent = 'space-between';
      head.style.alignItems = 'center';
      head.style.marginBottom = '8px';

      const title = document.createElement('div');
      title.style.fontWeight = '800';
      title.style.color = 'var(--text)';
      title.textContent = 'Question ' + (idx + 1);

      const btnDel = document.createElement('button');
      btnDel.type = 'button';
      btnDel.className = 'btn btn-danger btn-sm';
      btnDel.innerHTML = '<i class="fas fa-trash"></i>';
      btnDel.addEventListener('click', () => {
        ensureQuiz();
        state.quiz.questions.splice(idx, 1);
        render();
        syncHidden();
      });

      head.appendChild(title);
      head.appendChild(btnDel);

      const qInput = document.createElement('textarea');
      qInput.className = 'form-control';
      qInput.style.width = '100%';
      qInput.style.minHeight = '60px';
      qInput.value = q.question || '';
      qInput.addEventListener('input', () => {
        ensureQuiz();
        state.quiz.questions[idx].question = qInput.value;
        syncHidden();
      });

      const choices = Array.isArray(q.choices) ? q.choices : ['', '', '', ''];
      while(choices.length < 4) choices.push('');
      state.quiz.questions[idx].choices = choices.slice(0,4);

      const grid = document.createElement('div');
      grid.className = 'form-row';
      grid.style.marginTop = '10px';

      for(let ci=0; ci<4; ci++){
        grid.appendChild(mkChoiceInput(idx, ci, choices[ci]));
      }

      const row = document.createElement('div');
      row.className = 'form-row';
      row.style.marginTop = '10px';

      const ansWrap = document.createElement('div');
      const ansLabel = document.createElement('div');
      ansLabel.textContent = 'Bonne réponse';
      ansLabel.className = 'form-label';
      const ansSel = document.createElement('select');
      ansSel.className = 'form-control';
      ansSel.style.width = '100%';
      for(let ci=0; ci<4; ci++){
        const opt = document.createElement('option');
        opt.value = String(ci);
        opt.textContent = String.fromCharCode(65 + ci);
        ansSel.appendChild(opt);
      }
      const ai = Number.isInteger(q.answer_index) ? q.answer_index : 0;
      ansSel.value = String(Math.max(0, Math.min(3, ai)));
      state.quiz.questions[idx].answer_index = parseInt(ansSel.value, 10);
      ansSel.addEventListener('change', () => {
        ensureQuiz();
        state.quiz.questions[idx].answer_index = parseInt(ansSel.value, 10);
        syncHidden();
      });
      ansWrap.appendChild(ansLabel);
      ansWrap.appendChild(ansSel);

      const expWrap = document.createElement('div');
      const expLabel = document.createElement('div');
      expLabel.textContent = 'Explication (optionnel)';
      expLabel.className = 'form-label';
      const exp = document.createElement('textarea');
      exp.className = 'form-control';
      exp.style.width = '100%';
      exp.style.minHeight = '44px';
      exp.value = q.explanation || '';
      exp.addEventListener('input', () => {
        ensureQuiz();
        state.quiz.questions[idx].explanation = exp.value;
        syncHidden();
      });
      expWrap.appendChild(expLabel);
      expWrap.appendChild(exp);

      row.appendChild(ansWrap);
      row.appendChild(expWrap);

      body.appendChild(head);
      body.appendChild(qInput);
      body.appendChild(grid);
      body.appendChild(row);

      card.appendChild(icon);
      card.appendChild(body);

      elQuestions.appendChild(card);
    });

    syncHidden();
  }

  function syncHidden(){
    ensureQuiz();
    // Keep JSON title in sync with the text input
    if (elTitre) state.quiz.title = elTitre.value || state.quiz.title || '';
    if (elHidden) elHidden.value = JSON.stringify(state.quiz);
  }

  btnAddQ?.addEventListener('click', () => {
    ensureQuiz();
    state.quiz.questions.push({
      type: 'mcq',
      question: '',
      choices: ['', '', '', ''],
      answer_index: 0,
      explanation: ''
    });
    render();
  });

  btnGenerate?.addEventListener('click', async () => {
    const idCours = parseInt(elCourseSelect?.value || '0', 10);
    const n = parseInt(elN?.value || '8', 10);
    if(!idCours){
      setStatus('Sélectionnez un cours.', 'error');
      return;
    }

    setStatus('Génération en cours…', '');
    btnGenerate.disabled = true;
    try {
      const resp = await fetch('./api/quiz-generate.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ idCours, n, mode: 'auto' })
      });
      const raw = await resp.text();
      let data = null;
      try { data = JSON.parse(raw); } catch(e) { data = null; }

      if(!resp.ok){
        const msg = (data && data.message) ? data.message : ('HTTP ' + resp.status);
        const extra = (!data && raw) ? (' — ' + raw.slice(0, 180)) : '';
        setStatus(msg + extra, 'error');
        return;
      }
      if(!data){
        const snippet = raw ? raw.slice(0, 220) : '(body vide)';
        setStatus('Réponse serveur non-JSON via ./api/quiz-generate.php (HTTP ' + resp.status + '): ' + snippet, 'error');
        return;
      }
      if(!data || !data.success){
        setStatus((data && data.message) ? data.message : 'Erreur génération', 'error');
        return;
      }
      state.quiz = data.quiz;
      if (elTitre && !elTitre.value) elTitre.value = (state.quiz.title || '');
      if (elFormIdCours) elFormIdCours.value = String(idCours);
      setStatus('Quiz généré. Vous pouvez éditer puis enregistrer.', 'ok');
      render();
    } catch (e) {
      setStatus('Erreur réseau ou serveur.', 'error');
    } finally {
      btnGenerate.disabled = false;
    }
  });

  document.getElementById('quiz-save-form')?.addEventListener('submit', (e) => {
    ensureQuiz();
    if(!elTitre || (elTitre.value || '').trim() === ''){
      e.preventDefault();
      setStatus('Titre requis avant enregistrement.', 'error');
      return;
    }
    if(!state.quiz.questions || state.quiz.questions.length < 1){
      e.preventDefault();
      setStatus('Ajoutez au moins 1 question.', 'error');
      return;
    }
    syncHidden();
  });

  // Initialize editor if editing
  if(state.quiz){
    if (elTitre && !elTitre.value) elTitre.value = state.quiz.title || '';
    render();
    setStatus('Mode édition: vous pouvez modifier puis enregistrer.', '');
  } else {
    // Create an empty quiz so the admin can manually add questions
    state.quiz = { title: '', questions: [], meta: { language: 'fr' } };
    render();
  }
})();
</script>
