// ── Navigation vers détail événement ──
// Empêche la navigation si on clique sur le bouton supprimer
function goToEvent(e, id) {
  if(e.target.closest('.btn-icon')) return;
  window.location.href = 'event_detail.php?id=' + id;
}

// ── Modal ──
function openModal() {
  document.getElementById('modalOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal() {
  document.getElementById('modalOverlay').classList.remove('open');
  document.body.style.overflow = '';
}
document.getElementById('modalOverlay')?.addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeModal();
});

// ── Submit event via AJAX ──
function submitEvent() {
  const form = document.getElementById('eventForm');
  const btn = document.getElementById('submitBtn');
  const formData = new FormData(form);

  btn.disabled = true;
  btn.innerHTML = '<span style="opacity:0.7">Envoi...</span>';

  fetch('create_event.php', { method: 'POST', body: formData })
    .then(res => res.text())
    .then(response => {
      if (response.trim() === 'success') {
        showNotif('✅ Événement créé avec succès !');
        closeModal();
        form.reset();
        setTimeout(() => location.reload(), 1000);
      } else {
        showNotif('❌ Erreur lors de la création.', 'error');
      }
    })
    .catch(() => showNotif('❌ Erreur réseau.', 'error'))
    .finally(() => {
      btn.disabled = false;
      btn.innerHTML = '<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Créer l\'événement';
    });
}

// ── Delete event ──
function deleteEvent(id, btn) {
  if (!confirm('Supprimer cet événement ?')) return;
  fetch('delete_event.php?id=' + id)
    .then(res => res.text())
    .then(response => {
      if (response.trim() === 'success') {
        btn.closest('.card').style.transition = 'opacity 0.3s, transform 0.3s';
        btn.closest('.card').style.opacity = '0';
        btn.closest('.card').style.transform = 'scale(0.95)';
        setTimeout(() => btn.closest('.card').remove(), 300);
        showNotif('🗑️ Événement supprimé.');
      }
    });
}

// ── Filter by date ──
document.getElementById('filterDate')?.addEventListener('change', function() {
  const date = this.value;
  if (!date) return;
  fetch('filter.php?date=' + date)
    .then(res => res.text())
    .then(html => {
      document.getElementById('events').innerHTML = html || '<div class="empty-state" style="grid-column:1/-1"><div class="icon">🔍</div><h3>Aucun résultat</h3><p>Aucun événement pour cette date.</p></div>';
    });
});

// ── Search filter ──
document.getElementById('searchInput')?.addEventListener('input', function() {
  const q = this.value.toLowerCase();
  document.querySelectorAll('#events .card').forEach(card => {
    const title = card.dataset.title || '';
    card.style.display = title.includes(q) ? '' : 'none';
  });
});

// ── Clear filter ──
function clearFilter() {
  document.getElementById('filterDate').value = '';
  document.getElementById('searchInput').value = '';
  document.querySelectorAll('#events .card').forEach(c => c.style.display = '');
  // reload events from server
  fetch('filter.php?date=')
    .then(res => res.text())
    .then(() => location.reload());
}

// ── Notification toast ──
function showNotif(msg, type = 'success') {
  const n = document.createElement('div');
  n.className = 'notif' + (type === 'error' ? ' error' : '');
  n.innerHTML = `<span>${msg}</span>`;
  document.body.appendChild(n);
  setTimeout(() => {
    n.style.transition = 'opacity 0.3s, transform 0.3s';
    n.style.opacity = '0';
    n.style.transform = 'translateX(120%)';
    setTimeout(() => n.remove(), 300);
  }, 3000);
}

// ── Chart.js ──
fetch('data.php')
  .then(res => res.json())
  .then(data => {
    if (!data.length) return;
    const ctx = document.getElementById('chart');
    if (!ctx) return;
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: data.map(d => d.date),
        datasets: [{
          label: 'Événements',
          data: data.map(d => d.total),
          borderColor: '#6366f1',
          backgroundColor: 'rgba(99,102,241,0.1)',
          borderWidth: 2,
          pointBackgroundColor: '#6366f1',
          pointRadius: 4,
          tension: 0.4,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
        },
        scales: {
          x: {
            grid: { color: 'rgba(255,255,255,0.05)' },
            ticks: { color: '#64748b', font: { size: 12 } }
          },
          y: {
            grid: { color: 'rgba(255,255,255,0.05)' },
            ticks: { color: '#64748b', font: { size: 12 }, stepSize: 1 },
            beginAtZero: true
          }
        }
      }
    });
  })
  .catch(() => {});