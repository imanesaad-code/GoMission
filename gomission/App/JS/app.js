const GM = (() => {
  const ROLE_LABEL = { admin:'Administrateur', directeur:'Directeur', sousdirecteur:'Sous-Directeur', employe:'Employé' };
  const HOME = { admin:'administration.html', directeur:'dashboard.html', sousdirecteur:'sous-directeur.html', employe:'employe.html' };
  const MENUS = {
    admin: [
      { label:'Administration', href:'administration.html' },
      { label:'Utilisateurs',   href:'utilisateurs.html' },
      { label:'Services',       href:'services.html' },
      { label:'Groupes',        href:'groupes.html' },
      { label:'Tableau de bord',href:'dashboard.html' },
      { label:'Paramètres',     href:'parametres.html' }
    ],
    directeur: [
      { label:'Tableau de bord',href:'dashboard.html' },
      { label:'Validation OM',  href:'directeur.html' },
      { label:'Réunions',       href:'rejoindre-reunion.html' },
      { label:'Calendrier',     href:'calendrier.html' }
    ],
    sousdirecteur: [
      { label:'Espace',         href:'sous-directeur.html' },
      { label:'Ordres de mission', href:'om.html' },
      { label:'Réunions',       href:'planification-reunion.html' },
      { label:'Calendrier',     href:'calendrier.html' }
    ],
    employe: [
      { label:'Mon espace',     href:'employe.html' },
      { label:'Réunions',       href:'rejoindre-reunion.html' },
      { label:'Calendrier',     href:'calendrier.html' }
    ]
  };

  let _user = null, _csrf = '', _settings = null;

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fullName = u => u ? (u.prenom + (u.nom ? ' ' + u.nom : '')) : '—';
  const fmtDate = iso => { if (!iso) return '—'; const [y,m,d] = String(iso).slice(0,10).split('-'); return d ? `${d}/${m}/${y}` : iso; };
  const fmtMoney = n => (Number(n)||0).toLocaleString('fr-FR') + ' DA';
  const daysBetween = (d1, d2) => Math.max(1, Math.round((new Date(d2) - new Date(d1)) / 86400000) + 1);

  async function req(url, opts = {}) {
    const headers = Object.assign({}, opts.headers || {});
    const isForm = opts.body instanceof FormData;
    if (!isForm && opts.body !== undefined && !headers['Content-Type']) {
      headers['Content-Type'] = 'application/json';
    }
    if ((opts.method || 'GET').toUpperCase() !== 'GET' && _csrf) {
      headers['X-CSRF-Token'] = _csrf;
    }
    const r = await fetch(url, Object.assign({ credentials: 'same-origin' }, opts, { headers }));
    const data = await r.json().catch(() => ({}));
    if (!r.ok) {
      if (r.status === 401 && !url.endsWith('/login.php') && !url.endsWith('/me.php')) {
        location.href = 'connexion.html';
      }
      if (r.status === 403 && data.code === 'PWD_CHANGE_REQUIRED' && !location.pathname.endsWith('changer-mot-de-passe.html')) {
        location.href = 'changer-mot-de-passe.html';
      }
      throw new Error(data.error || ('Erreur serveur (' + r.status + ')'));
    }
    return data;
  }

  const get  = url => req(url);
  const post = (url, body) => req(url, { method: 'POST', body: body instanceof FormData ? body : JSON.stringify(body) });

  function applySettings(s) {
    if (!s) return;
    _settings = s;
    const r = document.documentElement.style;
    if (s.primary) r.setProperty('--primary', s.primary);
    if (s.dark)    r.setProperty('--dark', s.dark);
    if (s.bg)      r.setProperty('--bg', s.bg);
    if (s.favicon) {
      let l = document.querySelector('link[rel="icon"]');
      if (!l) { l = document.createElement('link'); l.rel = 'icon'; document.head.appendChild(l); }
      l.href = s.favicon;
    }
    document.querySelectorAll('.brand-logo').forEach(img => { if (s.logo) img.src = s.logo; });
  }

  async function loadSettings() {
    try { const r = await get('../PHP/api/settings.php'); applySettings(r.settings); return r.settings; }
    catch { return {}; }
  }

  function toast(msg, type = 'info') {
    let z = document.querySelector('.toast-zone');
    if (!z) { z = document.createElement('div'); z.className = 'toast-zone'; document.body.appendChild(z); }
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.textContent = msg;
    z.appendChild(el);
    setTimeout(() => el.remove(), 4000);
  }

  async function login(email, password, remember = false) {
    const r = await post('../PHP/login.php', { email, password, remember });
    _user = r.user; _csrf = r.csrf || '';
    return r;
  }

  async function logout() {
    try { await post('../PHP/logout.php', {}); } catch {}
    _user = null; _csrf = '';
    location.href = 'connexion.html';
  }

  async function guard(roles, allowPwdChange = false) {
    await loadSettings();
    try {
      const r = await get('../PHP/me.php');
      _user = r.user; _csrf = r.csrf || '';
    } catch {
      location.href = 'connexion.html';
      return null;
    }
    if (_user.mustChangePassword && !allowPwdChange) {
      location.href = 'changer-mot-de-passe.html';
      return null;
    }
    if (roles && !roles.includes(_user.role)) {
      toast('Accès non autorisé pour votre rôle.', 'err');
      setTimeout(() => location.href = HOME[_user.role], 700);
      return null;
    }
    await renderHeader();
    return _user;
  }

  function renderBadges() {
    return {
      non_traite: '<span class="badge b-warn">Non traité</span>',
      signe:      '<span class="badge b-ok">Signé</span>',
      rejete:     '<span class="badge b-err">Rejeté</span>',
      annule:     '<span class="badge b-muted">Annulé</span>'
    };
  }
  function statusBadge(m) {
    if (m.cloturee) return '<span class="badge b-info">Clôturé</span>';
    return renderBadges()[m.statut] || esc(m.statut);
  }

  async function renderHeader() {
    const host = document.getElementById('app-header');
    if (!host || !_user) return;
    const cur = location.pathname.split('/').pop();
    const links = (MENUS[_user.role] || []).map(i =>
      `<a href="${i.href}" class="${cur === i.href ? 'active' : ''}">${esc(i.label)}</a>`).join('');

    let notifs = [];
    try { notifs = (await get('../PHP/api/notifications.php')).notifications || []; } catch {}
    const unread = notifs.filter(n => !n.lu).length;
    const logo = (_settings && _settings.logo) ? _settings.logo : '../image/logo-gomission.png';
    const org  = (_settings && _settings.orgName) ? _settings.orgName : 'GoMission';

    host.className = 'app-header';
    host.innerHTML = `
      <a class="brand" href="${HOME[_user.role]}"><img class="brand-logo" src="${logo}" alt="${esc(org)}"><span>${esc(org)}</span></a>
      <nav class="nav-links">${links}</nav>
      <div class="header-right">
        <div class="notif-wrap">
          <button type="button" class="icon-btn" id="gm-notif-btn" aria-label="Notifications">🔔${unread ? `<span class="notif-dot">${unread}</span>` : ''}</button>
          <div class="notif-panel" id="gm-notif-panel">
            <div class="notif-head"><span>Notifications</span><button type="button" class="btn btn-sm btn-ghost" id="gm-notif-read">Tout lire</button></div>
            <div class="notif-list">${notifs.length ? notifs.map(n => `
              <div class="notif-item ${n.lu ? '' : 'unread'}" data-nid="${n.id}" data-href="${esc(n.lien)}">
                ${esc(n.texte)}<small>${esc(String(n.at||'').slice(0,16))}</small>
              </div>`).join('') : '<div class="empty">Aucune notification</div>'}</div>
          </div>
        </div>
        <div class="user-pill"><strong>${esc(fullName(_user))}</strong> · ${esc(ROLE_LABEL[_user.role] || _user.role)}</div>
        <a class="btn btn-sm btn-ghost" id="gm-pwd" href="changer-mot-de-passe.html" title="Changer mon mot de passe">Mot de passe</a>
        <button type="button" class="btn btn-sm btn-outline" id="gm-logout">Déconnexion</button>
      </div>`;

    document.getElementById('gm-logout').onclick = logout;
    const btn = document.getElementById('gm-notif-btn'), panel = document.getElementById('gm-notif-panel');
    btn.onclick = e => { e.stopPropagation(); panel.classList.toggle('open'); };
    if (!window.__gmNotifClose) { window.__gmNotifClose = true; document.addEventListener('click', () => { const p = document.getElementById('gm-notif-panel'); if (p) p.classList.remove('open'); }); }
    panel.onclick = e => e.stopPropagation();
    document.getElementById('gm-notif-read').onclick = async () => {
      await post('../PHP/api/notifications.php', { action: 'read_all' });
      renderHeader();
    };
    panel.querySelectorAll('.notif-item').forEach(el => {
      el.onclick = async () => {
        await post('../PHP/api/notifications.php', { action: 'read', id: Number(el.dataset.nid) });
        if (el.dataset.href) location.href = el.dataset.href; else renderHeader();
      };
    });
  }

  function exportCSV(filename, rows) {
    const csv = rows.map(r => r.map(c => `"${String(c ?? '').replace(/"/g, '""')}"`).join(';')).join('\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' }));
    a.download = filename; a.click();
  }

  function showErrors(boxId, errs) {
    const b = document.getElementById(boxId);
    if (!b) return;
    if (!errs || !errs.length) { b.style.display = 'none'; b.innerHTML = ''; return; }
    b.style.display = 'block';
    b.innerHTML = (Array.isArray(errs) ? errs : [errs]).map(e => `• ${esc(e)}`).join('<br>');
  }

  return {
    ROLE_LABEL, HOME, esc, fullName, fmtDate, fmtMoney, daysBetween,
    get, post, login, logout, guard, loadSettings, applySettings,
    getSettings: () => _settings || {},
    toast, statusBadge, exportCSV, showErrors,
    me: () => _user,
    // API raccourcis
    missions: {
      list:     (statut='') => get('../PHP/api/missions.php' + (statut ? '?statut='+encodeURIComponent(statut) : '')).then(r => r.missions),
      get:      id          => get('../PHP/api/missions.php?id=' + encodeURIComponent(id)).then(r => r.mission),
      create:   d           => post('../PHP/api/missions.php', Object.assign({ action:'create' }, d)),
      update:   d           => post('../PHP/api/missions.php', Object.assign({ action:'update' }, d)),
      approve:  id          => post('../PHP/api/missions.php', { action:'approve', id }),
      reject:   (id, motif) => post('../PHP/api/missions.php', { action:'reject', id, motif }),
      cancel:   id          => post('../PHP/api/missions.php', { action:'cancel', id }),
      conflicts:d           => post('../PHP/api/missions.php', Object.assign({ action:'check_conflicts' }, d)).then(r => r.conflicts),
      close:    formData    => post('../PHP/api/missions.php', formData)
    },
    meetings: {
      list:     (all=false) => get('../PHP/api/meetings.php' + (all ? '?scope=all' : '')).then(r => r.meetings),
      create:   d           => post('../PHP/api/meetings.php', Object.assign({ action:'create' }, d)),
      conflicts:d           => post('../PHP/api/meetings.php', Object.assign({ action:'check_conflicts' }, d)).then(r => r.conflicts),
      attend:   (id, mode)  => post('../PHP/api/meetings.php', { action:'attendance', id, mode }),
      report:   (id, pv)    => post('../PHP/api/meetings.php', { action:'report', id, pv }),
      cancel:   id          => post('../PHP/api/meetings.php', { action:'cancel', id })
    },
    users: {
      list:   () => get('../PHP/api/users.php').then(r => r.users),
      save:   d  => post('../PHP/api/users.php', d),
      status: (id, statut) => post('../PHP/api/users.php', { action:'status', id, statut }),
      remove: id => post('../PHP/api/users.php', { action:'delete', id }),
      resetPassword: id => post('../PHP/api/users.php', { action:'reset_password', id })
    },
    services: {
      list:   () => get('../PHP/api/services.php').then(r => r.services),
      save:   d  => post('../PHP/api/services.php', d),
      remove: code => post('../PHP/api/services.php', { action:'delete', code })
    },
    groups: {
      list:   () => get('../PHP/api/groups.php').then(r => r.groups),
      save:   d  => post('../PHP/api/groups.php', d),
      remove: id => post('../PHP/api/groups.php', { action:'delete', id })
    },
    settings: {
      save: d => post('../PHP/api/settings.php', d)
    },
    dashboard: (period, service) => get(`../PHP/api/dashboard.php?period=${encodeURIComponent(period)}&service=${encodeURIComponent(service)}`),
    audit:     () => get('../PHP/api/audit.php').then(r => r.logs)
  };
})();
