<?php
/**
 * Railway-style app project workspace.
 * Opened for Node / Python / Go (and optional PHP/WP overview).
 * Does NOT replace the main account UI — only this page content.
 */
declare(strict_types=1);

$ab_account_page = 'hosting';
$ab_account_title = 'Project';
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';
require_once dirname(__DIR__) . '/includes/aapanel.php';
require_once dirname(__DIR__) . '/includes/projects.php';
require_once dirname(__DIR__) . '/includes/nodejs.php';
require_once dirname(__DIR__) . '/includes/python.php';
require_once dirname(__DIR__) . '/includes/golang.php';
require_once dirname(__DIR__) . '/includes/deploy.php';
require_once dirname(__DIR__) . '/includes/logs.php';
require_once dirname(__DIR__) . '/includes/terminal.php';

$cid = (int) $customer['id'];
$id = (int) ($_GET['id'] ?? 0);
$tab = strtolower(preg_replace('/[^a-z]/', '', (string) ($_GET['tab'] ?? 'overview')) ?? 'overview');

$project = $id > 0 ? ab_project_get($id, $cid) : null;
if (!$project) {
    ab_flash('error', 'Project not found.');
    header('Location: hosting');
    exit;
}

// Set stack / project name / Node+Python runtime actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ab_csrf_check($_POST['csrf'] ?? null)) {
        ab_flash('error', 'Invalid session.');
        header('Location: project?id=' . $id);
        exit;
    }
    if (isset($_POST['set_stack'])) {
        $stack = (string) ($_POST['stack'] ?? 'php');
        $name = trim((string) ($_POST['project_name'] ?? ''));
        if (ab_project_set_stack($id, $cid, $stack, $name !== '' ? $name : null)) {
            ab_flash('success', ab_project_stack_label($stack) . ' project ready.');
            if (strtolower($stack) === 'wordpress') {
                header('Location: ../panel/wp?id=' . $id);
                exit;
            }
            if (strtolower($stack) === 'nodejs') {
                ab_node_scaffold($id, $cid);
                header('Location: project?id=' . $id . '&tab=deploy');
                exit;
            }
            if (strtolower($stack) === 'python') {
                ab_python_scaffold($id, $cid);
                header('Location: project?id=' . $id . '&tab=deploy');
                exit;
            }
            if (strtolower($stack) === 'golang') {
                ab_go_scaffold($id, $cid);
                header('Location: project?id=' . $id . '&tab=deploy');
                exit;
            }
            header('Location: project?id=' . $id . '&tab=overview');
            exit;
        }
        ab_flash('error', 'Could not set runtime.');
        header('Location: project?id=' . $id);
        exit;
    }
    if (isset($_POST['save_settings'])) {
        $name = trim((string) ($_POST['project_name'] ?? ''));
        $stack = (string) ($project['stack'] ?? 'php');
        if (ab_project_set_stack($id, $cid, $stack, $name !== '' ? $name : null)) {
            ab_flash('success', 'Project name saved.');
        }
        if (in_array($stack, ['nodejs', 'python', 'golang'], true)) {
            $map = [
                'nodejs' => ['ab_node_save_settings', 'ab_node_context', 'ab_node_save_runtime'],
                'python' => ['ab_python_save_settings', 'ab_python_context', 'ab_python_save_runtime'],
                'golang' => ['ab_go_save_settings', 'ab_go_context', 'ab_go_save_runtime'],
            ];
            [$saveFn, $ctxFn, $rtFn] = $map[$stack];
            $r = $saveFn($id, $cid, [
                'start_command' => (string) ($_POST['start_command'] ?? ''),
                'build_command' => (string) ($_POST['build_command'] ?? ''),
                'port' => (int) ($_POST['port'] ?? 0),
            ]);
            if (!empty($r['ok'])) {
                $ctx = $ctxFn($id, $cid);
                if (!empty($ctx['ok'])) {
                    $rt = $ctx['runtime'];
                    $rt['port_locked'] = true;
                    $rtFn($id, $cid, $rt);
                }
                ab_flash('success', 'Runtime settings saved.');
            }
        }
        header('Location: project?id=' . $id . '&tab=settings');
        exit;
    }

    // Node.js actions
    $nodeActions = ['node_scaffold', 'node_build', 'node_start', 'node_stop', 'node_restart', 'node_save_env', 'node_refresh_status'];
    foreach ($nodeActions as $act) {
        if (!isset($_POST[$act])) {
            continue;
        }
        set_time_limit(300);
        $redirTab = 'deploy';
        if ($act === 'node_save_env') {
            $result = ab_node_save_env($id, $cid, (string) ($_POST['env_text'] ?? ''));
            $redirTab = 'variables';
        } elseif ($act === 'node_scaffold') {
            $result = ab_node_scaffold($id, $cid);
        } elseif ($act === 'node_build') {
            $result = ab_node_build($id, $cid);
        } elseif ($act === 'node_start') {
            $result = ab_node_start($id, $cid);
        } elseif ($act === 'node_stop') {
            $result = ab_node_stop($id, $cid);
        } elseif ($act === 'node_restart') {
            $result = ab_node_restart($id, $cid);
        } elseif ($act === 'node_refresh_status') {
            $result = ab_node_status($id, $cid);
            $redirTab = (string) ($_POST['return_tab'] ?? 'overview');
        } else {
            $result = ['ok' => false, 'error' => 'Unknown action'];
        }
        if (!empty($result['ok'])) {
            ab_flash('success', $result['message'] ?? ($result['status'] ?? 'Done'));
        } else {
            ab_flash('error', $result['error'] ?? 'Action failed');
        }
        header('Location: project?id=' . $id . '&tab=' . rawurlencode($redirTab));
        exit;
    }

    // Python actions
    $pyActions = ['py_scaffold', 'py_build', 'py_start', 'py_stop', 'py_restart', 'py_save_env', 'py_refresh_status'];
    foreach ($pyActions as $act) {
        if (!isset($_POST[$act])) {
            continue;
        }
        set_time_limit(300);
        $redirTab = 'deploy';
        if ($act === 'py_save_env') {
            $result = ab_python_save_env($id, $cid, (string) ($_POST['env_text'] ?? ''));
            $redirTab = 'variables';
        } elseif ($act === 'py_scaffold') {
            $result = ab_python_scaffold($id, $cid);
        } elseif ($act === 'py_build') {
            $result = ab_python_build($id, $cid);
        } elseif ($act === 'py_start') {
            $result = ab_python_start($id, $cid);
        } elseif ($act === 'py_stop') {
            $result = ab_python_stop($id, $cid);
        } elseif ($act === 'py_restart') {
            $result = ab_python_restart($id, $cid);
        } elseif ($act === 'py_refresh_status') {
            $result = ab_python_status($id, $cid);
            $redirTab = (string) ($_POST['return_tab'] ?? 'overview');
        } else {
            $result = ['ok' => false, 'error' => 'Unknown action'];
        }
        if (!empty($result['ok'])) {
            ab_flash('success', $result['message'] ?? ($result['status'] ?? 'Done'));
        } else {
            ab_flash('error', $result['error'] ?? 'Action failed');
        }
        header('Location: project?id=' . $id . '&tab=' . rawurlencode($redirTab));
        exit;
    }

    // Go actions
    $goActions = ['go_scaffold', 'go_build', 'go_start', 'go_stop', 'go_restart', 'go_save_env', 'go_refresh_status'];
    foreach ($goActions as $act) {
        if (!isset($_POST[$act])) {
            continue;
        }
        set_time_limit(300);
        $redirTab = 'deploy';
        if ($act === 'go_save_env') {
            $result = ab_go_save_env($id, $cid, (string) ($_POST['env_text'] ?? ''));
            $redirTab = 'variables';
        } elseif ($act === 'go_scaffold') {
            $result = ab_go_scaffold($id, $cid);
        } elseif ($act === 'go_build') {
            $result = ab_go_build($id, $cid);
        } elseif ($act === 'go_start') {
            $result = ab_go_start($id, $cid);
        } elseif ($act === 'go_stop') {
            $result = ab_go_stop($id, $cid);
        } elseif ($act === 'go_restart') {
            $result = ab_go_restart($id, $cid);
        } elseif ($act === 'go_refresh_status') {
            $result = ab_go_status($id, $cid);
            $redirTab = (string) ($_POST['return_tab'] ?? 'overview');
        } else {
            $result = ['ok' => false, 'error' => 'Unknown action'];
        }
        if (!empty($result['ok'])) {
            ab_flash('success', $result['message'] ?? ($result['status'] ?? 'Done'));
        } else {
            ab_flash('error', $result['error'] ?? 'Action failed');
        }
        header('Location: project?id=' . $id . '&tab=' . rawurlencode($redirTab));
        exit;
    }

    // ZIP deploy
    if (isset($_POST['deploy_zip'])) {
        set_time_limit(300);
        $file = $_FILES['zip_file'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            ab_flash('error', 'Choose a ZIP file to upload.');
            header('Location: project?id=' . $id . '&tab=deploy');
            exit;
        }
        $bin = (string) file_get_contents((string) $file['tmp_name']);
        $result = ab_deploy_zip($id, $cid, $bin, (string) ($file['name'] ?? 'deploy.zip'), [
            'subdir' => trim((string) ($_POST['subdir'] ?? '')),
        ]);
        if (!empty($result['ok'])) {
            ab_flash('success', $result['message'] ?? 'ZIP deployed');
        } else {
            ab_flash('error', $result['error'] ?? 'ZIP deploy failed');
        }
        header('Location: project?id=' . $id . '&tab=deploy');
        exit;
    }

    // Git deploy
    if (isset($_POST['deploy_git'])) {
        set_time_limit(300);
        $result = ab_deploy_git($id, $cid, (string) ($_POST['git_url'] ?? ''), [
            'branch' => (string) ($_POST['git_branch'] ?? 'main'),
            'subdir' => trim((string) ($_POST['subdir'] ?? '')),
            'force' => !empty($_POST['git_force']),
        ]);
        if (!empty($result['ok'])) {
            ab_flash('success', $result['message'] ?? 'Git deploy done');
        } else {
            ab_flash('error', $result['error'] ?? 'Git deploy failed');
        }
        header('Location: project?id=' . $id . '&tab=deploy');
        exit;
    }

    // Redeploy last git
    if (isset($_POST['deploy_redeploy'])) {
        set_time_limit(300);
        $result = ab_deploy_redeploy_last($id, $cid);
        if (!empty($result['ok'])) {
            ab_flash('success', $result['message'] ?? 'Redeployed');
        } else {
            ab_flash('error', $result['error'] ?? 'Redeploy failed');
        }
        header('Location: project?id=' . $id . '&tab=deploy');
        exit;
    }

    // Jailed console
    if (isset($_POST['console_run'])) {
        set_time_limit(60);
        $result = ab_console_run($id, $cid, (string) ($_POST['command'] ?? ''));
        if (!empty($result['ok'])) {
            $_SESSION['ab_console_out'] = (string) ($result['output'] ?? '');
            ab_flash('success', 'Command finished');
        } else {
            ab_flash('error', $result['error'] ?? 'Command failed');
        }
        header('Location: project?id=' . $id . '&tab=terminal');
        exit;
    }
}

