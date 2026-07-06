<?php
/**
 * ai_coach.php — AI Fitness Coach Page
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'ai_coach';
$hasApiKey  = ai_configured();
$aiModel    = ai_model_label();
layout_header('AI Coach', $activePage);
?>

<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem">AI Fitness Coach</h2>
        <p class="text-muted-ft fs-sm mb-0">
            <?= $hasApiKey
                ? 'Powered by ' . htmlspecialchars($aiModel) . ' — asks about your actual data.'
                : 'Manual mode — enter a prompt and write/save your own plan.' ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url() ?>/profile.php" class="btn btn-ghost btn-sm">
            <i class="bi bi-person-gear"></i> My Profile
        </a>
        <button class="btn btn-ghost btn-sm" id="viewPlansBtn" onclick="loadSavedPlans()">
            <i class="bi bi-bookmark-fill"></i> Saved Plans
        </button>
    </div>
</div>

<?php if (!$hasApiKey): ?>
<!-- No API key banner -->
<div class="alert alert-info d-flex align-items-center gap-2 mb-4 animate-fade-in" role="alert">
    <i class="bi bi-info-circle-fill fs-sm"></i>
    <div>
        <strong>Running in Manual Mode</strong> — No AI API key configured.
        Open <code>config.php</code> and paste a key into <code>ANTHROPIC_API_KEY</code> (Claude) or <code>OPENAI_API_KEY</code> to enable AI responses.
        <a href="https://console.anthropic.com/settings/keys" target="_blank" class="ms-1">Get a Claude key →</a>
    </div>
</div>
<?php endif; ?>

<!-- Prompt Suggestions ──────────────────────────────────────── -->
<div class="mb-3 animate-fade-in">
    <p class="fs-xs text-muted-ft fw-600 mb-2 text-uppercase" style="letter-spacing:0.5px">Quick Prompts</p>
    <div class="d-flex flex-wrap gap-2" id="promptSuggestions">
        <?php
        $prompts = [
            '5-day beginner PPL split',
            '2000 kcal high-protein meal plan',
            '3-day full body routine for fat loss',
            'Review my recent progress and give feedback',
            'What should I eat post-workout?',
            'Upper/Lower split for muscle gain',
            '7-day diet plan for muscle gain',
            'How many calories do I need?',
        ];
        foreach ($prompts as $p): ?>
        <button class="btn btn-ghost btn-sm prompt-chip" data-prompt="<?= htmlspecialchars($p) ?>">
            <?= htmlspecialchars($p) ?>
        </button>
        <?php endforeach; ?>
    </div>
</div>

<!-- Main Chat Area ──────────────────────────────────────────── -->
<div class="row g-3">
    <div class="col-12 col-lg-8">
        <!-- Prompt Input -->
        <div class="card mb-3 animate-fade-in">
            <div class="card-body">
                <label class="form-label">Your Prompt</label>
                <textarea id="aiPrompt" class="form-control mb-3" rows="3"
                          placeholder="Ask anything — workout plans, diet plans, progress feedback, supplement advice…"></textarea>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary flex-1" id="askAiBtn">
                        <i class="bi bi-robot me-1"></i>
                        <?= $hasApiKey ? 'Ask AI Coach' : 'Get Response' ?>
                    </button>
                    <button class="btn btn-ghost" id="clearPrompt">Clear</button>
                </div>
            </div>
        </div>

        <!-- AI Response -->
        <div id="aiResponseWrap" style="display:none">
            <div class="card animate-fade-in">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:32px;height:32px;background:linear-gradient(135deg,var(--primary),var(--accent));border-radius:50%;display:flex;align-items:center;justify-content:center">
                                <i class="bi bi-robot" style="color:white;font-size:0.9rem"></i>
                            </div>
                            <div>
                                <div class="fw-600 fs-sm">AI Coach</div>
                                <div class="fs-xs text-muted-ft" id="aiModelLabel"><?= htmlspecialchars($aiModel) ?></div>
                            </div>
                        </div>
                        <div class="d-flex gap-2" id="aiActions" style="display:none!important">
                            <button class="btn btn-outline-primary btn-sm" id="savePlanBtn">
                                <i class="bi bi-bookmark-fill me-1"></i> Save Plan
                            </button>
                            <button class="btn btn-ghost btn-sm" id="copyPlanBtn" title="Copy to clipboard">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Typing indicator -->
                    <div id="aiTyping" class="ai-typing-indicator" style="display:none">
                        <span></span><span></span><span></span>
                        <span class="fs-xs text-muted-ft ms-2">Generating response…</span>
                    </div>

                    <!-- Response text -->
                    <div id="aiResponseText" class="ai-message" style="display:none"></div>
                </div>
            </div>
        </div>

        <!-- Manual Plan Editor (shown when no API key OR after AI response in manual mode) -->
        <div id="manualPlanWrap" class="card mt-3 <?= $hasApiKey ? 'd-none' : '' ?> animate-fade-in">
            <div class="card-body">
                <div class="section-title mb-3">
                    <i class="bi bi-pencil-square"></i>
                    <?= $hasApiKey ? 'Edit & Save Plan' : 'Manual Plan Editor' ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">Plan Title</label>
                    <input type="text" id="planTitle" class="form-control" placeholder="e.g. My PPL Workout Plan">
                </div>
                <div class="mb-3">
                    <label class="form-label">Plan Type</label>
                    <select id="planType" class="form-select">
                        <option value="workout">Workout Plan</option>
                        <option value="diet">Diet Plan</option>
                        <option value="general">General</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Plan Content</label>
                    <textarea id="planContent" class="form-control" rows="10"
                              placeholder="Write your plan here…" style="font-family:monospace;font-size:0.85rem"></textarea>
                </div>
                <button class="btn btn-primary" id="savePlanManualBtn">
                    <i class="bi bi-bookmark-fill me-1"></i> Save Plan
                </button>
            </div>
        </div>
    </div>

    <!-- Saved Plans Sidebar -->
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="section-title mb-3"><i class="bi bi-bookmark-fill"></i> Saved Plans</div>
                <div id="savedPlansList">
                    <div class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Plan Detail Modal ───────────────────────────────────────── -->
<div class="modal fade" id="planDetailModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="planDetailTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre id="planDetailContent" style="white-space:pre-wrap;font-family:inherit;font-size:0.875rem;color:var(--text)"></pre>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>/assets/js/ai_coach.js"></script>
<?php layout_footer(); ?>
