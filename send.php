<?php
/**
 * Send SMS / Отправить SMS
 */

require_once __DIR__ . '/includes/sms.php';
require_once __DIR__ . '/includes/templates.php';
require_once __DIR__ . '/includes/contacts.php';
require_once __DIR__ . '/includes/campaign.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/templates/layout.php';

$sms = new SMS();
$templatesObj = new Templates();
$contactsObj = new Contacts();
$campaignObj = new Campaign();

$auth = Auth::getInstance();
$db = Database::getInstance();

$error = '';
$success = '';

// Get gateways and ports based on user permissions
$gateways = $auth->getAllowedGateways('can_send');
$ports = $auth->getAllowedPorts('can_send');
$userDefaults = $auth->getUserDefaults();

// Determine effective defaults (auto-select if only one option)
$defaultGatewayId = $userDefaults['gateway_id'];
$defaultPortId = $userDefaults['port_id'];
$defaultPortMode = $userDefaults['port_mode'] ?? 'specific';

// Auto-select if only one gateway
if (count($gateways) === 1) {
    $defaultGatewayId = $gateways[0]['id'];
}

// Auto-select if only one port
if (count($ports) === 1) {
    $defaultPortId = $ports[0]['id'];
    $defaultPortMode = 'specific';
}

// Get allowed port numbers for validation
$allowedPortNumbers = array_column($ports, 'port_number');
$allowedPortIds = array_column($ports, 'id');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phones = trim($_POST['phones'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $portMode = $_POST['port_mode'] ?? 'specific';
    $specificPort = !empty($_POST['specific_port']) ? (int)$_POST['specific_port'] : null;
    $gatewayId = !empty($_POST['gateway_id']) ? (int)$_POST['gateway_id'] : null;

    if (empty($phones)) {
        $error = __('phone_required');
    } elseif (empty($message)) {
        $error = __('message_required');
    } else {
        // Parse phone numbers (comma or newline separated)
        $phoneList = preg_split('/[\s,;]+/', $phones, -1, PREG_SPLIT_NO_EMPTY);
        $phoneList = array_unique(array_filter($phoneList));

        // Determine port based on mode, restricted to user's allowed ports
        $port = null;
        if (!$auth->isAdmin() && !empty($allowedPortNumbers)) {
            // Non-admin: always select from allowed ports
            if ($portMode === 'specific' && $specificPort) {
                if (in_array($specificPort, $allowedPortNumbers)) {
                    $port = $specificPort;
                } else {
                    $port = $allowedPortNumbers[0]; // fallback to first allowed
                }
            } elseif ($portMode === 'linear') {
                // Round-robin through allowed ports
                $lastOutbox = $db->fetchOne(
                    "SELECT port FROM outbox WHERE port IS NOT NULL ORDER BY id DESC LIMIT 1"
                );
                $lastPort = $lastOutbox ? $sms->parsePort($lastOutbox['port']) : 0;
                $idx = array_search($lastPort, $allowedPortNumbers);
                $nextIdx = ($idx === false) ? 0 : (($idx + 1) % count($allowedPortNumbers));
                $port = $allowedPortNumbers[$nextIdx];
            } elseif ($portMode === 'least_used') {
                // Least used among allowed ports
                $placeholders = implode(',', array_fill(0, count($allowedPortIds), '?'));
                $leastUsed = $db->fetchOne(
                    "SELECT port_number FROM gateway_ports WHERE id IN ({$placeholders}) AND is_active = 1
                     ORDER BY messages_sent ASC LIMIT 1",
                    $allowedPortIds
                );
                $port = $leastUsed ? (int)$leastUsed['port_number'] : $allowedPortNumbers[0];
            } else {
                // random
                $port = $allowedPortNumbers[array_rand($allowedPortNumbers)];
            }
        } elseif ($auth->isAdmin()) {
            // Admin: use selected mode
            if ($portMode === 'specific' && $specificPort) {
                $port = $specificPort;
            } elseif ($portMode === 'linear') {
                $port = $sms->getNextLinearPort();
            } elseif ($portMode === 'least_used') {
                $port = $sms->getLeastUsedPort();
            }
            // random = null (gateway decides)
        }

        // Determine gateway (use selected or auto if only one available)
        $effectiveGatewayId = $gatewayId;
        if (!$effectiveGatewayId && count($gateways) === 1) {
            $effectiveGatewayId = $gateways[0]['id'];
        }

        if (count($phoneList) === 1) {
            // Single recipient
            $result = $sms->send($phoneList[0], $message, $port, null, $effectiveGatewayId);
            if ($result['success']) {
                $portInfo = $port ? " (" . __('port') . ": " . ($port ? $sms->formatPort($port) : 'auto') . ")" : '';
                $success = __('sms_sent_success') . $portInfo;
            } else {
                $error = $result['error'] ?? __('sms_send_failed');
            }
        } else {
            // Multiple recipients - use port mode for bulk
            if (!$auth->isAdmin() && !empty($allowedPortNumbers)) {
                // For non-admin, send with port rotation from allowed ports only
                $results = [];
                $linearIdx = 0;
                foreach ($phoneList as $phone) {
                    $bulkPort = null;
                    switch ($portMode) {
                        case 'specific':
                            $bulkPort = $port;
                            break;
                        case 'linear':
                            $bulkPort = $allowedPortNumbers[$linearIdx % count($allowedPortNumbers)];
                            $linearIdx++;
                            break;
                        case 'least_used':
                        case 'random':
                        default:
                            $bulkPort = $allowedPortNumbers[array_rand($allowedPortNumbers)];
                            break;
                    }
                    $results[$phone] = $sms->send($phone, $message, $bulkPort, null, $effectiveGatewayId);
                    usleep(100000);
                }
            } else {
                $results = $sms->sendBulkWithPort($phoneList, $message, $portMode, $specificPort, $effectiveGatewayId);
            }
            $sent = count(array_filter($results, fn($r) => $r['success']));
            $success = __('sms_sent_to', ['count' => $sent]);
        }

        // Save user defaults (gateway, port, mode)
        $savePortId = null;
        if ($specificPort && $portMode === 'specific') {
            // Find port ID by port_number
            foreach ($ports as $p) {
                if ((int)$p['port_number'] === $specificPort) {
                    $savePortId = $p['id'];
                    break;
                }
            }
        }
        $auth->saveUserDefaults($gatewayId, $savePortId, $portMode);

        // Update defaults for re-rendering
        $defaultGatewayId = $gatewayId;
        $defaultPortId = $savePortId;
        $defaultPortMode = $portMode;
    }
}

// Pre-fill phone from URL
$prefillPhone = $_GET['to'] ?? '';

// Get templates, groups for selects
$templates = $templatesObj->getAll();
$groups = $contactsObj->getGroups();

// Find default port_number from port_id for pre-selection
$defaultPortNumber = null;
if ($defaultPortId) {
    foreach ($ports as $p) {
        if ((int)$p['id'] === (int)$defaultPortId) {
            $defaultPortNumber = $p['port_number'];
            break;
        }
    }
}

renderHeader(__('send_sms'), 'send');
?>

<div class="top-bar">
    <h4 class="mb-0">
        <i class="bi bi-pencil-square me-2"></i> <?= __('compose_sms') ?>
    </h4>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="bi bi-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle me-2"></i> <?= htmlspecialchars($success) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="post" id="sendForm">
                    <!-- Recipients -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold"><?= __('recipients') ?> *</label>
                        <div class="input-group mb-2">
                            <textarea name="phones" id="phones" class="form-control" rows="2"
                                      placeholder="<?= __('phone_placeholder') ?>"
                                      required><?= htmlspecialchars($prefillPhone) ?></textarea>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal"
                                    data-bs-target="#contactsModal">
                                <i class="bi bi-person-lines-fill"></i>
                            </button>
                        </div>
                        <small class="text-muted"><?= __('multiple_phones_hint') ?></small>

                        <!-- Quick add from group -->
                        <div class="mt-2">
                            <select id="groupSelect" class="form-select form-select-sm" style="max-width:250px">
                                <option value=""><?= __('add_from_group') ?>...</option>
                                <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Template select -->
                    <div class="mb-3">
                        <label class="form-label"><?= __('use_template') ?></label>
                        <select id="templateSelect" class="form-select">
                            <option value=""><?= __('select_template') ?>...</option>
                            <?php foreach ($templates as $t): ?>
                            <option value="<?= htmlspecialchars($t['content']) ?>">
                                <?= htmlspecialchars($t['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Message -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold"><?= __('message_text') ?> *</label>
                        <textarea name="message" id="message" class="form-control" rows="5"
                                  required oninput="updateCharCounter(this, 'charCounter')"></textarea>
                        <div class="d-flex justify-content-between mt-1">
                            <small id="charCounter" class="char-counter">0 <?= __('chars') ?></small>
                        </div>
                    </div>

                    <!-- Gateway and Port Selection -->
                    <div class="card mb-4">
                        <div class="card-header py-2">
                            <i class="bi bi-hdd-network me-2"></i><?= __('sending_options') ?>
                        </div>
                        <div class="card-body py-3">
                            <!-- Gateway Selection -->
                            <div class="row mb-3">
                                <div class="col-12">
                                    <label class="form-label"><?= __('select_gateway') ?></label>
                                    <?php if (count($gateways) === 1): ?>
                                    <input type="hidden" name="gateway_id" value="<?= $gateways[0]['id'] ?>">
                                    <div class="form-control-plaintext">
                                        <strong><?= htmlspecialchars($gateways[0]['name']) ?></strong>
                                        <span class="badge bg-<?= $gateways[0]['type'] === 'goip' ? 'info' : 'primary' ?>">
                                            <?= strtoupper($gateways[0]['type']) ?>
                                        </span>
                                    </div>
                                    <?php elseif (count($gateways) > 1): ?>
                                    <select name="gateway_id" class="form-select" id="gatewaySelect" onchange="filterPorts()">
                                        <option value=""><?= __('gateway_auto') ?> (<?= __('default') ?>)</option>
                                        <?php foreach ($gateways as $gw): ?>
                                        <option value="<?= $gw['id'] ?>"
                                                data-type="<?= $gw['type'] ?>"
                                                data-channels="<?= $gw['channels'] ?>"
                                                <?= ((int)$defaultGatewayId === (int)$gw['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($gw['name']) ?>
                                            (<?= strtoupper($gw['type']) ?>, <?= $gw['channels'] ?> <?= __('channels') ?>)
                                            <?= $gw['is_default'] ? ' ★' : '' ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php else: ?>
                                    <div class="text-warning">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        <?= __('no_gateways') ?>.
                                        <?php if ($auth->isAdmin()): ?>
                                        <a href="gateways.php"><?= __('add_gateway') ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Port Selection -->
                            <div class="row">
                                <?php if (count($ports) === 1): ?>
                                <!-- Single port: auto-selected -->
                                <div class="col-12">
                                    <label class="form-label"><?= __('port') ?></label>
                                    <input type="hidden" name="port_mode" value="specific">
                                    <input type="hidden" name="specific_port" value="<?= $ports[0]['port_number'] ?>">
                                    <div class="form-control-plaintext">
                                        <strong><?= Auth::formatPortDisplay($ports[0]['port_number'], $ports[0]['gateway_type'] ?? 'openvox') ?></strong>
                                        - <?= htmlspecialchars($ports[0]['port_name']) ?>
                                        <?= !empty($ports[0]['sim_number']) ? "({$ports[0]['sim_number']})" : '' ?>
                                    </div>
                                </div>
                                <?php elseif (count($ports) > 1): ?>
                                <div class="col-md-6">
                                    <label class="form-label"><?= __('port_mode') ?></label>
                                    <select name="port_mode" class="form-select" id="portMode" onchange="togglePortSelect()">
                                        <option value="specific" <?= $defaultPortMode === 'specific' ? 'selected' : '' ?>><?= __('port_specific') ?></option>
                                        <option value="random" <?= $defaultPortMode === 'random' ? 'selected' : '' ?>><?= __('port_random') ?></option>
                                        <option value="linear" <?= $defaultPortMode === 'linear' ? 'selected' : '' ?>><?= __('port_linear') ?></option>
                                        <option value="least_used" <?= $defaultPortMode === 'least_used' ? 'selected' : '' ?>><?= __('port_least_used') ?></option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="specificPortDiv" style="<?= $defaultPortMode === 'specific' ? '' : 'display:none' ?>">
                                    <label class="form-label"><?= __('select_port') ?></label>
                                    <select name="specific_port" class="form-select" id="specificPortSelect">
                                        <option value=""><?= __('select_port') ?>...</option>
                                        <?php
                                        $currentGw = '';
                                        foreach ($ports as $p):
                                            $portFormat = Auth::formatPortDisplay($p['port_number'], $p['gateway_type'] ?? 'openvox');
                                            if ($currentGw !== $p['gateway_name']):
                                                if ($currentGw !== '') echo '</optgroup>';
                                                $currentGw = $p['gateway_name'];
                                        ?>
                                        <optgroup label="<?= htmlspecialchars($p['gateway_name'] ?: 'Unknown') ?>">
                                        <?php endif; ?>
                                        <option value="<?= $p['port_number'] ?>"
                                                data-gateway-id="<?= $p['gateway_id'] ?>"
                                                <?= ($defaultPortNumber && (int)$p['port_number'] === (int)$defaultPortNumber) ? 'selected' : '' ?>>
                                            <?= $portFormat ?> - <?= htmlspecialchars($p['port_name']) ?>
                                            <?= $p['sim_number'] ? " ({$p['sim_number']})" : '' ?>
                                        </option>
                                        <?php endforeach; ?>
                                        <?php if ($currentGw !== '') echo '</optgroup>'; ?>
                                    </select>
                                </div>
                                <?php else: ?>
                                <div class="col-12">
                                    <div class="text-warning">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        <?= __('no_ports') ?>.
                                        <?php if ($auth->isAdmin()): ?>
                                        <a href="ports.php"><?= __('generate_ports') ?></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Anti-spam warning -->
                    <div class="alert alert-info py-2 mb-4">
                        <i class="bi bi-shield-check me-2"></i>
                        <?= __('anti_spam_warning', ['seconds' => SPAM_INTERVAL]) ?>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg" <?= empty($ports) && !$auth->isAdmin() ? 'disabled' : '' ?>>
                        <i class="bi bi-send me-2"></i> <?= __('send') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar with recent contacts -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><?= __('contacts') ?></div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" style="max-height:400px;overflow-y:auto">
                    <?php
                    $recentContacts = $contactsObj->getAll(1, 10)['contacts'];
                    foreach ($recentContacts as $c):
                    ?>
                    <a href="#" class="list-group-item list-group-item-action add-contact-btn"
                       data-phone="<?= htmlspecialchars($c['phone_number']) ?>">
                        <strong><?= htmlspecialchars($c['name']) ?></strong>
                        <br>
                        <small class="text-muted"><?= htmlspecialchars($c['phone_number']) ?></small>
                    </a>
                    <?php endforeach; ?>
                    <?php if (empty($recentContacts)): ?>
                    <div class="text-center text-muted py-3">
                        <?= __('no_contacts') ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer">
                <a href="contacts.php" class="btn btn-sm btn-outline-primary w-100">
                    <?= __('view_all') ?>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Contacts Modal -->
<div class="modal fade" id="contactsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= __('select_contact') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="contactSearch" class="form-control mb-3"
                       placeholder="<?= __('search_contacts') ?>">
                <div id="contactsList" style="max-height:400px;overflow-y:auto">
                    <!-- Loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle port select visibility
function togglePortSelect() {
    const mode = document.getElementById('portMode').value;
    document.getElementById('specificPortDiv').style.display = mode === 'specific' ? 'block' : 'none';
    if (mode === 'specific') {
        filterPorts();
    }
}

// Filter ports based on selected gateway
function filterPorts() {
    const gatewaySelect = document.getElementById('gatewaySelect');
    if (!gatewaySelect) return;
    const gatewayId = gatewaySelect.value;
    const portSelect = document.getElementById('specificPortSelect');
    if (!portSelect) return;
    const options = portSelect.querySelectorAll('option[data-gateway-id]');
    const optgroups = portSelect.querySelectorAll('optgroup');

    // Show/hide options based on gateway
    options.forEach(opt => {
        if (!gatewayId || opt.dataset.gatewayId === gatewayId) {
            opt.style.display = '';
            opt.disabled = false;
        } else {
            opt.style.display = 'none';
            opt.disabled = true;
        }
    });

    // Show/hide optgroups (hide if all children are hidden)
    optgroups.forEach(grp => {
        const visibleOptions = grp.querySelectorAll('option:not([disabled])');
        grp.style.display = visibleOptions.length > 0 ? '' : 'none';
    });

    // Reset selection if current selection is hidden
    const selectedOpt = portSelect.options[portSelect.selectedIndex];
    if (selectedOpt && selectedOpt.disabled) {
        portSelect.value = '';
    }
}

// Template select
document.getElementById('templateSelect').addEventListener('change', function() {
    if (this.value) {
        document.getElementById('message').value = this.value;
        updateCharCounter(document.getElementById('message'), 'charCounter');
    }
});

// Add contact from sidebar
document.querySelectorAll('.add-contact-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const phones = document.getElementById('phones');
        const phone = this.dataset.phone;
        if (phones.value && !phones.value.endsWith('\n')) {
            phones.value += '\n';
        }
        phones.value += phone;
    });
});

// Add from group
document.getElementById('groupSelect').addEventListener('change', function() {
    if (!this.value) return;

    fetch('ajax/get_group_phones.php?group_id=' + this.value)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.phones.length > 0) {
                const phones = document.getElementById('phones');
                if (phones.value && !phones.value.endsWith('\n')) {
                    phones.value += '\n';
                }
                phones.value += data.phones.join('\n');
            }
        });

    this.value = '';
});

// Contact search in modal
let searchTimeout;
document.getElementById('contactSearch').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const query = this.value;

    if (query.length < 2) {
        document.getElementById('contactsList').innerHTML = '';
        return;
    }

    searchTimeout = setTimeout(() => {
        fetch('ajax/search_contacts.php?q=' + encodeURIComponent(query))
            .then(r => r.json())
            .then(data => {
                let html = '';
                data.contacts.forEach(c => {
                    html += `<a href="#" class="list-group-item list-group-item-action modal-contact"
                                data-phone="${c.phone}">
                                <strong>${c.name}</strong> - ${c.phone}
                            </a>`;
                });
                document.getElementById('contactsList').innerHTML = html || '<p class="text-muted p-3"><?= __('no_contacts') ?></p>';

                // Bind click events
                document.querySelectorAll('.modal-contact').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        const phones = document.getElementById('phones');
                        if (phones.value && !phones.value.endsWith('\n')) {
                            phones.value += '\n';
                        }
                        phones.value += this.dataset.phone;
                    });
                });
            });
    }, 300);
});

// Apply initial state
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('portMode')) {
        togglePortSelect();
    }
    if (document.getElementById('gatewaySelect')) {
        filterPorts();
    }
});
</script>

<?php renderFooter(); ?>