$project = ab_project_get($id, $cid);
if (!$project) {
    header('Location: hosting');
    exit;
}

$stack = (string) $project['stack'];
$tabs = ab_project_tabs($stack);
if (!in_array($tab, $tabs, true)) {
    $tab = 'overview';
}

$ab_account_title = (string) $project['display_name'];
$ab_account_crumb = [
    ['label' => 'Hosting', 'href' => 'hosting'],
    ['label' => (string) $project['display_name']],
];

$meta = $project['meta'];
$runtime = is_array($meta['runtime'] ?? null) ? $meta['runtime'] : [];
$ent = is_array($meta['entitlements'] ?? null) ? $meta['entitlements'] : [];
$domain = (string) $project['domain'];
$status = (string) $project['status'];
$needsStack = empty($meta['stack_set_at']) && empty($meta['stack']);
$isNode = ($stack === 'nodejs');
$isPython = ($stack === 'python');
$isGo = ($stack === 'golang');
$isAppCtrl = $isNode || $isPython || $isGo;
// If never explicitly set, still show chooser when user lands with ?choose=1 or app-intent
$showChooser = isset($_GET['choose']) || $needsStack;

// Live process status / logs
$appLogs = null;
$logSource = strtolower(preg_replace('/[^a-z]/', '', (string) ($_GET['log'] ?? 'app')) ?? 'app');
if (!in_array($logSource, ['app', 'access', 'error', 'combined'], true)) {
    $logSource = 'app';
}
if (!$showChooser) {
    if ($isAppCtrl && ($tab === 'overview' || $tab === 'deploy')) {
        if ($isGo) {
            $st = ab_go_status($id, $cid);
        } elseif ($isPython) {
            $st = ab_python_status($id, $cid);
        } else {
            $st = ab_node_status($id, $cid);
        }
        if (!empty($st['port'])) {
            $runtime['port'] = $st['port'];
        }
        if (!empty($st['status'])) {
            $runtime['status'] = $st['status'];
        }
    }
    if ($tab === 'logs') {
        $appLogs = $logSource === 'combined'
            ? ab_logs_combined($id, $cid, 80)
            : ab_logs_fetch($id, $cid, $logSource, 120);
    }
}
$deployHistory = ab_deploy_history($meta);
$gitMeta = is_array($meta['git'] ?? null) ? $meta['git'] : [];
$sshInfo = ab_ssh_info($id, $cid);
$consoleOut = '';
if (!empty($_SESSION['ab_console_out'])) {
    $consoleOut = (string) $_SESSION['ab_console_out'];
    unset($_SESSION['ab_console_out']);
}

