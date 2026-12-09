<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/Database.php';

// 1. Récupérer l'ID du quiz
$quiz_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if (!$quiz_id) {
    exit("Quiz invalide.");
}

// 2. Récupérer les informations du quiz
$stmt = $pdo->prepare("SELECT * FROM quiz WHERE id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) {
    exit("Quiz introuvable.");
}

// 3. Récupérer les questions
$stmt = $pdo->prepare("
    SELECT id, text
    FROM questions
    WHERE quiz_id = ?
    ORDER BY id ASC
");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Récupérer les réponses de chaque question
$stmtRep = $pdo->prepare("
    SELECT id, text
    FROM reponses
    WHERE question_id = ?
    ORDER BY id ASC
");

foreach ($questions as &$question) {
    $stmtRep->execute([$question['id']]);
    $question['reponses'] = $stmtRep->fetchAll(PDO::FETCH_ASSOC);
}
unset($question);

// 5. Préparer les variables d'affichage APRÈS récupération des données
$quizIdSafe = (int) $quiz_id;
$titreSafe  = htmlspecialchars($quiz['titre'] ?? 'Quiz', ENT_QUOTES, 'UTF-8');
$descSafe   = nl2br(htmlspecialchars($quiz['description'] ?? '', ENT_QUOTES, 'UTF-8'));
$erreur     = $_GET['erreur'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titreSafe ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require_once __DIR__ . '/header.php'; ?>

    <main class="main-quiz-unique">
        <form
            id="formPasserQuiz"
            action="../api/passer_quiz.php?id=<?= $quizIdSafe ?>"
            method="POST"
            data-quiz-id="<?= $quizIdSafe ?>"
            novalidate
        >
            <input type="hidden" name="quiz_id" value="<?= $quizIdSafe ?>">

            <div class="quiz-titre-section">
                <h1><?= $titreSafe ?></h1>
                <p><?= $descSafe ?></p>
            </div>

            <hr class="quiz-divider">

            <?php if ($erreur === 'incomplet'): ?>
                <p class="erreur" role="alert">Veuillez répondre à toutes les questions avant de soumettre.</p>
            <?php elseif ($erreur === 'invalide'): ?>
                <p class="erreur" role="alert">Une ou plusieurs réponses soumises sont invalides. Veuillez réessayer.</p>
            <?php endif; ?>

            <div class="quiz-questions-container">
                <?php if (empty($questions)): ?>
                    <p class="etat-vide">Ce quiz ne contient pas encore de questions.</p>
                <?php else: ?>
                    <?php foreach ($questions as $index => $q): ?>
                        <?php $qIdSafe = (int) $q['id']; ?>
                        <div class="question-block" data-question-id="<?= $qIdSafe ?>">
                            <h3 class="question-intitule">
                                Question <?= (int) $index + 1 ?> : <?= htmlspecialchars($q['text'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <div class="options-reponses">
                                <?php foreach ($q['reponses'] ?? [] as $rep): ?>
                                    <?php $repIdSafe = (int) $rep['id']; ?>
                                    <label class="option-label">
                                        <input
                                            type="radio"
                                            name="reponses[<?= $qIdSafe ?>]"
                                            value="<?= $repIdSafe ?>"
                                        >
                                        <span><?= htmlspecialchars($rep['text'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <p class="erreur erreur-question-msg" id="erreur-question-<?= $qIdSafe ?>" role="alert"></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <p class="erreur" id="erreur-global" role="alert"></p>

            <?php if (!empty($questions)): ?>
                <div class="form-actions">
                    <button type="submit" id="btnSoumettreQuiz" class="btn-soumettre">Soumettre le quiz</button>
                </div>
            <?php endif; ?>
        </form>
    </main>

    <script>
        (function () {
            const form = document.getElementById('formPasserQuiz');
            if (!form) return;

            const erreurGlobal = document.getElementById('erreur-global');
            const submitBtn = document.getElementById('btnSoumettreQuiz');
            const questionBlocks = form.querySelectorAll('.question-block');
            const quizId = Number(form.getAttribute('data-quiz-id'));

            function reinitialiserErreurs() {
                if (erreurGlobal) {
                    erreurGlobal.textContent = '';
                }
                questionBlocks.forEach((block) => {
                    block.classList.remove('erreur-question');
                    const qId = block.getAttribute('data-question-id');
                    const msgEl = document.getElementById(`erreur-question-${qId}`);
                    if (msgEl) {
                        msgEl.textContent = '';
                    }
                });
            }

            questionBlocks.forEach((block) => {
                block.addEventListener('change', () => {
                    block.classList.remove('erreur-question');
                    const qId = block.getAttribute('data-question-id');
                    const msgEl = document.getElementById(`erreur-question-${qId}`);
                    if (msgEl) {
                        msgEl.textContent = '';
                    }
                });
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                reinitialiserErreurs();

                if (!Number.isInteger(quizId) || quizId <= 0) {
                    if (erreurGlobal) {
                        erreurGlobal.textContent = "Identifiant du quiz invalide.";
                    }
                    return;
                }

                let toutesRepondues = true;
                const reponses = {};

                questionBlocks.forEach((block) => {
                    const qId = block.getAttribute('data-question-id');
                    const selector = `input[name="reponses[${CSS.escape(qId)}]"]`;
                    const checkedRadio = block.querySelector(`${selector}:checked`);

                    if (!checkedRadio) {
                        toutesRepondues = false;
                        block.classList.add('erreur-question');
                        const msgEl = document.getElementById(`erreur-question-${qId}`);
                        if (msgEl) {
                            msgEl.textContent = 'Veuillez sélectionner une réponse.';
                        }
                    } else {
                        reponses[qId] = Number(checkedRadio.value);
                    }
                });

                if (!toutesRepondues) {
                    if (erreurGlobal) {
                        erreurGlobal.textContent = 'Veuillez répondre à toutes les questions avant de soumettre.';
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                }

                try {
                    const response = await fetch(`../api/passer_quiz.php?id=${encodeURIComponent(quizId)}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            quiz_id: quizId,
                            reponses: reponses
                        })
                    });

                    const responseText = await response.text();
                    console.log("HTTP Status:", response.status);
                    console.log("Réponse du serveur:", responseText);

                    let result;
                    try {
                        result = JSON.parse(responseText);
                    } catch (error) {
                        throw new Error("Le serveur n'a pas retourné un JSON valide : " + responseText);
                    }

                    if (!response.ok || !result.success) {
                        if (result.erreurs && typeof result.erreurs === 'object') {
                            Object.entries(result.erreurs).forEach(([cle, texteErreur]) => {
                                const match = cle.match(/^question_(\d+)$/);
                                if (match) {
                                    const qId = match[1];
                                    const block = form.querySelector(`.question-block[data-question-id="${CSS.escape(qId)}"]`);
                                    if (block) {
                                        block.classList.add('erreur-question');
                                    }
                                    const msgEl = document.getElementById(`erreur-question-${qId}`);
                                    if (msgEl) {
                                        msgEl.textContent = texteErreur;
                                    }
                                }
                            });
                        }

                        if (erreurGlobal) {
                            erreurGlobal.textContent = result.message || 'Veuillez corriger les erreurs avant de soumettre.';
                        }

                        if (submitBtn) {
                            submitBtn.disabled = false;
                        }
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }

                    if (result.redirect) {
                        window.location.href = result.redirect;
                    }
                } catch (err) {
                    console.error("Erreur lors de la soumission:", err);

                    if (erreurGlobal) {
                        erreurGlobal.textContent = err.message || 'Erreur réseau lors de la soumission du quiz.';
                    }

                    if (submitBtn) {
                        submitBtn.disabled = false;
                    }
                }
            });
        })();
    </script>
</body>
</html>