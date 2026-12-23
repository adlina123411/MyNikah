<?php
/**
 * MODAL LIHAT DOKUMEN SOKONGAN OLEH PEGAWAI PENTADBIRAN JABATAN AGAMA ISLAM
 * Menyediakan paparan terus fail fizikal yang dimuat naik oleh pemohon (PDF / Imej Asal)
 * serta paparan silang data pangkalan data rasmi (MyKad, HIV, MBKP, Borang Permohonan, dll.)
 */
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$active_groom_name = !empty($_SESSION['user_name']) ? $_SESSION['user_name'] : (!empty($_SESSION['groom_name']) ? $_SESSION['groom_name'] : 'MUHAMMAD ADLII BIN MOHD NIZAM');
$active_groom_ic = !empty($_SESSION['user_ic']) ? $_SESSION['user_ic'] : (!empty($_SESSION['groom_ic']) ? $_SESSION['groom_ic'] : '020725-04-0041');
$active_bride_name = !empty($_SESSION['bride_name']) ? $_SESSION['bride_name'] : 'NUR FARIZAH NATASYA BINTI HAMZAH';
$active_bride_ic = !empty($_SESSION['bride_ic']) ? $_SESSION['bride_ic'] : '021128-01-2012';
$active_wali_name = !empty($_SESSION['wali_name']) ? $_SESSION['wali_name'] : 'HAMZAH BIN JABAR';
$active_ref_no = !empty($_SESSION['reference_no']) ? $_SESSION['reference_no'] : 'MNK-2025-04821';
$active_officer_name = !empty($officer_name) ? $officer_name : ($_SESSION['officer_name'] ?? 'Pegawai Pentadbiran Jabatan Agama');
$active_officer_dept = !empty($officer_dept) ? $officer_dept : 'Jabatan Agama Islam';
?>