require __DIR__ . '/_layout_start.php';

$baseUrl = 'project?id=' . $id;
$statusClass = ab_service_status_badge($status);
$serverIp = ab_aapanel_server_ip();
$appPort = (int) ($runtime['port'] ?? ($isAppCtrl ? ab_node_default_port($id) : 80));
$procStatus = (string) ($runtime['status'] ?? 'unknown');
$envMap = is_array($runtime['env'] ?? null) ? $runtime['env'] : [];
$envText = '';
foreach ($envMap as $ek => $ev) {
    $envText .= $ek . '=' . $ev . "\n";
}
if ($isGo) {
    $procName = ab_go_process_name($id);
    $actScaffold = 'go_scaffold';
    $actBuild = 'go_build';
    $actStart = 'go_start';
    $actStop = 'go_stop';
    $actRestart = 'go_restart';
    $actEnv = 'go_save_env';
    $actStatus = 'go_refresh_status';
    $buildLabel = 'Run build (go build)';
    $defaultStart = './app';
    $defaultBuild = 'go build -o app .';
} elseif ($isPython) {
    $procName = ab_python_process_name($id);
    $actScaffold = 'py_scaffold';
    $actBuild = 'py_build';
    $actStart = 'py_start';
    $actStop = 'py_stop';
    $actRestart = 'py_restart';
    $actEnv = 'py_save_env';
    $actStatus = 'py_refresh_status';
    $buildLabel = 'Run build (venv + pip)';
    $defaultStart = 'python app.py';
    $defaultBuild = 'pip install -r requirements.txt';
} else {
    $procName = $isNode ? ab_node_process_name($id) : '';
    $actScaffold = 'node_scaffold';
    $actBuild = 'node_build';
    $actStart = 'node_start';
    $actStop = 'node_stop';
    $actRestart = 'node_restart';
    $actEnv = 'node_save_env';
    $actStatus = 'node_refresh_status';
    $buildLabel = 'Run build (npm install)';
    $defaultStart = 'npm start';
    $defaultBuild = 'npm install';
}
?>

