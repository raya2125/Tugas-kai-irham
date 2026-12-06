/**
 * KAI SIGAP - Interaksi UI Frontend
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Live Clock WIB pada Hero Banner (Dashboard)
  const dateEl = document.getElementById('heroClockDate');
  const timeEl = document.getElementById('heroClockTime');
  if (dateEl && timeEl) {
    const hari = ['MINGGU', 'SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'];
    const bulan = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
    const updateClock = () => {
      const now = new Date();
      const d = String(now.getDate()).padStart(2, '0');
      const h = String(now.getHours()).padStart(2, '0');
      const m = String(now.getMinutes()).padStart(2, '0');
      dateEl.textContent = `${hari[now.getDay()]}, ${d} ${bulan[now.getMonth()]} ${now.getFullYear()}`;
      timeEl.textContent = `${h}:${m} WIB`;
    };
    updateClock();
    setInterval(updateClock, 15000);
  }

  // 2. Mobile Sidebar Drawer
  const mobileBtn = document.getElementById('mobileMenuBtn');
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  if (mobileBtn && sidebar && backdrop) {
    const closeSidebar = () => {
      sidebar.classList.remove('open');
      backdrop.classList.remove('open');
    };
    mobileBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      backdrop.classList.toggle('open');
    });
    backdrop.addEventListener('click', closeSidebar);
  }

  // 3. Dropdowns (Notifikasi & Profil)
  const setupDropdown = (btnId, menuId) => {
    const btn = document.getElementById(btnId);
    const menu = document.getElementById(menuId);
    if (!btn || !menu) return;
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      document.querySelectorAll('.dropdown-menu.open').forEach((m) => {
        if (m !== menu) m.classList.remove('open');
      });
      menu.classList.toggle('open');
    });
  };
  setupDropdown('notifBtn', 'notifMenu');
  setupDropdown('profileBtn', 'profileMenu');

  document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-menu.open').forEach((m) => m.classList.remove('open'));
  });
  document.querySelectorAll('.dropdown-menu').forEach((m) => {
    m.addEventListener('click', (e) => e.stopPropagation());
  });

  // 4. Accordion Panduan & Solusi
  document.querySelectorAll('.guide-toggle-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const card = btn.closest('.guide-card');
      if (card) card.classList.toggle('open');
    });
  });

  // 5. Admin Edit Panduan Toggle
  document.querySelectorAll('.guide-edit-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
      const panel = btn.nextElementSibling;
      if (panel) panel.classList.toggle('open');
    });
  });

  // 6. Drag & Drop Upload File (Buat Tiket)
  const dropzone = document.getElementById('ticketDropzone');
  const fileInput = document.getElementById('ticketFileInput');
  const previewList = document.getElementById('ticketFilePreview');
  const pickBtn = document.getElementById('pickFileBtn');

  if (dropzone && fileInput && previewList) {
    let selectedFiles = [];

    const renderFiles = () => {
      const dt = new DataTransfer();
      previewList.innerHTML = '';
      selectedFiles.forEach((file, idx) => {
        dt.items.add(file);
        const row = document.createElement('div');
        row.className = 'file-preview-item';
        const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
        row.innerHTML = `<span><strong>${escapeHtml(file.name)}</strong> (${sizeMB} MB)</span>`;
        const rm = document.createElement('button');
        rm.type = 'button';
        rm.className = 'link-mini-btn';
        rm.style.color = '#DC2626';
        rm.textContent = 'Hapus';
        rm.onclick = () => {
          selectedFiles.splice(idx, 1);
          renderFiles();
        };
        row.appendChild(rm);
        previewList.appendChild(row);
      });
      fileInput.files = dt.files;
    };

    const addFiles = (files) => {
      for (const f of files) {
        if (selectedFiles.length >= 5) {
          alert('Maksimal 5 file lampiran.');
          break;
        }
        if (f.size > 50 * 1024 * 1024) {
          alert(`File "${f.name}" melebihi batas 50 MB.`);
          continue;
        }
        selectedFiles.push(f);
      }
      renderFiles();
    };

    if (pickBtn) {
      pickBtn.addEventListener('click', () => fileInput.click());
    }

    fileInput.addEventListener('change', () => {
      if (fileInput.files.length > 0) {
        addFiles(Array.from(fileInput.files));
      }
    });

    ['dragenter', 'dragover'].forEach((ev) => {
      dropzone.addEventListener(ev, (e) => {
        e.preventDefault();
        dropzone.classList.add('drag-over');
      });
    });

    ['dragleave', 'drop'].forEach((ev) => {
      dropzone.addEventListener(ev, (e) => {
        e.preventDefault();
        dropzone.classList.remove('drag-over');
      });
    });

    dropzone.addEventListener('drop', (e) => {
      if (e.dataTransfer && e.dataTransfer.files.length > 0) {
        addFiles(Array.from(e.dataTransfer.files));
      }
    });
  }

  // 7. Stepper Highlight saat isi form Buat Tiket
  const stationSel = document.getElementById('stationSelect');
  const titleInput = document.getElementById('ticketTitleInput');
  const step1 = document.getElementById('stepNode1');
  const step2 = document.getElementById('stepNode2');
  const step3 = document.getElementById('stepNode3');
  if (stationSel && step1 && step2 && step3) {
    const syncStepper = () => {
      step1.classList.add('active');
      if (stationSel.value !== '') step2.classList.add('active');
      if (titleInput && titleInput.value.trim() !== '') step3.classList.add('active');
    };
    stationSel.addEventListener('change', syncStepper);
    if (titleInput) titleInput.addEventListener('input', syncStepper);
    syncStepper();
  }

  // 8. Chat Attachment Preview
  const chatFileInput = document.getElementById('chatFileInput');
  const chatFileInfo = document.getElementById('chatFileInfo');
  if (chatFileInput && chatFileInfo) {
    chatFileInput.addEventListener('change', () => {
      const files = Array.from(chatFileInput.files);
      if (files.length > 5) {
        alert('Maksimal 5 file lampiran pesan.');
        chatFileInput.value = '';
        chatFileInfo.textContent = '';
        return;
      }
      chatFileInfo.textContent = files.length
        ? `${files.length} file dipilih: ${files.map((f) => f.name).join(', ')}`
        : '';
    });
  }
});

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}

function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('open');
}