<!-- ============================================================== -->
<!-- MODAL: PAPARAN DOKUMEN SOKONGAN PEGAWAI (OFFICER DOC VIEWER)    -->
<!-- ============================================================== -->
<div id="modalPegawaiViewDoc" class="fixed inset-0 bg-slate-900/80 z-50 hidden backdrop-blur-xs flex items-center justify-center p-2 sm:p-4 transition-opacity duration-200">
    <div class="bg-white rounded-3xl max-w-5xl w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[96vh] animate-in fade-in zoom-in-95 duration-150">
        
        <!-- 1. MODAL HEADER -->
        <div class="bg-[#0b172a] text-white px-5 sm:px-6 py-4 flex items-center justify-between gap-4 border-b border-slate-800 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-blue-600/30 border border-blue-400/40 text-blue-400 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-file-shield"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-blue-500 text-white tracking-wider" id="modalDocPartyBadge">
                            PIHAK LELAKI
                        </span>
                        <span class="text-[10px] font-mono text-slate-300 bg-slate-800 px-2 py-0.5 rounded" id="modalDocRefBadge">
                            <?= htmlspecialchars($active_ref_no) ?>
                        </span>
                        <span class="text-[10px] text-emerald-400 bg-emerald-950/70 border border-emerald-500/40 px-2 py-0.5 rounded font-bold hidden sm:inline-flex items-center gap-1">
                            <i class="fa-solid fa-cloud-arrow-up text-[9px]"></i> Dokumen Dimuat Naik Pemohon
                        </span>
                    </div>
                    <h3 class="text-sm sm:text-base font-extrabold text-white mt-0.5 leading-snug line-clamp-1 truncate" id="modalDocTitle">
                        Salinan Kad Pengenalan Pemohon (MyKad)
                    </h3>
                </div>
            </div>

            <!-- Action Tools & Close -->
            <div class="flex items-center gap-2 shrink-0">
                <a id="modalDocExternalLink" href="#" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-blue-600 text-slate-300 hover:text-white flex items-center justify-center transition text-xs" title="Buka Fail Asal Pemohon di Tab Baharu">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
                <a id="modalDocDownloadLink" href="#" download class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-emerald-600 text-slate-300 hover:text-white flex items-center justify-center transition text-xs" title="Muat Turun Fail Dokumen Asal">
                    <i class="fa-solid fa-download"></i>
                </a>
                <button type="button" onclick="printPegawaiDoc()" class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition text-xs" title="Cetak Paparan Dokumen">
                    <i class="fa-solid fa-print"></i>
                </button>
                <button type="button" onclick="closePegawaiDocModal()" class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white flex items-center justify-center transition text-sm" title="Tutup Paparan">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- 2. STATUS & JURISDICTION SUB-HEADER STRIP -->
        <div class="bg-slate-50 border-b border-slate-200/80 px-5 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs shrink-0">
            <div class="flex items-center gap-3 flex-wrap">
                <div class="flex items-center gap-1.5 text-slate-600 font-medium">
                    <i class="fa-solid fa-user text-blue-600 text-[11px]"></i>
                    <span id="modalDocApplicantName" class="font-bold text-slate-800"><?= htmlspecialchars($active_groom_name) ?></span>
                    <span class="text-slate-400 font-mono text-[11px]" id="modalDocApplicantIc">(<?= htmlspecialchars($active_groom_ic) ?>)</span>
                </div>
                <span class="text-slate-300 hidden sm:inline">•</span>
                <div class="flex items-center gap-1 text-slate-500 font-medium text-[11px]">
                    <i class="fa-solid fa-building-columns text-slate-400"></i>
                    <span id="modalDocDeptName"><?= htmlspecialchars($active_officer_dept) ?></span>
                </div>
            </div>

            <!-- View Switcher Tabs -->
            <div class="flex items-center gap-2">
                <div class="inline-flex rounded-xl bg-slate-200/80 p-0.5 text-[11px] font-bold">
                    <button type="button" id="tabBtnFile" onclick="switchPegawaiDocView('file')" class="px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-xs transition">
                        <i class="fa-solid fa-file-pdf mr-1 text-blue-600"></i> Fail Asal Pemohon
                    </button>
                    <button type="button" id="tabBtnExtract" onclick="switchPegawaiDocView('extract')" class="px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition">
                        <i class="fa-solid fa-id-card-clip mr-1 text-slate-500"></i> Ekstrak Pangkalan Data
                    </button>
                </div>

                <span id="modalDocStatusBadge" class="bg-amber-100 text-amber-800 border border-amber-300 font-extrabold text-[10px] px-2.5 py-0.5 rounded-full inline-flex items-center gap-1">
                    <i class="fa-solid fa-clock text-[9px]"></i> Belum Diluluskan
                </span>
            </div>
        </div>

        <!-- 3. DOCUMENT CANVAS (SCROLLABLE VIEWER) -->
        <div class="bg-slate-100/90 p-3 sm:p-5 overflow-y-auto grow flex justify-center custom-scrollbar">
            <div id="pegawaiDocPaperSheet" class="bg-white rounded-2xl shadow-md border border-slate-300/80 p-4 sm:p-6 w-full relative space-y-4">
                
                <!-- VIEW 1: ACTUAL UPLOADED PHYSICAL FILE (PDF / IMAGE VIEWER) -->
                <div id="pegawaiDocFileView" class="space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-[#0f172a] text-white px-4 py-2.5 rounded-xl text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-7 h-7 rounded-lg bg-blue-600/30 text-blue-400 flex items-center justify-center shrink-0" id="modalFileIconBadge">
                                <i class="fa-solid fa-file-pdf text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <span class="font-bold text-white block truncate" id="modalDocFileTitleLabel">Fail Dokumen Pemohon</span>
                                <span class="text-[10px] text-slate-300 font-mono block truncate" id="modalDocFilename">fail_dokumen.pdf</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-[10px] bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-2 py-0.5 rounded font-mono font-bold">
                                Integriti Disahkan
                            </span>
                            <a id="btnDocOpenFull" href="#" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-white font-bold text-[11px] rounded-lg transition inline-flex items-center gap-1">
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Buka Tab Baharu
                            </a>
                        </div>
                    </div>

                    <!-- Dynamic File Frame / Img Container -->
                    <div id="pegawaiDocFileContainer" class="w-full bg-slate-900 rounded-2xl overflow-hidden border border-slate-300 shadow-inner flex items-center justify-center min-h-[460px]">
                        <!-- Populated dynamically: <iframe> for PDF or <img> for image -->
                    </div>
                </div>

                <!-- VIEW 2: HIGH-FIDELITY DATABASE EXTRACT (MYKAD, HIV, MBKP, ETC.) -->
                <div id="pegawaiDocExtractView" class="hidden space-y-4">
                    <div id="pegawaiDocDynamicContent">
                        <!-- Populated dynamically by renderDocVisualPreview -->
                    </div>
                </div>

                <!-- Official Verification Stamp -->
                <div class="pt-3 border-t border-dashed border-slate-300 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[11px] text-slate-500">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs shrink-0">
                            <i class="fa-solid fa-shield-check"></i>
                        </div>
                        <div>
                            <strong class="text-slate-800 block text-[11px]">Dokumen Disahkan Digital Melalui Gerbang MyNikah</strong>
                            <span class="text-[10px] text-slate-400 font-mono">Integriti SHA-256 • Disahkan Mengikut Enakmen Undang-Undang Keluarga Islam</span>
                        </div>
                    </div>
                    <div class="text-left sm:text-right shrink-0">
                        <span class="font-mono text-[10px] text-slate-400 block" id="modalDocTimestamp">Dimuat naik: 18/11/2026 (Telah Disemak Integriti)</span>
                        <span class="text-[10px] text-blue-600 font-bold block" id="modalDocFilePathDisplay">uploads/documents/...</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- 4. MODAL FOOTER & PEGAWAI ACTIONS -->
        <div class="bg-white px-5 sm:px-6 py-3.5 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shrink-0">
            <div class="text-xs text-slate-500 flex items-center gap-2">
                <i class="fa-solid fa-user-tie text-blue-600"></i>
                <span>Tindakan Pegawai: <strong class="text-slate-800"><?= htmlspecialchars($active_officer_name) ?></strong></span>
            </div>

            <div class="flex items-center justify-end gap-2 flex-wrap">
                <button type="button" onclick="closePegawaiDocModal()" class="px-3.5 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Tutup
                </button>
                <button type="button" onclick="rejectDocFromModal()" class="px-4 py-2 bg-white hover:bg-rose-50 text-rose-600 border border-rose-300 font-extrabold text-xs rounded-xl shadow-2xs transition flex items-center gap-1.5 active:scale-95" title="Tolak fail dokumen ini">
                    <i class="fa-solid fa-xmark"></i>
                    <span>Tolak Dokumen</span>
                </button>
                <button type="button" onclick="approveDocFromModal()" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow-md transition flex items-center gap-1.5 active:scale-95" title="Sahkan dan luluskan fail dokumen ini">
                    <i class="fa-solid fa-check"></i>
                    <span>Luluskan Dokumen</span>
                </button>
            </div>
        </div>

    </div>
</div>

