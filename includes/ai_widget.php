<?php
/**
 * MYNIKAH AI ASSISTANT — FLOATING CHAT WIDGET
 * Disertakan pada semua halaman utama (Awam, Pemohon, Pegawai & Pentadbir).
 */
if (defined('MYNIKAH_AI_WIDGET_LOADED')) {
    return;
}
define('MYNIKAH_AI_WIDGET_LOADED', true);

$aiWidgetUserKey = 'awam';
$aiWidgetRole = 'awam';
$aiWidgetName = '';
$aiWidgetRef = '';
$aiWidgetWelcome = 'Assalamualaikum! Saya **MyNikah AI**. Saya boleh membantu menjawab soalan tentang **status permohonan**, **dokumen sokongan negeri**, **langkah pendaftaran**, dan **temu janji akad**.';

if (!empty($_SESSION['admin'])) {
    $aiWidgetRole = 'admin';
    $aiWidgetName = $_SESSION['username'] ?? 'Pentadbir Sistem';
    $aiWidgetUserKey = 'admin_' . $aiWidgetName;
    $aiWidgetWelcome = 'Assalamualaikum **' . $aiWidgetName . '**! Saya **MyNikah AI** untuk **Pentadbir Sistem**. Tanya saya tentang ringkasan permohonan dan dokumen keseluruhan sistem.';
} elseif (!empty($_SESSION['officer'])) {
    $aiWidgetRole = 'pegawai';
    $aiWidgetName = $_SESSION['officer_name'] ?? 'Pegawai';
    $oState = $_SESSION['officer_state'] ?? '';
    $oLabel = function_exists('dbGetOfficerForState') ? (dbGetOfficerForState($oState)['label'] ?? $oState) : $oState;
    $aiWidgetUserKey = 'pegawai_' . ($_SESSION['officer_username'] ?? ($oState ?: 'officer'));
    $aiWidgetWelcome = 'Assalamualaikum **' . $aiWidgetName . '** (**' . $oLabel . '**)! Saya sedia membantu memantau status permohonan dan dokumen bagi negeri anda.';
} elseif (!empty($_SESSION['user_logged_in']) || !empty($_SESSION['reference_no']) || !empty($_SESSION['user_ic'])) {
    $aiWidgetRole = 'pemohon';
    $aiWidgetRef = $_SESSION['reference_no'] ?? '';
    $aiWidgetName = $_SESSION['user_name'] ?? 'Pemohon';
    $aiWidgetUserKey = 'pemohon_' . ($aiWidgetRef ?: ($_SESSION['user_ic'] ?? 'user'));
    $aiWidgetWelcome = 'Assalamualaikum **' . $aiWidgetName . '**! Saya **MyNikah AI**, pembantu peribadi anda'
        . ($aiWidgetRef !== '' ? ' untuk permohonan **`' . $aiWidgetRef . '`**' : '')
        . '. Anda boleh tanya tentang **status semasa**, **maklumat pasangan & wali**, **dokumen saya**, atau **tarikh akad saya**.';
}
?>
<!-- ================================================================== -->
<!-- MYNIKAH AI ASSISTANT FLOATING WIDGET                               -->
<!-- ================================================================== -->
<style>
    #mynikahAiLauncher {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 9990;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: linear-gradient(135deg, #0b172a 0%, #1d4ed8 100%);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 9999px;
        padding: 12px 18px;
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.35);
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    #mynikahAiLauncher:hover {
        transform: translateY(-2px);
        box-shadow: 0 16px 36px rgba(29, 78, 216, 0.42);
    }
    #mynikahAiLauncher .ai-dot {
        width: 9px;
        height: 9px;
        border-radius: 9999px;
        background: #34d399;
        box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.25);
    }
    #mynikahAiPanel {
        position: fixed;
        right: 20px;
        bottom: 78px;
        z-index: 9991;
        width: min(390px, calc(100vw - 24px));
        height: min(540px, calc(100vh - 110px));
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 24px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.32);
        display: none;
        flex-direction: column;
        overflow: hidden;
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
    }
    #mynikahAiPanel.ai-open {
        display: flex;
    }
    #mynikahAiMessages {
        flex: 1;
        overflow-y: auto;
        padding: 14px;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .ai-msg {
        max-width: 88%;
        padding: 10px 13px;
        border-radius: 16px;
        font-size: 12.5px;
        line-height: 1.5;
        word-wrap: break-word;
    }
    .ai-msg-user {
        align-self: flex-end;
        background: #1d4ed8;
        color: #ffffff;
        border-bottom-right-radius: 4px;
    }
    .ai-msg-bot {
        align-self: flex-start;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-bottom-left-radius: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .ai-msg-bot ul {
        margin: 6px 0 4px 16px;
        padding: 0;
        list-style: disc;
    }
    .ai-msg-bot code {
        background: #eff6ff;
        color: #1e40af;
        padding: 1px 5px;
        border-radius: 5px;
        font-size: 11px;
    }
    .ai-chip {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 9999px;
        padding: 5px 10px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s ease;
    }
    .ai-chip:hover {
        background: #dbeafe;
    }
    @media print {
        #mynikahAiLauncher, #mynikahAiPanel { display: none !important; }
    }
</style>

<button type="button" id="mynikahAiLauncher" onclick="mynikahAiToggle()" aria-label="Buka MyNikah AI Assistant">
    <span class="ai-dot"></span>
    <i class="fa-solid fa-wand-magic-sparkles"></i>
    <span>MyNikah AI</span>
</button>

<div id="mynikahAiPanel" role="dialog" aria-label="MyNikah AI Assistant">
    <!-- Header -->
    <div style="background: linear-gradient(135deg, #0b172a 0%, #1e3a8a 100%); color: #fff; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
            <div style="width: 36px; height: 36px; border-radius: 12px; background: rgba(59,130,246,0.28); border: 1px solid rgba(147,197,253,0.4); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i class="fa-solid fa-robot" style="color: #93c5fd; font-size: 16px;"></i>
            </div>
            <div style="min-width: 0;">
                <div style="font-size: 13px; font-weight: 800; line-height: 1.2;">MyNikah AI Assistant</div>
                <div id="mynikahAiMode" style="font-size: 10px; color: #bfdbfe; font-weight: 600;">Pembantu Pintar Permohonan Nikah</div>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 4px;">
            <button type="button" onclick="mynikahAiClear()" title="Kosongkan perbualan" style="background: transparent; border: none; color: #cbd5e1; padding: 6px 8px; border-radius: 8px; cursor: pointer;">
                <i class="fa-regular fa-trash-can" style="font-size: 12px;"></i>
            </button>
            <button type="button" onclick="mynikahAiToggle(false)" title="Tutup" style="background: transparent; border: none; color: #cbd5e1; padding: 6px 8px; border-radius: 8px; cursor: pointer;">
                <i class="fa-solid fa-xmark" style="font-size: 15px;"></i>
            </button>
        </div>
    </div>

    <!-- Quick Chips -->
    <div style="padding: 8px 12px; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; gap: 6px; overflow-x: auto;">
        <?php if ($aiWidgetRole === 'pemohon'): ?>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Apakah status permohonan saya sekarang?')">Status saya</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Tunjukkan profil dan maklumat pasangan serta wali saya')">Profil & Wali</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Apakah status dokumen saya yang sudah dimuat naik?')">Dokumen saya</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Apakah maklumat tarikh akad saya?')">Tarikh akad</button>
        <?php elseif ($aiWidgetRole === 'pegawai'): ?>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Apakah status dokumen negeri saya?')">Status negeri</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Tunjukkan profil pegawai saya')">Profil saya</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Terangkan 5 fasa permohonan nikah')">5 Fasa Nikah</button>
        <?php elseif ($aiWidgetRole === 'admin'): ?>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Ringkasan status keseluruhan sistem')">Ringkasan sistem</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Senarai 16 Jabatan Agama Islam')">16 Jabatan</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Terangkan 5 fasa permohonan nikah')">5 Fasa Nikah</button>
        <?php else: ?>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Bagaimana cara daftar dan log masuk?')">Cara daftar</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Senarai dokumen sokongan Kelantan?')">Dokumen Kelantan</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Senarai 16 Jabatan Agama Islam')">16 Jabatan</button>
            <button type="button" class="ai-chip" onclick="mynikahAiQuick('Terangkan 5 fasa permohonan nikah')">5 Fasa Nikah</button>
        <?php endif; ?>
    </div>

    <!-- Messages -->
    <div id="mynikahAiMessages"></div>

    <!-- Input Bar -->
    <form id="mynikahAiForm" onsubmit="return mynikahAiSend(event)" style="padding: 10px 12px; background: #ffffff; border-top: 1px solid #e2e8f0; display: flex; align-items: center; gap: 8px;">
        <input type="text" id="mynikahAiInput" placeholder="Tanya tentang permohonan atau dokumen..." autocomplete="off" style="flex: 1; border: 1px solid #cbd5e1; border-radius: 12px; padding: 9px 12px; font-size: 12.5px; color: #0f172a; outline: none; background: #f8fafc;">
        <button type="submit" id="mynikahAiSendBtn" style="background: #1d4ed8; color: #ffffff; border: none; border-radius: 12px; width: 38px; height: 38px; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i class="fa-solid fa-paper-plane" style="font-size: 13px;"></i>
        </button>
    </form>