<style>
    /* Scoped to this page only — does not restyle the whole account */
    .ab-proj-hero {
        border-radius: 5px;
        background: linear-gradient(135deg, #0B0C0A 0%, #1a1f16 50%, #121410 100%);
        border: 1px solid #1e221a;
        color: #e6e9de;
        padding: 1.25rem 1.35rem;
        margin-bottom: 1rem;
    }
    .ab-proj-hero h2 { margin: 0; font-size: 1.35rem; font-weight: 800; letter-spacing: -0.02em; color: #fff; }
    .ab-proj-tabs {
        display: flex; flex-wrap: wrap; gap: 0.25rem;
        border-bottom: 1px solid #e5e7eb;
        margin-bottom: 1.25rem;
        padding-bottom: 0;
    }
    .dark .ab-proj-tabs { border-color: #1e221a; }
    .ab-proj-tab {
        padding: 0.65rem 0.9rem;
        font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
        color: #9ca3af; border-bottom: 2px solid transparent; margin-bottom: -1px;
        text-decoration: none;
    }
    .ab-proj-tab:hover { color: #68714f; }
    .ab-proj-tab.is-active {
        color: #3f4430;
        border-bottom-color: #68714f;
    }
    .dark .ab-proj-tab.is-active { color: #e6e9de; border-bottom-color: #abb295; }
    .ab-proj-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 0.75rem;
    }
    .ab-proj-stat {
        background: #fff; border: 1px solid #eef0f3; border-radius: 5px; padding: 0.9rem 1rem;
    }
    .dark .ab-proj-stat { background: #161a12; border-color: #1e221a; }
    .ab-proj-stat .k { font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: #9ca3af; }
    .ab-proj-stat .v { font-size: 0.95rem; font-weight: 700; margin-top: 0.25rem; color: #111; }
    .dark .ab-proj-stat .v { color: #f5f6f2; }
    .ab-stack-card {
        cursor: pointer; border: 1px solid #e5e7eb; border-radius: 5px; padding: 1rem;
        background: #fff; transition: border-color .15s, box-shadow .15s;
        text-align: left; width: 100%;
    }
    .dark .ab-stack-card { background: #161a12; border-color: #1e221a; color: #e6e9de; }
    .ab-stack-card:hover { border-color: #68714f; box-shadow: 0 4px 20px rgba(0,0,0,.06); }
    .ab-stack-card input { display: none; }
    .ab-stack-card:has(input:checked) { border-color: #68714f; background: #f5f6f2; }
    .dark .ab-stack-card:has(input:checked) { background: #1a2210; }
    .ab-coming {
        border: 1px dashed #d1d5db; border-radius: 5px; padding: 1.5rem; text-align: center;
        color: #9ca3af; font-size: 0.875rem;
    }
    .dark .ab-coming { border-color: #2a3140; }
</style>

                <!-- Project hero (Railway-like) -->
                <div class="ab-proj-hero">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-olive-300/90 mb-1">Project</p>
                            <h2 class="font-fancy truncate"><?= ab_h((string) $project['display_name']) ?></h2>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-[12px]">
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?= ab_h($statusClass) ?>"><?= ab_h($status) ?></span>
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-white/10 text-olive-100"><?= ab_h((string) $project['stack_label']) ?></span>
                                <?php if ($domain !== ''): ?>
                                <span class="text-white/60 font-mono text-[11px] truncate max-w-[16rem]"><?= ab_h($domain) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <a href="hosting#svc-<?= $id ?>" class="text-[11px] font-bold uppercase tracking-wider px-3 py-2 rounded-[5px] border border-white/15 text-white/80 hover:bg-white/5">← Hosting</a>
                            <?php if ($domain !== ''): ?>
                            <a href="https://<?= ab_h($domain) ?>" target="_blank" rel="noopener"
                                class="text-[11px] font-bold uppercase tracking-wider px-3 py-2 rounded-[5px] bg-olive-100 text-olive-950 hover:bg-white">Open site ↗</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($showChooser): ?>
                <!-- Pick / change runtime (Node / Python / Go / PHP / WP) -->
                <div class="max-w-3xl bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 sm:p-6 mb-6">
                    <h3 class="font-fancy font-bold text-lg text-neutral-900 dark:text-white mb-1">What are you building?</h3>
                    <p class="text-sm text-neutral-400 mb-4">Pick a runtime. <strong>Node, Python, and Go</strong> use this app workspace (Railway-style). PHP &amp; WordPress use Hosting tools + a lighter project view.</p>
                    <form method="post" class="space-y-4">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <div>
                            <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Project name</label>
                            <input name="project_name" type="text" value="<?= ab_h((string) $project['display_name']) ?>"
                                class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                placeholder="my-api">
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            <?php
                            $choices = [
                                'nodejs' => ['Node.js', 'APIs, Next.js, Express'],
                                'python' => ['Python', 'Django, FastAPI, Flask'],
                                'golang' => ['Go', 'Binaries & microservices'],
                                'php' => ['PHP', 'Classic sites & apps'],
                                'wordpress' => ['WordPress', 'One-click install + admin login'],
                            ];
                            $i = 0;
                            foreach ($choices as $key => $info):
                                $checked = !empty($meta['stack_set_at'])
                                    ? ($stack === $key)
                                    : ($key === 'nodejs');
                            ?>
                            <label class="ab-stack-card">
                                <input type="radio" name="stack" value="<?= ab_h($key) ?>" <?= $checked ? 'checked' : '' ?>>
                                <span class="block font-bold text-sm text-neutral-900 dark:text-white"><?= ab_h($info[0]) ?></span>
                                <span class="block text-[11px] text-neutral-400 mt-0.5"><?= ab_h($info[1]) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" name="set_stack" value="1"
                            class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-5 py-3 text-xs font-bold uppercase tracking-wider hover:opacity-90">
                            Continue
                        </button>
                    </form>
                </div>
                <?php else: ?>

                <!-- Tabs -->
                <nav class="ab-proj-tabs" aria-label="Project sections">
                    <?php foreach ($tabs as $t):
                        $labels = [
                            'overview' => 'Overview',
                            'wordpress' => 'WordPress',
                            'files' => 'Files',
                            'deploy' => 'Deploy',
                            'variables' => 'Variables',
                            'logs' => 'Logs',
                            'terminal' => 'Terminal',
                            'settings' => 'Settings',
                        ];
                    ?>
                    <a href="<?= ab_h($baseUrl . '&tab=' . $t) ?>"
                        class="ab-proj-tab <?= $tab === $t ? 'is-active' : '' ?>"><?= ab_h($labels[$t] ?? $t) ?></a>
                    <?php endforeach; ?>
                </nav>

                <?php if ($tab === 'wordpress'): ?>
                <script>window.location.replace('../panel/wp?id=<?= (int) $id ?>');</script>
                <p class="text-sm text-neutral-500">Opening WordPress panel… <a class="font-bold text-olive-700 dark:text-olive-300 underline" href="../panel/wp?id=<?= (int) $id ?>">Click here</a></p>

                <?php elseif ($tab === 'files'): ?>
                <script>window.location.replace('../panel/fm-open?id=<?= (int) $id ?>');</script>
                <p class="text-sm text-neutral-500">Opening secure file session… <a class="font-bold text-olive-700 dark:text-olive-300 underline" href="../panel/fm-open?id=<?= (int) $id ?>">Click here</a></p>

                <?php elseif ($tab === 'overview'): ?>
                <div class="ab-proj-grid mb-5">
                    <div class="ab-proj-stat">
                        <div class="k">Status</div>
                        <div class="v capitalize"><?= ab_h($status) ?></div>
                    </div>
                    <div class="ab-proj-stat">
                        <div class="k">Runtime</div>
                        <div class="v"><?= ab_h((string) $project['stack_label']) ?></div>
                    </div>
                    <div class="ab-proj-stat">
                        <div class="k">Region / server</div>
                        <div class="v font-mono text-sm"><?= ab_h($serverIp) ?></div>
                    </div>
                    <div class="ab-proj-stat">
                        <div class="k">Port</div>
                        <div class="v font-mono"><?= (int) ($runtime['port'] ?? ($project['is_app_stack'] ? 3000 : 80)) ?></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 mb-4">
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-2">Domain</p>
                        <?php if ($domain !== ''): ?>
                        <p class="font-semibold text-neutral-900 dark:text-white font-mono text-sm break-all"><?= ab_h($domain) ?></p>
                        <p class="mt-2 text-[12px] text-neutral-400">Point DNS A @ and www → <code class="font-mono"><?= ab_h($serverIp) ?></code></p>
                        <?php else: ?>
                        <p class="text-sm text-neutral-500">No domain connected yet.</p>
                        <?php endif; ?>
                        <a href="hosting#svc-<?= $id ?>" class="inline-block mt-3 text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Manage domain on Hosting →</a>
                    </div>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-2">Plan limits</p>
                        <?php if ($ent !== []): ?>
                        <ul class="text-[13px] text-neutral-600 dark:text-neutral-300 space-y-1">
                            <li><?= (int) ($ent['disk_gb'] ?? 0) ?> GB disk</li>
                            <li><?= (int) ($ent['db_slots'] ?? 0) ?> database(s)</li>
                            <li><?= !empty($ent['create_ftp']) ? 'FTP on' : 'FTP off' ?> · <?= !empty($ent['auto_ssl']) ? 'SSL on' : 'SSL off' ?></li>
                            <?php if (!empty($ent['ssh'])): ?><li>SSH available</li><?php endif; ?>
                        </ul>
                        <?php else: ?>
                        <p class="text-sm text-neutral-400">Limits follow the plan you paid for.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($project['is_app_stack']): ?>
                <?php if ($isAppCtrl): ?>
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 mb-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Process</p>
                            <p class="font-semibold text-neutral-900 dark:text-white capitalize">
                                <?= ab_h($procStatus) ?>
                                <span class="text-neutral-400 font-normal text-sm">· port <?= (int) $appPort ?></span>
                            </p>
                        </div>
                        <form method="post" class="inline">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <input type="hidden" name="return_tab" value="overview">
                            <button type="submit" name="<?= ab_h($actStatus) ?>" value="1" class="text-[11px] font-bold uppercase tracking-wider text-olive-700 dark:text-olive-300 hover:underline">Refresh status</button>
                        </form>
                    </div>
                    <div class="flex flex-wrap gap-2 mb-3">
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <button type="submit" name="<?= ab_h($actStart) ?>" value="1" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2 text-[11px] font-bold uppercase tracking-wider">Start</button>
                        </form>
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <button type="submit" name="<?= ab_h($actRestart) ?>" value="1" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2 text-[11px] font-bold uppercase tracking-wider">Restart</button>
                        </form>
                        <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <button type="submit" name="<?= ab_h($actStop) ?>" value="1" class="rounded-[5px] border border-red-200 dark:border-red-900/40 text-red-700 dark:text-red-300 px-4 py-2 text-[11px] font-bold uppercase tracking-wider">Stop</button>
                        </form>
                    </div>
                    <p class="text-[12px] text-neutral-500 leading-relaxed">
                        App listens on <code class="font-mono">0.0.0.0:<?= (int) $appPort ?></code> (PM2 if installed, else background process).
                        Point a reverse proxy / aaPanel proxy from your domain to this port for public HTTPS.
                    </p>
                </div>
                <?php endif; ?>
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-2">Workspace</p>
                    <p class="text-sm text-neutral-600 dark:text-neutral-300 leading-relaxed mb-3">
                        <?php if ($isNode): ?>
                        Node.js project: scaffold, npm install, env vars, and start/stop from Deploy.
                        <?php elseif ($isPython): ?>
                        Python project: venv, requirements.txt, env vars, and start/stop from Deploy.
                        <?php elseif ($isGo): ?>
                        Go project: scaffold main.go, <code class="font-mono">go build -o app</code>, env vars, and start/stop from Deploy.
                        <?php else: ?>
                        App workspace (Railway-style). Deploy and variables for this runtime.
                        <?php endif; ?>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <a href="<?= ab_h($baseUrl . '&tab=deploy') ?>" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Deploy</a>
                        <a href="<?= ab_h($baseUrl . '&tab=variables') ?>" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Variables</a>
                        <a href="../panel/fm-open?id=<?= (int) $id ?>" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Files</a>
                        <?php if ($isAppCtrl): ?>
                        <a href="<?= ab_h($baseUrl . '&tab=logs') ?>" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Logs</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <?php
                $wpInstalled = !empty($meta['wordpress']['installed']);
                $isWp = $stack === 'wordpress' || $wpInstalled;
                ?>
                <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                    <?php if ($isWp): ?>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-2">WordPress</p>
                    <p class="text-sm text-neutral-600 dark:text-neutral-300 leading-relaxed mb-3">
                        <?= $wpInstalled
                            ? 'WordPress is installed. Use one-click admin login (Hostinger/cPanel style) or open the WP panel.'
                            : 'Install WordPress in one click — we set up the database and admin for you.' ?>
                    </p>
                    <div class="flex flex-wrap gap-2 mb-4">
                        <?php if ($wpInstalled): ?>
                        <a href="../panel/wp?id=<?= (int) $id ?>"
                            class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Manage WordPress</a>
                        <a href="../panel/wp?id=<?= (int) $id ?>&amp;auto=1"
                            class="rounded-[5px] border border-olive-500/40 text-olive-800 dark:text-olive-200 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider hover:bg-olive-500/10">Login to WordPress →</a>
                        <?php else: ?>
                        <a href="../panel/wp-install?id=<?= (int) $id ?>"
                            class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Install WordPress</a>
                        <a href="../panel/wp?id=<?= (int) $id ?>"
                            class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">WP panel</a>
                        <?php endif; ?>
                        <a href="../panel/fm-open?id=<?= (int) $id ?>"
                            class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Files</a>
                    </div>
                    <?php else: ?>
                    <p class="text-sm text-neutral-600 dark:text-neutral-300 mb-3">
                        PHP projects use <a href="hosting" class="font-bold text-olive-700 dark:text-olive-300 hover:underline">Hosting</a> tools (files, DNS, SSL). Want WordPress?
                    </p>
                    <div class="flex flex-wrap gap-2 mb-4">
                        <a href="../panel/wp?id=<?= (int) $id ?>"
                            class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Install WordPress</a>
                        <a href="../panel/fm-open?id=<?= (int) $id ?>"
                            class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Files</a>
                    </div>
                    <?php endif; ?>
                    <a href="<?= ab_h($baseUrl . '&choose=1') ?>" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Switch runtime (Node / Python / Go) →</a>
                </div>
                <?php endif; ?>

                <?php elseif ($tab === 'deploy'): ?>
                <div class="max-w-2xl space-y-3">
                    <?php if ($isAppCtrl): ?>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <h3 class="font-bold text-neutral-900 dark:text-white mb-1">Runtime</h3>
                        <p class="text-sm text-neutral-400 mb-4">Scaffold, install dependencies, then start the process.</p>
                        <dl class="text-[13px] space-y-2 mb-4">
                            <div class="flex justify-between gap-3 border-b border-neutral-100 dark:border-dark-border pb-2">
                                <dt class="text-neutral-400">Build</dt>
                                <dd class="font-mono text-neutral-800 dark:text-neutral-200 text-right"><?= ab_h((string) ($runtime['build_command'] ?? '—')) ?></dd>
                            </div>
                            <div class="flex justify-between gap-3 border-b border-neutral-100 dark:border-dark-border pb-2">
                                <dt class="text-neutral-400">Start</dt>
                                <dd class="font-mono text-neutral-800 dark:text-neutral-200 text-right"><?= ab_h((string) ($runtime['start_command'] ?? '—')) ?></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-neutral-400">Port</dt>
                                <dd class="font-mono text-neutral-800 dark:text-neutral-200"><?= (int) $appPort ?></dd>
                            </div>
                        </dl>
                        <div class="flex flex-wrap gap-2">
                            <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                <button type="submit" name="<?= ab_h($actScaffold) ?>" value="1" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Scaffold</button>
                            </form>
                            <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                <button type="submit" name="<?= ab_h($actBuild) ?>" value="1" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider"><?= ab_h($buildLabel) ?></button>
                            </form>
                            <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                <button type="submit" name="<?= ab_h($actStart) ?>" value="1" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Start</button>
                            </form>
                            <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                <button type="submit" name="<?= ab_h($actRestart) ?>" value="1" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Restart</button>
                            </form>
                            <form method="post"><input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                                <button type="submit" name="<?= ab_h($actStop) ?>" value="1" class="rounded-[5px] border border-red-200 dark:border-red-900/40 text-red-700 dark:text-red-300 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">Stop</button>
                            </form>
                        </div>
                        <p class="mt-3 text-[12px] text-neutral-500">Process <code class="font-mono"><?= ab_h($procName) ?></code> · <strong class="capitalize"><?= ab_h($procStatus) ?></strong></p>
                    </div>
                    <?php endif; ?>

                    <!-- ZIP deploy -->
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <h3 class="font-bold text-neutral-900 dark:text-white mb-1">Upload ZIP</h3>
                        <p class="text-sm text-neutral-400 mb-4">Extract archive into the site root (or a subfolder). Max 50MB.</p>
                        <form method="post" enctype="multipart/form-data" class="space-y-3">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <div>
                                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">ZIP file</label>
                                <input type="file" name="zip_file" accept=".zip,application/zip" required
                                    class="mt-1 block w-full text-sm text-neutral-500 file:mr-3 file:rounded-[5px] file:border-0 file:bg-brand-500 file:text-white file:px-3 file:py-2 file:text-[11px] file:font-bold file:uppercase">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Subfolder (optional)</label>
                                <input name="subdir" type="text" placeholder="leave blank for site root"
                                    class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            </div>
                            <button type="submit" name="deploy_zip" value="1"
                                class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">
                                Deploy ZIP
                            </button>
                        </form>
                    </div>

                    <!-- Git deploy -->
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <h3 class="font-bold text-neutral-900 dark:text-white mb-1">Git deploy</h3>
                        <p class="text-sm text-neutral-400 mb-4">Clone or pull a public/private HTTPS repository into the site.</p>
                        <form method="post" class="space-y-3">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <div>
                                <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Repository URL</label>
                                <input name="git_url" type="url" required placeholder="https://github.com/you/repo.git"
                                    value="<?= ab_h((string) ($gitMeta['url'] ?? '')) ?>"
                                    class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Branch</label>
                                    <input name="git_branch" type="text" value="<?= ab_h((string) ($gitMeta['branch'] ?? 'main')) ?>"
                                        class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                </div>
                                <div>
                                    <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Subfolder (optional)</label>
                                    <input name="subdir" type="text" value="<?= ab_h((string) ($gitMeta['subdir'] ?? '')) ?>"
                                        class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                </div>
                            </div>
                            <label class="flex items-center gap-2 text-xs text-neutral-500">
                                <input type="checkbox" name="git_force" value="1"> Fresh clone into empty target (if no .git yet)
                            </label>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" name="deploy_git" value="1"
                                    class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">
                                    Clone / pull
                                </button>
                            </div>
                        </form>
                        <?php if (!empty($meta['last_deploy_method']['type']) && $meta['last_deploy_method']['type'] === 'git'): ?>
                        <form method="post" class="mt-3">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <button type="submit" name="deploy_redeploy" value="1"
                                class="text-[11px] font-bold uppercase tracking-wider text-olive-700 dark:text-olive-300 hover:underline">
                                Redeploy last Git →
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>

                    <?php if ($deployHistory !== []): ?>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <h3 class="font-bold text-neutral-900 dark:text-white mb-3">Recent deployments</h3>
                        <ul class="space-y-2 text-[12px]">
                            <?php foreach (array_slice($deployHistory, 0, 10) as $dep): ?>
                            <li class="flex flex-wrap justify-between gap-2 border-b border-neutral-100 dark:border-dark-border pb-2">
                                <span>
                                    <span class="font-bold uppercase text-[10px] tracking-wider <?= !empty($dep['ok']) ? 'text-emerald-600' : 'text-amber-600' ?>"><?= ab_h((string) ($dep['type'] ?? '')) ?></span>
                                    <?= ab_h((string) ($dep['detail'] ?? '')) ?>
                                </span>
                                <span class="text-neutral-400 shrink-0"><?= ab_h(!empty($dep['at']) ? date('M j, g:i A', strtotime((string) $dep['at'])) : '') ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <?php if ($isAppCtrl): ?>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 text-[13px] text-neutral-500">
                        <p class="font-bold text-neutral-800 dark:text-neutral-200 mb-1">Public access</p>
                        <p class="leading-relaxed">App binds <code class="font-mono">:<?= (int) $appPort ?></code>. Proxy domain → <code class="font-mono">http://127.0.0.1:<?= (int) $appPort ?></code> in aaPanel for HTTPS.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <?php elseif ($tab === 'variables'): ?>
                <div class="max-w-2xl">
                    <?php if ($isAppCtrl): ?>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <h3 class="font-bold text-neutral-900 dark:text-white mb-1">Environment variables</h3>
                        <p class="text-sm text-neutral-400 mb-4">One <code class="font-mono">KEY=value</code> per line. Written to <code class="font-mono">.env</code> on the server. <code class="font-mono">PORT</code> is set automatically.</p>
                        <form method="post" class="space-y-3">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <textarea name="env_text" rows="12"
                                class="w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-3 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                placeholder="<?= $isGo ? 'GO_ENV=production&#10;DATABASE_URL=...' : ($isPython ? 'FLASK_ENV=production&#10;DATABASE_URL=...' : 'NODE_ENV=production&#10;DATABASE_URL=...') ?>"><?= ab_h($envText) ?></textarea>
                            <button type="submit" name="<?= ab_h($actEnv) ?>" value="1"
                                class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">
                                Save &amp; sync .env
                            </button>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 mb-3">
                        <h3 class="font-bold text-neutral-900 dark:text-white mb-1">Environment variables</h3>
                        <p class="text-sm text-neutral-400">Env editor is available for Node, Python, and Go app stacks.</p>
                    </div>
                    <div class="ab-coming">Switch runtime to Node / Python / Go to edit variables</div>
                    <?php endif; ?>
                </div>

                <?php elseif ($tab === 'logs'): ?>
                <div class="max-w-2xl">
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5 mb-3">
                        <h3 class="font-bold text-neutral-900 dark:text-white mb-1">Logs</h3>
                        <p class="text-sm text-neutral-400 mb-3">App process output and web server access/error logs for this site only.</p>
                        <div class="flex flex-wrap gap-2 text-[11px]">
                            <?php foreach (['app' => 'App', 'access' => 'Access', 'error' => 'Error', 'combined' => 'Combined'] as $lk => $ll): ?>
                            <a href="<?= ab_h($baseUrl . '&tab=logs&log=' . $lk) ?>"
                                class="px-3 py-1.5 rounded-[5px] font-bold uppercase tracking-wider <?= $logSource === $lk ? 'bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950' : 'border border-neutral-200 dark:border-dark-border' ?>"><?= ab_h($ll) ?></a>
                            <?php endforeach; ?>
                            <a href="<?= ab_h($baseUrl . '&tab=logs&log=' . $logSource) ?>" class="px-3 py-1.5 font-bold uppercase tracking-wider text-olive-700 dark:text-olive-300 hover:underline">Reload</a>
                        </div>
                    </div>
                    <pre class="font-mono text-left p-4 bg-neutral-950 text-neutral-300 rounded-[5px] text-[11px] overflow-x-auto max-h-[28rem] overflow-y-auto whitespace-pre-wrap"><?= ab_h((string) ($appLogs['log'] ?? '(no log yet)')) ?></pre>
                </div>

                <?php elseif ($tab === 'terminal'): ?>
                <div class="max-w-2xl space-y-3">
                    <div class="bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                        <h3 class="font-bold text-neutral-900 dark:text-white mb-1">SSH &amp; console</h3>
                        <?php if (empty($sshInfo['allowed'])): ?>
                        <p class="text-sm text-amber-700 dark:text-amber-300 leading-relaxed">
                            <?= ab_h((string) ($sshInfo['hint'] ?? 'SSH is not enabled on this plan.')) ?>
                            Upgrade to Business/Pro for shell access.
                        </p>
                        <a href="pricing" class="inline-block mt-3 text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">View plans →</a>
                        <?php else: ?>
                        <p class="text-sm text-neutral-400 mb-4"><?= ab_h((string) ($sshInfo['hint'] ?? '')) ?></p>
                        <dl class="text-[13px] space-y-2 mb-4 font-mono">
                            <div class="flex justify-between gap-2"><dt class="text-neutral-400 font-sans">Host</dt><dd><?= ab_h((string) ($sshInfo['server_ip'] ?? '')) ?></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-neutral-400 font-sans">Port</dt><dd><?= (int) ($sshInfo['port'] ?? 22) ?></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-neutral-400 font-sans">User</dt><dd><?= ab_h((string) ($sshInfo['user'] ?? '')) ?></dd></div>
                            <?php if (!empty($sshInfo['path'])): ?>
                            <div class="flex justify-between gap-2"><dt class="text-neutral-400 font-sans">Path</dt><dd class="text-right break-all"><?= ab_h((string) $sshInfo['path']) ?></dd></div>
                            <?php endif; ?>
                        </dl>
                        <?php if (!empty($sshInfo['ftp_password'])): ?>
                        <p class="text-[12px] text-neutral-500 mb-3">SFTP password (FTP user): <code class="break-all"><?= ab_h((string) $sshInfo['ftp_password']) ?></code></p>
                        <?php endif; ?>
                        <p class="text-[12px] text-neutral-500 mb-4">
                            Example: <code class="font-mono">sftp <?= ab_h((string) ($sshInfo['user'] ?? 'user')) ?>@<?= ab_h((string) ($sshInfo['server_ip'] ?? '')) ?></code>
                        </p>
                        <form method="post" class="space-y-3 border-t border-neutral-100 dark:border-dark-border pt-4">
                            <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Jailed command (project root only)</label>
                            <input name="command" type="text" required placeholder="ls -la" maxlength="500"
                                class="w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                            <button type="submit" name="console_run" value="1"
                                class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">
                                Run
                            </button>
                        </form>
                        <?php if ($consoleOut !== ''): ?>
                        <pre class="mt-3 font-mono text-left p-4 bg-neutral-950 text-neutral-300 rounded-[5px] text-[11px] overflow-x-auto max-h-64 overflow-y-auto whitespace-pre-wrap"><?= ab_h($consoleOut) ?></pre>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <p class="text-[11px] text-neutral-400">Also available under <a href="hosting-ssh" class="font-bold text-olive-700 dark:text-olive-300 hover:underline">Hosting → SSH</a>.</p>
                </div>

                <?php elseif ($tab === 'settings'): ?>
                <div class="max-w-lg bg-white dark:bg-dark-card rounded-[5px] shadow-card p-5">
                    <h3 class="font-bold text-neutral-900 dark:text-white mb-4">Settings</h3>
                    <form method="post" class="space-y-4">
                        <input type="hidden" name="csrf" value="<?= ab_h(ab_csrf_token()) ?>">
                        <div>
                            <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Project name</label>
                            <input name="project_name" type="text" value="<?= ab_h((string) $project['display_name']) ?>"
                                class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 mb-1">Runtime</p>
                            <p class="text-sm font-semibold text-neutral-800 dark:text-neutral-200"><?= ab_h((string) $project['stack_label']) ?></p>
                            <a href="<?= ab_h($baseUrl . '&choose=1') ?>" class="text-[12px] font-bold text-olive-700 dark:text-olive-300 hover:underline">Change runtime →</a>
                        </div>
                        <?php if ($isAppCtrl): ?>
                        <div>
                            <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Start command</label>
                            <input name="start_command" type="text" value="<?= ab_h((string) ($runtime['start_command'] ?? $defaultStart)) ?>"
                                class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Build command</label>
                            <input name="build_command" type="text" value="<?= ab_h((string) ($runtime['build_command'] ?? $defaultBuild)) ?>"
                                class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">Port</label>
                            <input name="port" type="number" min="1024" max="65535" value="<?= (int) $appPort ?>"
                                class="mt-1 w-full rounded-[5px] bg-[#F4F5F7] dark:bg-dark border-0 px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        <?php endif; ?>
                        <button type="submit" name="save_settings" value="1"
                            class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider">
                            Save
                        </button>
                    </form>
                    <?php if (!empty($project['path'])): ?>
                    <p class="mt-4 text-[12px] text-neutral-400 break-all">Path: <code><?= ab_h((string) $project['path']) ?></code></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php endif; // chooser ?>

<?php require __DIR__ . '/_layout_end.php'; ?>