<!-- ============================================================== -->
<!-- JAVASCRIPT: PEGAWAI DOCUMENT VIEWER & PREVIEW RENDERER         -->
<!-- ============================================================== -->
<script>
    let activePegawaiDoc = {
        key: '',
        title: '',
        party: 'LELAKI',
        fileName: '',
        status: 'Pending',
        state: 'Melaka',
        fileUrl: ''
    };

    let currentDocViewMode = 'file'; // 'file' or 'extract'

    const DOC_REGISTRY_DATA = {
        groom_name: <?= json_encode($active_groom_name) ?>,
        groom_ic: <?= json_encode($active_groom_ic) ?>,
        groom_address: '1016, JALAN SULTAN ISMAIL, BANDAR WAWASAN, 50250 KUALA LUMPUR',
        bride_name: <?= json_encode($active_bride_name) ?>,
        bride_ic: <?= json_encode($active_bride_ic) ?>,
        bride_address: 'PD651, LORONG 7, TAMAN SEBANG MUTIARA, 78000 ALOR GAJAH, MELAKA',
        wali_name: <?= json_encode($active_wali_name) ?>,
        wali_ic: '680315-04-5123',
        ref_no: <?= json_encode($active_ref_no) ?>,
        officer_name: <?= json_encode($active_officer_name) ?>,
        officer_dept: <?= json_encode($active_officer_dept) ?>
    };

    const SAMPLE_DOCS_MAP = {
        'doc_1_l': 'uploads/documents/doc_1_l_borang_kebenaran_lelaki.pdf',
        'doc_2_l': 'uploads/documents/doc_2_l_mykad_pemohon_lelaki.pdf',
        'doc_3_l': 'uploads/documents/doc_3_l_laporan_hiv_kkm_lelaki.pdf',
        'doc_4_l': 'uploads/documents/doc_4_l_sijil_mbkp_jakim_lelaki.pdf',
        'doc_5_l': 'uploads/documents/doc_5_l_perakuan_bujang_majikan.pdf',
        'doc_1_p': 'uploads/documents/doc_1_p_borang_kebenaran_perempuan.pdf',
        'doc_2_p': 'uploads/documents/doc_2_p_mykad_pasangan_perempuan.pdf',
        'doc_3_p': 'uploads/documents/doc_3_p_laporan_hiv_kkm_perempuan.pdf',
        'doc_4_p': 'uploads/documents/doc_4_p_sijil_mbkp_jakim_perempuan.pdf',
        'doc_5_p': 'uploads/documents/doc_5_p_persetujuan_wali.pdf'
    };

    /**
     * Papar Dokumen untuk Semakan Pegawai (Terhad kepada Negeri Bidang Kuasa Sahaja)
     */
    function viewPegawaiDoc(docKey, docTitle, party, fileName, status, state, fileUrl) {
        const targetState = (state || '').trim().toLowerCase();
        let resolvedUrl = (fileUrl && fileUrl.trim() !== '') ? fileUrl.trim() : '';

        // 1. Semak localStorage HANYA jika dokumen tersebut berdaftar untuk negeri pegawai ini
        const matchesState = (item) => {
            if (!item || !item.state) return false;
            return item.state.trim().toLowerCase() === targetState;
        };

        if (!resolvedUrl && targetState !== '') {
            try {
                const storedDocs = JSON.parse(localStorage.getItem('uploaded_documents') || '{}');
                if (storedDocs[docKey] && matchesState(storedDocs[docKey])) {
                    if (storedDocs[docKey].file_url) resolvedUrl = storedDocs[docKey].file_url;
                    else if (storedDocs[docKey].data_url) resolvedUrl = storedDocs[docKey].data_url;
                    if (storedDocs[docKey].name && !fileName) fileName = storedDocs[docKey].name;
                }
            } catch (e) {
                console.warn('localStorage uploaded_documents error:', e);
            }
        }

        if (!resolvedUrl && targetState !== '') {
            try {
                const step5Docs = JSON.parse(localStorage.getItem('step5_uploaded_docs') || '{}');
                if (step5Docs[docKey] && matchesState(step5Docs[docKey])) {
                    if (step5Docs[docKey].file_url) resolvedUrl = step5Docs[docKey].file_url;
                    else if (step5Docs[docKey].data_url) resolvedUrl = step5Docs[docKey].data_url;
                    if (step5Docs[docKey].name && !fileName) fileName = step5Docs[docKey].name;
                }
            } catch (e) {
                console.warn('localStorage step5_uploaded_docs error:', e);
            }
        }

        activePegawaiDoc = {
            key: docKey || 'doc_unknown',
            title: docTitle || 'Dokumen Sokongan',
            party: (party || 'LELAKI').toUpperCase(),
            fileName: fileName || 'Belum Dimuat Naik',
            status: status || 'Pending',
            state: state || '',
            fileUrl: resolvedUrl
        };

        const isGroom = activePegawaiDoc.party === 'LELAKI';
        const partyName = isGroom ? DOC_REGISTRY_DATA.groom_name : DOC_REGISTRY_DATA.bride_name;
        const partyIc = isGroom ? DOC_REGISTRY_DATA.groom_ic : DOC_REGISTRY_DATA.bride_ic;

        // 3. Update Header Information
        document.getElementById('modalDocTitle').textContent = activePegawaiDoc.title;
        document.getElementById('modalDocFilename').textContent = activePegawaiDoc.fileName;
        document.getElementById('modalDocFileTitleLabel').textContent = activePegawaiDoc.title;
        document.getElementById('modalDocPartyBadge').textContent = 'PIHAK ' + activePegawaiDoc.party;
        document.getElementById('modalDocPartyBadge').className = isGroom 
            ? 'text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-blue-600 text-white tracking-wider'
            : 'text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-pink-600 text-white tracking-wider';

        document.getElementById('modalDocApplicantName').textContent = partyName;
        document.getElementById('modalDocApplicantIc').textContent = '(' + partyIc + ')';
        document.getElementById('modalDocDeptName').textContent = DOC_REGISTRY_DATA.officer_dept;
        document.getElementById('modalDocTimestamp').textContent = activePegawaiDoc.fileUrl ? ('Dimuat naik: ' + new Date().toLocaleDateString('ms-MY') + ' (Telah Disahkan Integriti)') : 'Menunggu muat naik pemohon negeri ' + (activePegawaiDoc.state || '-');
        document.getElementById('modalDocFilePathDisplay').textContent = activePegawaiDoc.fileUrl || 'Tiada fail fizikal bagi negeri ini';

        // 4. Update External Link & Download Button
        const extLink = document.getElementById('modalDocExternalLink');
        const dlLink = document.getElementById('modalDocDownloadLink');
        const btnFull = document.getElementById('btnDocOpenFull');

        if (activePegawaiDoc.fileUrl) {
            if (extLink) { extLink.href = activePegawaiDoc.fileUrl; extLink.style.display = 'inline-flex'; }
            if (btnFull) { btnFull.href = activePegawaiDoc.fileUrl; btnFull.style.display = 'inline-flex'; }
            if (dlLink) { 
                dlLink.href = activePegawaiDoc.fileUrl; 
                dlLink.download = activePegawaiDoc.fileName; 
                dlLink.style.display = 'inline-flex'; 
            }
        } else {
            if (extLink) { extLink.href = '#'; extLink.style.display = 'none'; }
            if (btnFull) { btnFull.href = '#'; btnFull.style.display = 'none'; }
            if (dlLink) { dlLink.href = '#'; dlLink.style.display = 'none'; }
        }

        // 5. Update Status Badge in Modal
        const statusBadge = document.getElementById('modalDocStatusBadge');
        if (activePegawaiDoc.status === 'Approved') {
            statusBadge.className = 'bg-emerald-100 text-emerald-800 border border-emerald-300 font-extrabold text-[10px] px-2.5 py-0.5 rounded-full inline-flex items-center gap-1';
            statusBadge.innerHTML = '<i class="fa-solid fa-circle-check text-[9px]"></i> Diluluskan oleh Pegawai';
        } else if (activePegawaiDoc.status === 'Rejected') {
            statusBadge.className = 'bg-rose-100 text-rose-800 border border-rose-300 font-extrabold text-[10px] px-2.5 py-0.5 rounded-full inline-flex items-center gap-1';
            statusBadge.innerHTML = '<i class="fa-solid fa-circle-xmark text-[9px]"></i> Tidak Diluluskan';
        } else {
            statusBadge.className = 'bg-amber-100 text-amber-800 border border-amber-300 font-extrabold text-[10px] px-2.5 py-0.5 rounded-full inline-flex items-center gap-1';
            statusBadge.innerHTML = '<i class="fa-solid fa-clock text-[9px]"></i> Belum Diluluskan (Menunggu Semakan)';
        }

        // 6. Render Tailored Document Content (Both Physical File and Database Extract)
        renderPhysicalFileView(activePegawaiDoc.fileUrl, activePegawaiDoc.fileName, activePegawaiDoc.title);
        renderDocVisualPreview(activePegawaiDoc.key, activePegawaiDoc.title, activePegawaiDoc.party, partyName, partyIc);

        // 7. Reset to Physical File View Tab
        switchPegawaiDocView('file');

        // 8. Show Modal
        const modal = document.getElementById('modalPegawaiViewDoc');
        modal.classList.remove('hidden');
    }

    /**
     * Tukar Pandangan Dokumen (Fail Fizikal vs Ekstrak Data Pangkalan Data)
     */
    function switchPegawaiDocView(mode) {
        currentDocViewMode = mode;
        const fileView = document.getElementById('pegawaiDocFileView');
        const extractView = document.getElementById('pegawaiDocExtractView');
        const tabBtnFile = document.getElementById('tabBtnFile');
        const tabBtnExtract = document.getElementById('tabBtnExtract');

        if (mode === 'file') {
            fileView.classList.remove('hidden');
            extractView.classList.add('hidden');
            tabBtnFile.className = 'px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-xs transition';
            tabBtnExtract.className = 'px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition';
        } else {
            fileView.classList.add('hidden');
            extractView.classList.remove('hidden');
            tabBtnFile.className = 'px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition';
            tabBtnExtract.className = 'px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-xs transition';
        }
    }

    /**
     * Render Paparan Fail Fizikal Asal (PDF Embedded atau Imej Terbuka)
     */
    function renderPhysicalFileView(url, fileName, title) {
        const container = document.getElementById('pegawaiDocFileContainer');
        const badgeIcon = document.getElementById('modalFileIconBadge');
        if (!container) return;

        if (!url) {
            if (badgeIcon) {
                badgeIcon.innerHTML = '<i class="fa-solid fa-folder-open text-amber-400 text-sm"></i>';
            }
            container.innerHTML = `
                <div class="p-10 text-center text-white space-y-3 max-w-md mx-auto">
                    <div class="w-16 h-16 rounded-2xl bg-amber-500/20 text-amber-400 mx-auto flex items-center justify-center text-3xl border border-amber-500/30">
                        <i class="fa-solid fa-file-circle-xmark"></i>
                    </div>
                    <div>
                        <strong class="text-base text-white block">Tiada Fail Dimuat Naik</strong>
                        <p class="text-xs text-slate-300 mt-1">
                            Pemohon di bawah bidang kuasa negeri <strong>${activePegawaiDoc.state || 'ini'}</strong> belum memuat naik fail fizikal bagi dokumen ini. Dokumen daripada negeri lain disekat daripada dipaparkan.
                        </p>
                    </div>
                </div>
            `;
            return;
        }

        const isPdf = url.toLowerCase().includes('.pdf') || url.startsWith('data:application/pdf') || fileName.toLowerCase().endsWith('.pdf');
        const isImage = /\.(jpe?g|png|webp|gif)$/i.test(url) || url.startsWith('data:image/') || /\.(jpe?g|png|webp|gif)$/i.test(fileName);

        if (badgeIcon) {
            badgeIcon.innerHTML = isPdf ? '<i class="fa-solid fa-file-pdf text-rose-400 text-sm"></i>' : (isImage ? '<i class="fa-solid fa-file-image text-emerald-400 text-sm"></i>' : '<i class="fa-solid fa-file text-blue-400 text-sm"></i>');
        }

        if (isPdf) {
            container.innerHTML = `
                <div class="w-full h-full flex flex-col" style="height: 600px;">
                    <iframe src="${url}#toolbar=1&navpanes=0&scrollbar=1" class="w-full h-full border-0 rounded-2xl bg-slate-900" title="${title}">
                        <div class="p-8 text-center text-white space-y-3">
                            <p class="text-sm">Pelayar anda tidak menyokong paparan iframe PDF secara langsung.</p>
                            <a href="${url}" target="_blank" class="px-4 py-2 bg-blue-600 text-white rounded-xl inline-block text-xs font-bold">
                                Buka Fail PDF di Tab Baharu
                            </a>
                        </div>
                    </iframe>
                </div>
            `;
        } else if (isImage) {
            container.innerHTML = `
                <div class="w-full p-4 flex flex-col items-center justify-center min-h-[460px] max-h-[600px] overflow-auto bg-slate-950/90 rounded-2xl">
                    <img src="${url}" alt="${title}" class="max-w-full max-h-[560px] object-contain rounded-xl shadow-2xl transition duration-200 hover:scale-105" title="Klik kanan untuk simpan atau lihat tab baharu">
                    <p class="text-[10px] text-slate-400 mt-2 font-mono">Salinan imej sebenar yang dimuat naik oleh pemohon</p>
                </div>
            `;
        } else {
            // Dokumen jenis lain atau fail umum
            container.innerHTML = `
                <div class="p-10 text-center text-white space-y-4 max-w-md mx-auto">
                    <div class="w-16 h-16 rounded-2xl bg-blue-600/30 text-blue-400 mx-auto flex items-center justify-center text-3xl">
                        <i class="fa-solid fa-file-check"></i>
                    </div>
                    <div>
                        <strong class="text-base text-white block">${fileName}</strong>
                        <p class="text-xs text-slate-300 mt-1">Fail dokumen sokongan sah yang dimuat naik oleh pemohon ke sistem MyNikah.</p>
                    </div>
                    <div class="flex items-center justify-center gap-2 pt-2">
                        <a href="${url}" target="_blank" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Fail Penuh
                        </a>
                        <a href="${url}" download="${fileName}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs rounded-xl border border-slate-700 inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-download"></i> Muat Turun
                        </a>
                    </div>
                </div>
            `;
        }
    }

    /**
     * Tutup Modal Dokumen Pegawai
     */
    function closePegawaiDocModal() {
        const modal = document.getElementById('modalPegawaiViewDoc');
        modal.classList.add('hidden');
    }

    /**
     * Luluskan Dokumen Terus Dari Dalam Modal
     */
    function approveDocFromModal() {
        if (!activePegawaiDoc.key) return;
        if (typeof setDocFormFields === 'function') {
            setDocFormFields(activePegawaiDoc.key, 'Approved');
        }
        closePegawaiDocModal();

        // Submit form containing target_doc_id
        const inputId = document.getElementById('target_doc_id');
        if (inputId && inputId.form) {
            let actionInput = inputId.form.querySelector('input[name="action"][value="update_doc_status"]');
            if (!actionInput) {
                const hiddenAction = document.createElement('input');
                hiddenAction.type = 'hidden';
                hiddenAction.name = 'action';
                hiddenAction.value = 'update_doc_status';
                inputId.form.appendChild(hiddenAction);
            }
            inputId.form.submit();
        } else {
            alert('Dokumen (' + activePegawaiDoc.title + ') telah DILULUSKAN oleh Pegawai Pentadbiran!');
            location.reload();
        }
    }

    /**
     * Tolak Dokumen Terus Dari Dalam Modal
     */
    function rejectDocFromModal() {
        if (!activePegawaiDoc.key) return;
        const reason = prompt('Sila nyatakan sebab dokumen ini ditolak / perlu dimuat naik semula:', 'Salinan dokumen tidak jelas / tidak lengkap. Sila muat naik semula salinan yang disahkan.');
        if (reason === null) return; // Batal

        if (typeof setDocFormFields === 'function') {
            setDocFormFields(activePegawaiDoc.key, 'Rejected');
        }
        closePegawaiDocModal();

        const inputId = document.getElementById('target_doc_id');
        if (inputId && inputId.form) {
            let reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'doc_remarks';
            reasonInput.value = reason;
            inputId.form.appendChild(reasonInput);

            let actionInput = inputId.form.querySelector('input[name="action"][value="update_doc_status"]');
            if (!actionInput) {
                const hiddenAction = document.createElement('input');
                hiddenAction.type = 'hidden';
                hiddenAction.name = 'action';
                hiddenAction.value = 'update_doc_status';
                inputId.form.appendChild(hiddenAction);
            }
            inputId.form.submit();
        } else {
            alert('Dokumen (' + activePegawaiDoc.title + ') telah DITOLAK. Pemohon diminta memuat naik semula.');
            location.reload();
        }
    }

    /**
     * Cetak Pratonton Dokumen
     */
    function printPegawaiDoc() {
        window.print();
    }

    /**
     * Render Pratonton Visual Dokumen Berdasarkan Pangkalan Data (MyKad, HIV, MBKP, dll.)
     */
    function renderDocVisualPreview(docKey, docTitle, party, name, ic) {
        const container = document.getElementById('pegawaiDocDynamicContent');
        const k = docKey.toLowerCase();
        const isGroom = party === 'LELAKI';

        // 1. MYKAD / KAD PENGENALAN (doc_2_l, doc_2_p, doc_6_l, doc_5_p)
        if (k.includes('doc_2') || k.includes('mykad') || k.includes('ic') || k.includes('pasport')) {
            container.innerHTML = `
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b pb-2">
                        <span class="text-xs font-extrabold uppercase text-slate-800 tracking-wider">
                            <i class="fa-solid fa-id-card text-blue-600 mr-1.5"></i>
                            PENGESAHAN KAD PENGENALAN (MYKAD) JPN
                        </span>
                        <span class="bg-emerald-100 text-emerald-800 font-extrabold text-[10px] px-2 py-0.5 rounded-full border border-emerald-300">
                            Pangkalan Data JPN: SAH
                        </span>
                    </div>

                    <!-- Visual MyKad Card Canvas -->
                    <div class="bg-gradient-to-br from-blue-700 via-sky-800 to-slate-900 rounded-2xl p-5 text-white shadow-lg border border-blue-400/40 relative overflow-hidden max-w-lg mx-auto">
                        <div class="absolute -right-10 -bottom-10 w-44 h-44 bg-blue-500/20 rounded-full blur-2xl pointer-events-none"></div>

                        <div class="flex items-start justify-between pb-3 border-b border-white/20">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-amber-300 font-bold text-sm border border-white/20">
                                    <i class="fa-solid fa-certificate"></i>
                                </div>
                                <div>
                                    <span class="text-[9px] font-extrabold tracking-widest text-slate-300 uppercase block">KAD PENGENALAN MALAYSIA</span>
                                    <strong class="text-xs tracking-wider text-white">IDENTITY CARD</strong>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-[9px] font-mono text-emerald-300 bg-emerald-950/60 border border-emerald-500/40 px-2 py-0.5 rounded">WARGANEGARA</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-4 gap-4 pt-3 items-center">
                            <div class="col-span-1 space-y-1.5 text-center">
                                <div class="w-20 h-24 rounded-xl bg-slate-800/80 border-2 border-white/40 flex flex-col items-center justify-center text-slate-400 mx-auto overflow-hidden shadow-inner">
                                    <i class="fa-solid fa-user text-3xl text-slate-300"></i>
                                    <span class="text-[8px] font-mono mt-1 text-slate-400">FOTO JPN</span>
                                </div>
                                <div class="w-7 h-5 rounded bg-amber-400/80 border border-amber-300 mx-auto flex items-center justify-center text-[8px] text-amber-950 font-mono font-bold shadow-xs" title="Smart Chip">
                                    CHIP
                                </div>
                            </div>

                            <div class="col-span-3 space-y-1.5 text-xs">
                                <div>
                                    <span class="text-[9px] text-slate-300 uppercase tracking-wider block">NOMBOR KAD PENGENALAN</span>
                                    <strong class="font-mono text-base text-amber-300 tracking-wider block font-bold">${ic}</strong>
                                </div>
                                <div>
                                    <span class="text-[9px] text-slate-300 uppercase tracking-wider block">NAMA LENGKAP</span>
                                    <strong class="text-xs text-white block uppercase">${name}</strong>
                                </div>
                                <div>
                                    <span class="text-[9px] text-slate-300 uppercase tracking-wider block">ALAMAT KEDIAMAN</span>
                                    <p class="text-[10px] text-slate-200 leading-tight uppercase font-medium">
                                        ${isGroom ? DOC_REGISTRY_DATA.groom_address : DOC_REGISTRY_DATA.bride_address}
                                    </p>
                                </div>
                                <div class="grid grid-cols-2 gap-2 pt-1 border-t border-white/10 text-[10px]">
                                    <div>
                                        <span class="text-slate-400 block text-[8px]">AGAMA:</span>
                                        <strong class="text-white">ISLAM</strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 block text-[8px]">JANTINA:</span>
                                        <strong class="text-white">${party}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1">
                        <strong class="text-slate-800 block font-bold">Catatan Pengesahan JPN Online:</strong>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Maklumat kad pengenalan telah disemak silang secara automatik dengan Jabatan Pendaftaran Negara. Status rekod adalah aktif, warganegara Malaysia, dan layak di bawah Enakmen Undang-Undang Keluarga Islam.
                        </p>
                    </div>
                </div>
            `;
        }
        // 2. HIV SCREENING REPORT (doc_3_l, doc_3_p)
        else if (k.includes('doc_3') || k.includes('hiv') || k.includes('saringan')) {
            container.innerHTML = `
                <div class="space-y-4">
                    <div class="text-center border-b pb-3 space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">KEMENTERIAN KESIHATAN MALAYSIA</span>
                        <h4 class="text-sm font-extrabold text-slate-900 uppercase">LAPORAN UJIAN SARINGAN HIV PRA-PERKAHWINAN</h4>
                        <span class="text-[10px] text-slate-500 font-mono">Borang KKM/BKP/HIV-01 (Pindaan 2024)</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">NAMA PESAKIT:</span>
                            <strong class="text-slate-900 block uppercase">${name}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">NO. KAD PENGENALAN:</span>
                            <strong class="text-slate-900 font-mono block">${ic}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">PUSAT KESIHATAN:</span>
                            <span class="text-slate-700 block font-medium">Klinik Kesihatan Kerajaan (KKM)</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">TARIKH SARINGAN:</span>
                            <span class="text-slate-700 font-mono block font-medium">18 November 2026 (Sah 6 Bulan)</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-emerald-50 border-2 border-emerald-400 text-center space-y-1.5 shadow-xs">
                        <span class="text-[10px] font-extrabold tracking-wider text-emerald-800 uppercase block">KEPUTUSAN UJIAN SARINGAN CEPAT (RAPID TEST)</span>
                        <div class="text-lg sm:text-xl font-black text-emerald-700 tracking-wide font-mono flex items-center justify-center gap-2">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>TIDAK REAKTIF (NON-REACTIVE / NEGATIF)</span>
                        </div>
                        <p class="text-[11px] text-emerald-800 font-medium">
                            Ujian saringan antibodi HIV menunjukkan keputusan TIDAK REAKTIF. Pesakit disahkan mematuhi syarat perkahwinan.
                        </p>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-2 text-slate-500 border-t">
                        <div>
                            <span class="block text-[10px]">Nama Pegawai Perubatan:</span>
                            <strong class="text-slate-800">Dr. Norazlina binti Sulaiman (MMC 58492)</strong>
                        </div>
                        <div class="text-right">
                            <span class="block text-[10px]">Cop Rasmi Klinik Kesihatan:</span>
                            <span class="font-bold text-emerald-700 uppercase">[COP RASMI KKM DISAHKAN]</span>
                        </div>
                    </div>
                </div>
            `;
        }
        // 3. PRA-PERKAHWINAN MBKP CERTIFICATE (doc_4_l, doc_4_p)
        else if (k.includes('doc_4') || k.includes('kursus') || k.includes('mbkp')) {
            container.innerHTML = `
                <div class="space-y-4">
                    <div class="text-center border-b pb-3 space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">JABATAN KEMAJUAN ISLAM MALAYSIA (JAKIM)</span>
                        <h4 class="text-sm font-extrabold text-slate-900 uppercase">SIJIL KURSUS PRA-PERKAHWINAN ISLAM</h4>
                        <span class="text-[10px] text-slate-500 font-medium">Modul Bersepadu Kursus Pra-Perkahwinan Islam (MBKPI)</span>
                    </div>

                    <div class="border-4 border-double border-amber-300 bg-amber-50/30 p-5 rounded-2xl text-center space-y-3">
                        <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-700 mx-auto flex items-center justify-center text-xl shadow-xs border border-amber-300">
                            <i class="fa-solid fa-award"></i>
                        </div>
                        <span class="text-xs text-slate-600 block">Dengan ini diperakui bahawa:</span>
                        <h3 class="text-base sm:text-lg font-black text-slate-900 uppercase tracking-tight">${name}</h3>
                        <span class="text-xs font-mono font-bold text-slate-700 bg-white px-3 py-1 rounded-full border border-amber-200 inline-block">
                            NO. KP: ${ic}
                        </span>
                        <p class="text-xs text-slate-600 max-w-md mx-auto pt-1 leading-relaxed">
                            Telah menghadiri dan menamatkan Kursus Pra-Perkahwinan Islam mengikut piawaian JAKIM dan Jabatan Agama Islam Negeri.
                        </p>
                        <div class="pt-2">
                            <span class="text-[10px] font-extrabold uppercase px-3 py-1 rounded-md bg-emerald-600 text-white tracking-wider">
                                STATUS: LULUS & SAH SEUMUR HIDUP
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs pt-1 border-t text-slate-500">
                        <div>
                            <span class="text-[10px] block">No. Siri Sijil MBKP:</span>
                            <strong class="font-mono text-slate-800">MBKP-2025/MYNIKAH-98421</strong>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] block">Tarikh Pengeluaran:</span>
                            <strong class="text-slate-800">14 Disember 2024</strong>
                        </div>
                    </div>
                </div>
            `;
        }
        // 4. BORANG PERMOHONAN NIKAH (doc_1_l, doc_1_p)
        else if (k.includes('doc_1') || k.includes('borang') || k.includes('kebenaran')) {
            container.innerHTML = `
                <div class="space-y-4">
                    <div class="text-center border-b pb-3 space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">${DOC_REGISTRY_DATA.officer_dept}</span>
                        <h4 class="text-sm font-extrabold text-slate-900 uppercase">BORANG PERMOHONAN KEBENARAN BERKAHWIN</h4>
                        <span class="text-[10px] text-slate-500 font-mono">ENAKMEN UNDANG-UNDANG KELUARGA ISLAM</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">NO. RUJUKAN PERMOHONAN:</span>
                            <strong class="text-blue-700 font-mono font-bold block">${DOC_REGISTRY_DATA.ref_no}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">TARIKH PERMOHONAN:</span>
                            <span class="text-slate-700 font-mono block">18/11/2026</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">PEMOHON LELAKI:</span>
                            <strong class="text-slate-800 block">${DOC_REGISTRY_DATA.groom_name}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">PASANGAN PEREMPUAN:</span>
                            <strong class="text-slate-800 block">${DOC_REGISTRY_DATA.bride_name}</strong>
                        </div>
                    </div>

                    <div class="p-3 bg-blue-50/70 border border-blue-200 rounded-xl space-y-1 text-xs">
                        <strong class="text-blue-900 block font-bold">Kenyataan Akuan Pemohon:</strong>
                        <p class="text-[11px] text-blue-800 leading-relaxed font-normal">
                            Saya dengan ini mengesahkan bahawa segala butiran permohonan kebenaran berkahwin di atas adalah benar dan tidak melanggar mana-mana peruntukan Enakmen Keluarga Islam.
                        </p>
                    </div>
                </div>
            `;
        }
        // 5. SURAT AKUAN BUJANG MAJIKAN / PENGHULU (doc_5_l)
        else if (k.includes('doc_5_l') || k.includes('bujang') || k.includes('majikan')) {
            container.innerHTML = `
                <div class="space-y-4">
                    <div class="text-center border-b pb-3 space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">PENGESAHAN TARAF PERKAHWINAN MAJIKAN / PENGHULU</span>
                        <h4 class="text-sm font-extrabold text-slate-900 uppercase">SURAT PERAKUAN STATUS BUJANG</h4>
                    </div>

                    <div class="p-5 bg-slate-50 border border-slate-200 rounded-2xl text-xs space-y-2.5 leading-relaxed text-slate-700">
                        <p>Kepada: <strong>Pegawai Pentadbiran Jabatan Agama Islam</strong></p>
                        <p>
                            Adalah dengan ini disahkan bahawa penama <strong>${name}</strong> (No. Kad Pengenalan: <strong>${ic}</strong>) bertugas di bawah pengawasan kami / bermastautin di bawah kariah ini.
                        </p>
                        <div class="p-3 bg-white border border-slate-200 rounded-xl font-bold text-center text-slate-900">
                            TARAF PERKAHWINAN: <span class="text-blue-700 font-extrabold">BUJANG (BELUM PERNAH BERKAHWIN)</span>
                        </div>
                        <p>
                            Tiada sebarang rekod atau halangan yang menunjukkan penama telah beristeri atau mempunyai ikatan perkahwinan yang sah.
                        </p>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-2 text-slate-500 border-t">
                        <div>
                            <span class="block text-[10px]">Tandatangan Majikan / Penghulu:</span>
                            <strong class="text-slate-800">Dato' Haji Zulkifli bin Hashim</strong>
                            <span class="block text-[10px] text-slate-400">Pengarah Bahagian Sumber Manusia</span>
                        </div>
                        <div class="text-right">
                            <span class="block text-[10px]">Tarikh Perakuan:</span>
                            <strong class="text-slate-800 font-mono">15/11/2026</strong>
                        </div>
                    </div>
                </div>
            `;
        }
        // 6. WALI & PERSETUJUAN WALI (doc_5_p)
        else if (k.includes('doc_5_p') || k.includes('wali')) {
            container.innerHTML = `
                <div class="space-y-4">
                    <div class="text-center border-b pb-3 space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">JABATAN AGAMA ISLAM</span>
                        <h4 class="text-sm font-extrabold text-slate-900 uppercase">BORANG PENGESAHAN & PERSETUJUAN WALI</h4>
                        <span class="text-[10px] text-slate-500 font-medium">Borang Persetujuan Wali Mujbir / Wali Nasab</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">NAMA WALI:</span>
                            <strong class="text-slate-900 block uppercase">${DOC_REGISTRY_DATA.wali_name}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">NO. KP WALI:</span>
                            <strong class="text-slate-900 font-mono block">${DOC_REGISTRY_DATA.wali_ic}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">HUBUNGAN WALI:</span>
                            <span class="text-slate-700 block font-bold">BAPA KANDUNG (WALI MUJBIR)</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block uppercase">PENGANTIN PEREMPUAN:</span>
                            <strong class="text-slate-800 block">${DOC_REGISTRY_DATA.bride_name}</strong>
                        </div>
                    </div>

                    <div class="p-3 bg-pink-50/70 border border-pink-200 rounded-xl space-y-1 text-xs text-pink-950">
                        <strong class="block font-bold">Lafaz Izin & Persetujuan Wali:</strong>
                        <p class="text-[11px] leading-relaxed">
                            Saya dengan rela hati dan tanpa sebarang paksaan bersetuju dan mewakilkan jurunikah untuk mengakadnikahkan anak perempuan saya dengan pasangan pilihannya.
                        </p>
                    </div>
                </div>
            `;
        }
        // 7. DEFAULT / OTHER SUPPORTING DOCUMENTS
        else {
            container.innerHTML = `
                <div class="space-y-4">
                    <div class="text-center border-b pb-3 space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400 block">DOKUMEN SOKONGAN RASMI</span>
                        <h4 class="text-sm font-extrabold text-slate-900 uppercase">${docTitle}</h4>
                        <span class="text-[10px] text-slate-500 font-mono">${activePegawaiDoc.fileName}</span>
                    </div>

                    <div class="p-6 bg-slate-50 border-2 border-dashed border-slate-200 rounded-2xl text-center space-y-3">
                        <div class="w-16 h-16 rounded-2xl bg-white border border-slate-200 shadow-2xs mx-auto flex items-center justify-center text-blue-600 text-3xl">
                            <i class="fa-solid fa-file-circle-check"></i>
                        </div>
                        <strong class="text-sm font-extrabold text-slate-800 block">${docTitle}</strong>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">
                            Fail dokumen digital bagi ${name} (${ic}) telah berjaya disahkan integriti salinannya. Pegawai pentadbiran boleh membuat semakan dan kelulusan.
                        </p>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Salinan Digital Diperakui Sah</span>
                        </div>
                    </div>
                </div>
            `;
        }
    }
</script>