</div>

<script>
(function () {
    const welcomeText = <?= json_encode($aiWidgetWelcome) ?>;
    const storageKey = 'mynikah_ai_chat_' + <?= json_encode($aiWidgetUserKey) ?>;
    const panel = document.getElementById('mynikahAiPanel');
    const msgBox = document.getElementById('mynikahAiMessages');
    const input = document.getElementById('mynikahAiInput');
    const sendBtn = document.getElementById('mynikahAiSendBtn');
    const modeLabel = document.getElementById('mynikahAiMode');
    let history = [];
    let busy = false;

    function escapeHtml(s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatAiText(raw) {
        let html = escapeHtml(raw);
        html = html.replace(/`([^`]+)`/g, '<code>$1</code>');
        html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        const lines = html.split('\n');
        let out = [];
        let inList = false;
        lines.forEach(line => {
            const trimmed = line.trim();
            if (/^[-*]\s+/.test(trimmed)) {
                if (!inList) { out.push('<ul>'); inList = true; }
                out.push('<li>' + trimmed.replace(/^[-*]\s+/, '') + '</li>');
            } else {
                if (inList) { out.push('</ul>'); inList = false; }
                if (trimmed === '') {
                    out.push('<div style="height:5px;"></div>');
                } else {
                    out.push('<div>' + line + '</div>');
                }
            }
        });
        if (inList) out.push('</ul>');
        return out.join('');
    }

    function saveHistory() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(history.slice(-16)));
        } catch (e) {}
    }

    function renderAll() {
        if (!msgBox) return;
        msgBox.innerHTML = '';
        if (history.length === 0) {
            const welcome = document.createElement('div');
            welcome.className = 'ai-msg ai-msg-bot';
            welcome.innerHTML = formatAiText(welcomeText);
            msgBox.appendChild(welcome);
            return;
        }
        history.forEach(item => {
            const div = document.createElement('div');
            div.className = 'ai-msg ' + (item.role === 'user' ? 'ai-msg-user' : 'ai-msg-bot');
            div.innerHTML = item.role === 'user' ? escapeHtml(item.text) : formatAiText(item.text);
            msgBox.appendChild(div);
        });
        msgBox.scrollTop = msgBox.scrollHeight;
    }

    try {
        const saved = localStorage.getItem(storageKey);
        if (saved) history = JSON.parse(saved) || [];
    } catch (e) { history = []; }
    renderAll();

    // Semak status sambungan Gemini API
    fetch('api/ai_chat.php')
        .then(r => r.json())
        .then(d => {
            if (modeLabel && d && d.ok) {
                modeLabel.textContent = d.configured
                    ? 'Gemini AI Aktif (' + (d.model || 'gemini') + ')'
                    : 'Mod Bantuan Tempatan (Sedia untuk Gemini API)';
            }
        })
        .catch(() => {});

    window.mynikahAiToggle = function (force) {
        if (!panel) return;
        const willOpen = (typeof force === 'boolean') ? force : !panel.classList.contains('ai-open');
        panel.classList.toggle('ai-open', willOpen);
        if (willOpen && input) {
            setTimeout(() => input.focus(), 60);
            msgBox.scrollTop = msgBox.scrollHeight;
        }
    };

    window.mynikahAiClear = function () {
        history = [];
        saveHistory();
        renderAll();
    };

    window.mynikahAiQuick = function (text) {
        if (!input) return;
        input.value = text;
        window.mynikahAiSend(new Event('submit'));
    };

    window.mynikahAiSend = function (ev) {
        if (ev && ev.preventDefault) ev.preventDefault();
        if (busy || !input) return false;
        const text = (input.value || '').trim();
        if (!text) return false;

        busy = true;
        input.value = '';
        if (sendBtn) sendBtn.disabled = true;

        history.push({ role: 'user', text: text });
        saveHistory();
        renderAll();

        const typing = document.createElement('div');
        typing.className = 'ai-msg ai-msg-bot';
        typing.innerHTML = '<span style="color:#64748b;">Sedang menaip...</span>';
        msgBox.appendChild(typing);
        msgBox.scrollTop = msgBox.scrollHeight;

        fetch('api/ai_chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                message: text,
                history: history.slice(0, -1).slice(-8)
            })
        })
        .then(r => r.json())
        .then(data => {
            typing.remove();
            const replyText = (data && data.reply) ? data.reply : 'Maaf, tiada jawapan diterima. Sila cuba semula.';
            history.push({ role: 'model', text: replyText });
            saveHistory();
            renderAll();
            if (modeLabel && data) {
                modeLabel.textContent = (data.source === 'gemini')
                    ? 'Gemini AI Aktif'
                    : 'Mod Bantuan Tempatan (Sedia untuk Gemini API)';
            }
        })
        .catch(() => {
            typing.remove();
            history.push({ role: 'model', text: 'Maaf, sambungan ke pelayan AI gagal buat sementara waktu. Sila cuba lagi.' });
            saveHistory();
            renderAll();
        })
        .finally(() => {
            busy = false;
            if (sendBtn) sendBtn.disabled = false;
            if (input) input.focus();
        });

        return false;
    };
})();
</script>
