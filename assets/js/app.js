document.addEventListener('DOMContentLoaded', function () {
    let currentUser = null;
    let hrCompetencies = [];
    let hrDepartments = [];
    let hrPositions = [];
    let hrEmployees = [];
    let hrCourses = [];

    let editingCompId = 0;
    let editingDeptId = 0;
    let editingPosId = 0;
    let editingEmpId = 0;
    let editingCourseId = 0;
    let qSeq = 0;
    let lastGeneratedCredentials = '';
    let activeQuizAssignmentId = 0;

    const LEVEL_MAP = { 1: 'Начальный', 2: 'Средний', 3: 'Высокий' };
    const STATUS_MAP = {
        assigned:    { label: 'Назначен',  cls: 'badge-neutral' },
        in_progress: { label: 'В процессе', cls: 'badge-warning' },
        passed:      { label: 'Пройден',   cls: 'badge-match' },
        failed:      { label: 'Не сдан',   cls: 'badge-gap-crit' }
    };

    const LEGAL_DOCS = {
        agreement: {
            title: 'Пользовательское соглашение',
            url: 'legal/agreement.html'
        },
        privacy: {
            title: 'Политика конфиденциальности',
            url: 'legal/privacy.html'
        },
        consent: {
            title: 'Согласие на обработку персональных данных',
            url: 'legal/consent.html'
        }
    };

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function api(url, method = 'GET', body = null) {
        const opts = { method, headers: {} };
        if (body !== null) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        const res = await fetch(url, opts);
        const data = await res.json().catch(() => ({ ok: false, error: 'Некорректный ответ сервера' }));
        if (!res.ok || !data.ok) {
            throw new Error(data.error || 'Ошибка запроса');
        }
        return data;
    }

    function showFormError(id, msg) {
        const el = document.getElementById(id);
        el.textContent = msg;
        el.classList.toggle('visible', Boolean(msg));
    }

    function closeMobileSidebar() {
        document.getElementById('appSidebar').classList.remove('mobile-open');
        document.getElementById('sidebarBackdrop').classList.remove('open');
    }

    const TOP_LEVEL_VIEWS = {
        hr: ['hr-matrix', 'hr-courses', 'hr-assign', 'hr-employees', 'hr-structure', 'hr-competencies', 'hr-profile'],
        employee: ['emp-learning', 'emp-skills', 'emp-profile'],
        admin: ['adm-stats', 'adm-orgs', 'adm-users', 'adm-audit']
    };

    function openView(viewId) {
        closeMobileSidebar();
        document.querySelectorAll('.view-section').forEach(v => v.classList.remove('active'));
        const target = document.getElementById(viewId);
        if (target) target.classList.add('active');
        document.querySelectorAll('.nav-btn').forEach(b => b.classList.toggle('active', b.dataset.view === viewId));
        if (currentUser && TOP_LEVEL_VIEWS[currentUser.role] && TOP_LEVEL_VIEWS[currentUser.role].includes(viewId)) {
            sessionStorage.setItem('plusnavyk_view_' + currentUser.role, viewId);
        }
        loadViewData(viewId);
    }

    function showPublic() {
        currentUser = null;
        closeMobileSidebar();
        document.getElementById('btnMobileMenu').classList.remove('visible-mobile');
        document.getElementById('workspaceView').classList.remove('active');
        document.getElementById('headerAuthControls').style.display = 'none';
        document.getElementById('headerGuestControls').style.display = 'flex';
        document.getElementById('publicView').style.display = 'grid';
    }

    function enterWorkspace(user) {
        currentUser = user;
        document.getElementById('publicView').style.display = 'none';
        document.getElementById('headerGuestControls').style.display = 'none';
        document.getElementById('headerAuthControls').style.display = 'flex';
        document.getElementById('btnMobileMenu').classList.add('visible-mobile');
        document.getElementById('workspaceView').classList.add('active');

        document.getElementById('nav-hr').style.display = user.role === 'hr' ? 'block' : 'none';
        document.getElementById('nav-employee').style.display = user.role === 'employee' ? 'block' : 'none';
        document.getElementById('nav-admin').style.display = user.role === 'admin' ? 'block' : 'none';
        document.getElementById('sidebarOrgBanner').style.display = user.role === 'admin' ? 'none' : 'block';

        document.getElementById('hdrUserFio').textContent = user.fio;
        if (user.org_name) {
            document.getElementById('sidebarOrgName').textContent = user.org_name;
        }

        const savedView = sessionStorage.getItem('plusnavyk_view_' + user.role);
        const allowedViews = TOP_LEVEL_VIEWS[user.role] || [];

        if (user.role === 'hr') {
            document.getElementById('hdrUserMeta').textContent = 'HR-специалист';
            document.getElementById('profOrgName').value = user.org_name || '';
            document.getElementById('profOrgDesc').value = user.org_desc || '';
            document.getElementById('profHrFio').value = user.fio || '';
            document.getElementById('profHrLogin').value = user.login || '';
            document.getElementById('profHrEmail').value = user.email || '';
            openView(allowedViews.includes(savedView) ? savedView : 'hr-matrix');
        } else if (user.role === 'employee') {
            document.getElementById('hdrUserMeta').textContent = 'Сотрудник' + (user.pos_name ? ' • ' + user.pos_name : '');
            document.getElementById('empProfFio').value = user.fio || '';
            document.getElementById('empProfLogin').value = user.login || '';
            document.getElementById('empProfEmail').value = user.email || '';
            openView(allowedViews.includes(savedView) ? savedView : 'emp-learning');
            if (!user.consent_given) {
                document.getElementById('firstLoginConsentCheck').checked = false;
                document.getElementById('btnFirstLoginConfirm').disabled = true;
                document.getElementById('firstLoginConsentModal').classList.add('open');
            }
        } else {
            document.getElementById('hdrUserMeta').textContent = 'Администратор платформы';
            openView(allowedViews.includes(savedView) ? savedView : 'adm-stats');
        }
    }

    async function loadViewData(viewId) {
        try {
            if (viewId === 'hr-matrix') await loadHrMatrix();
            else if (viewId === 'hr-courses') { await loadHrCompetencies(); await loadHrCourses(); }
            else if (viewId === 'hr-assign') { await loadHrEmployees(); await loadHrCourses(); await loadHrAssignments(); }
            else if (viewId === 'hr-employees') { await loadHrStructure(); await loadHrEmployees(); }
            else if (viewId === 'hr-structure') { await loadHrCompetencies(); await loadHrStructure(); }
            else if (viewId === 'hr-competencies') await loadHrCompetencies();
            else if (viewId === 'emp-learning') await loadEmpLearning();
            else if (viewId === 'emp-skills') await loadEmpSkills();
            else if (viewId === 'adm-stats') await loadAdminStats();
            else if (viewId === 'adm-orgs') await loadAdminOrgs();
            else if (viewId === 'adm-users') await loadAdminUsers();
            else if (viewId === 'adm-audit') await loadAdminAudit();
        } catch (err) {
            alert(err.message);
        }
    }

    // ==================== АВТОРИЗАЦИЯ И РЕГИСТРАЦИЯ ====================
    document.querySelectorAll('.auth-tab').forEach(tabBtn => {
        tabBtn.addEventListener('click', () => {
            document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.auth-pane').forEach(p => p.classList.remove('active'));
            tabBtn.classList.add('active');
            document.getElementById('tab-' + tabBtn.dataset.authTab).classList.add('active');
        });
    });

    document.getElementById('tab-login').addEventListener('submit', async (e) => {
        e.preventDefault();
        showFormError('loginError', '');
        try {
            const res = await api('api/auth.php?action=login', 'POST', {
                login: document.getElementById('loginUsernameInput').value.trim(),
                password: document.getElementById('loginPasswordInput').value
            });
            document.getElementById('loginPasswordInput').value = '';
            enterWorkspace(res.user);
        } catch (err) {
            showFormError('loginError', err.message);
        }
    });

    const regConsentEl = document.getElementById('regConsentCheck');
    regConsentEl.addEventListener('invalid', function () {
        this.setCustomValidity('Необходимо дать согласие на обработку персональных данных');
    });
    regConsentEl.addEventListener('change', function () {
        this.setCustomValidity('');
    });

    document.getElementById('tab-register').addEventListener('submit', async (e) => {
        e.preventDefault();
        showFormError('registerError', '');
        try {
            const res = await api('api/auth.php?action=register', 'POST', {
                org_name: document.getElementById('regOrgTitle').value.trim(),
                org_desc: document.getElementById('regOrgDesc').value.trim(),
                fio: document.getElementById('regHrFio').value.trim(),
                login: document.getElementById('regHrLogin').value.trim(),
                email: document.getElementById('regHrEmail').value.trim(),
                password: document.getElementById('regHrPass').value,
                password_confirm: document.getElementById('regHrPassConfirm').value,
                consent: document.getElementById('regConsentCheck').checked
            });
            document.getElementById('tab-register').reset();
            enterWorkspace(res.user);
        } catch (err) {
            showFormError('registerError', err.message);
        }
    });

    async function doLogout() {
        if (currentUser) {
            sessionStorage.removeItem('plusnavyk_view_' + currentUser.role);
        }
        await api('api/auth.php?action=logout', 'POST').catch(() => {});
        showPublic();
    }

    document.getElementById('btnLogout').addEventListener('click', doLogout);
    document.getElementById('brandLogoBtn').addEventListener('click', () => {
        if (!currentUser) return;
        if (currentUser.role === 'hr') openView('hr-matrix');
        else if (currentUser.role === 'employee') openView('emp-learning');
        else openView('adm-stats');
    });

    // Согласие при первом входе сотрудника
    document.getElementById('firstLoginConsentCheck').addEventListener('change', function () {
        document.getElementById('btnFirstLoginConfirm').disabled = !this.checked;
    });
    document.getElementById('btnFirstLoginConfirm').addEventListener('click', async () => {
        try {
            await api('api/auth.php?action=accept_consent', 'POST');
            if (currentUser) currentUser.consent_given = true;
            document.getElementById('firstLoginConsentModal').classList.remove('open');
        } catch (err) {
            alert(err.message);
        }
    });
    document.getElementById('btnFirstLoginCancel').addEventListener('click', async () => {
        document.getElementById('firstLoginConsentModal').classList.remove('open');
        await doLogout();
    });

    // Навигация
    document.getElementById('btnMobileMenu').addEventListener('click', () => {
        document.getElementById('appSidebar').classList.toggle('mobile-open');
        document.getElementById('sidebarBackdrop').classList.toggle('open');
    });
    document.getElementById('sidebarBackdrop').addEventListener('click', closeMobileSidebar);

    document.querySelectorAll('.nav-btn').forEach(btn => {
        btn.addEventListener('click', () => openView(btn.dataset.view));
    });
    document.querySelectorAll('[data-goto]').forEach(btn => {
        btn.addEventListener('click', () => openView(btn.dataset.goto));
    });

    // Правовые документы
    document.body.addEventListener('click', async (e) => {
        if (e.target.classList.contains('legal-trigger')) {
            e.preventDefault();
            const doc = LEGAL_DOCS[e.target.dataset.legal];
            if (doc) {
                document.getElementById('legalModalTitle').textContent = doc.title;
                document.getElementById('legalModalBody').innerHTML = '<p>Загрузка...</p>';
                document.getElementById('legalModal').classList.add('open');
                try {
                    const resp = await fetch(doc.url);
                    if (!resp.ok) throw new Error('Не удалось загрузить документ');
                    document.getElementById('legalModalBody').innerHTML = await resp.text();
                } catch (err) {
                    document.getElementById('legalModalBody').textContent = err.message;
                }
            }
        } else if (e.target.classList.contains('btn-close-legal') || e.target.id === 'legalModal') {
            document.getElementById('legalModal').classList.remove('open');
        }
    });

    // ==================== HR: МАТРИЦА КОМПЕТЕНЦИЙ ====================
    async function loadHrMatrix() {
        const res = await api('api/hr_matrix.php');
        const head = document.getElementById('matrixHead');
        const body = document.getElementById('matrixBody');

        let hHtml = '<tr><th class="sticky-col">ФИО сотрудника</th><th>Отдел и должность</th>';
        res.competencies.forEach(c => { hHtml += `<th class="comp-col">${esc(c.name)}</th>`; });
        hHtml += '</tr>';
        head.innerHTML = hHtml;

        if (!res.employees.length) {
            body.innerHTML = `<tr><td colspan="${res.competencies.length + 2}" class="empty-cell">Сотрудники пока не добавлены</td></tr>`;
            return;
        }

        let bHtml = '';
        res.employees.forEach(emp => {
            bHtml += `<tr><td class="sticky-col"><strong>${esc(emp.fio)}</strong></td><td>${esc(emp.department)} • ${esc(emp.position)}</td>`;
            res.competencies.forEach(c => {
                const cell = emp.cells[c.id] || { fact: 0, req: 0 };
                if (cell.req === 0 && cell.fact === 0) {
                    bHtml += '<td><span class="not-required">Не требуется</span></td>';
                } else if (cell.req === 0 && cell.fact > 0) {
                    bHtml += `<td><div class="skill-cell"><span class="badge badge-extra">${LEVEL_MAP[cell.fact]}</span><span class="req-caption">Не требуется</span></div></td>`;
                } else {
                    let cls = 'badge-match';
                    let text = LEVEL_MAP[cell.fact] || 'Не подтверждён';
                    if (cell.fact === 0) cls = 'badge-gap-crit';
                    else if (cell.fact < cell.req) cls = 'badge-gap-warn';
                    bHtml += `<td><div class="skill-cell"><span class="badge ${cls}">${text}</span><span class="req-caption">Требуется: <strong>${LEVEL_MAP[cell.req]}</strong></span></div></td>`;
                }
            });
            bHtml += '</tr>';
        });
        body.innerHTML = bHtml;
    }

    // ==================== HR: КАТАЛОГ КОМПЕТЕНЦИЙ ====================
    async function loadHrCompetencies() {
        const res = await api('api/hr_competencies.php');
        hrCompetencies = res.items;

        const tbody = document.getElementById('compTableBody');
        if (!hrCompetencies.length) {
            tbody.innerHTML = '<tr><td colspan="3" class="empty-cell">Компетенции пока не добавлены</td></tr>';
        } else {
            tbody.innerHTML = hrCompetencies.map(c => `
                <tr>
                    <td><strong>${esc(c.наименование)}</strong></td>
                    <td>${esc(c.описание || '—')}</td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-outline btn-sm btn-edit-comp" data-id="${c.id_компетенции}">Изменить</button>
                        <button type="button" class="btn btn-danger-outline btn-sm btn-del-comp" data-id="${c.id_компетенции}">Удалить</button>
                    </td>
                </tr>
            `).join('');
        }

        // Обновляем селект компетенций в форме курса
        const ceComp = document.getElementById('ceComp');
        const prevVal = ceComp.value;
        ceComp.innerHTML = hrCompetencies.length
            ? hrCompetencies.map(c => `<option value="${c.id_компетенции}">${esc(c.наименование)}</option>`).join('')
            : '<option value="">Сначала добавьте компетенции</option>';
        if (prevVal) ceComp.value = prevVal;
    }

    function resetCompForm() {
        editingCompId = 0;
        document.getElementById('compFormTitle').textContent = 'Добавление новой компетенции';
        document.getElementById('compSubmitBtn').textContent = 'Добавить';
        document.getElementById('compTitleInput').value = '';
        document.getElementById('compDescInput').value = '';
        document.getElementById('compCancelBtn').style.display = 'none';
    }

    document.getElementById('compCancelBtn').addEventListener('click', resetCompForm);
    document.getElementById('compSubmitBtn').addEventListener('click', async () => {
        try {
            await api('api/hr_competencies.php', 'POST', {
                id: editingCompId,
                name: document.getElementById('compTitleInput').value.trim(),
                description: document.getElementById('compDescInput').value.trim()
            });
            resetCompForm();
            await loadHrCompetencies();
        } catch (err) { alert(err.message); }
    });

    document.getElementById('compTableBody').addEventListener('click', async (e) => {
        const id = Number(e.target.dataset.id || 0);
        if (e.target.classList.contains('btn-edit-comp')) {
            const item = hrCompetencies.find(x => Number(x.id_компетенции) === id);
            if (!item) return;
            editingCompId = id;
            document.getElementById('compFormTitle').textContent = 'Редактирование компетенции';
            document.getElementById('compSubmitBtn').textContent = 'Сохранить изменения';
            document.getElementById('compTitleInput').value = item.наименование;
            document.getElementById('compDescInput').value = item.описание || '';
            document.getElementById('compCancelBtn').style.display = 'inline-flex';
        } else if (e.target.classList.contains('btn-del-comp')) {
            if (!confirm('Удалить компетенцию?')) return;
            try {
                await api('api/hr_competencies.php?id=' + id, 'DELETE');
                await loadHrCompetencies();
            } catch (err) { alert(err.message); }
        }
    });

    // ==================== HR: ОТДЕЛЫ И ДОЛЖНОСТИ ====================
    function buildCompOptionsHtml(selectedId = '') {
        if (!hrCompetencies.length) return '<option value="">Нет компетенций</option>';
        return hrCompetencies.map(c =>
            `<option value="${c.id_компетенции}" ${String(c.id_компетенции) === String(selectedId) ? 'selected' : ''}>${esc(c.наименование)}</option>`
        ).join('');
    }

    function addPosReqRow(compId = '', levelVal = 2) {
        const container = document.getElementById('posReqContainer');
        const div = document.createElement('div');
        div.className = 'req-row-edit';
        div.innerHTML = `
            <select class="form-control req-comp-select">${buildCompOptionsHtml(compId)}</select>
            <select class="form-control req-level-select">
                <option value="1" ${Number(levelVal) === 1 ? 'selected' : ''}>Начальный</option>
                <option value="2" ${Number(levelVal) === 2 ? 'selected' : ''}>Средний</option>
                <option value="3" ${Number(levelVal) === 3 ? 'selected' : ''}>Высокий</option>
            </select>
            <button type="button" class="btn btn-danger-outline btn-sm btn-remove-req">Удалить</button>
        `;
        container.appendChild(div);
    }

    async function loadHrStructure() {
        const res = await api('api/hr_structure.php');
        hrDepartments = res.departments;
        hrPositions = res.positions;

        const dBody = document.getElementById('deptTableBody');
        dBody.innerHTML = hrDepartments.length
            ? hrDepartments.map(d => `
                <tr>
                    <td><strong>${esc(d.name)}</strong></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-outline btn-sm btn-edit-dept" data-id="${d.id}">Изменить</button>
                        <button type="button" class="btn btn-danger-outline btn-sm btn-del-dept" data-id="${d.id}">Удалить</button>
                    </td>
                </tr>`).join('')
            : '<tr><td colspan="2" class="empty-cell">Отделы пока не добавлены</td></tr>';

        const pBody = document.getElementById('posTableBody');
        pBody.innerHTML = hrPositions.length
            ? hrPositions.map(p => {
                const chips = p.requirements.length
                    ? '<div class="req-chip-list">' + p.requirements.map(r => `<span class="req-chip">${esc(r.competency)}: <strong>${LEVEL_MAP[r.level]}</strong></span>`).join('') + '</div>'
                    : '<span class="not-required">Требования не заданы</span>';
                return `
                    <tr>
                        <td><strong>${esc(p.name)}</strong></td>
                        <td>${esc(p.department || '—')}</td>
                        <td>${chips}</td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="btn btn-outline btn-sm btn-edit-pos" data-id="${p.id}">Изменить</button>
                            <button type="button" class="btn btn-danger-outline btn-sm btn-del-pos" data-id="${p.id}">Удалить</button>
                        </td>
                    </tr>`;
            }).join('')
            : '<tr><td colspan="4" class="empty-cell">Должности пока не добавлены</td></tr>';

        // Обновляем выпадающие списки отделов и зависимый список должностей сотрудника
        const deptOptions = '<option value="">— Выберите отдел —</option>' + hrDepartments.map(d => `<option value="${d.id}">${esc(d.name)}</option>`).join('');
        document.getElementById('posDeptSelect').innerHTML = deptOptions;
        document.getElementById('empDeptSelect').innerHTML = deptOptions;
        updateEmpPositionsByDept();

        if (!editingPosId && document.getElementById('posReqContainer').children.length === 0 && hrCompetencies.length) {
            addPosReqRow('', 2);
        }
    }

    function resetDeptForm() {
        editingDeptId = 0;
        document.getElementById('deptBlockHeading').textContent = 'Отделы';
        document.getElementById('deptNameInput').value = '';
        document.getElementById('deptSubmitBtn').textContent = 'Добавить';
        document.getElementById('deptCancelBtn').style.display = 'none';
    }
    document.getElementById('deptCancelBtn').addEventListener('click', resetDeptForm);
    document.getElementById('deptSubmitBtn').addEventListener('click', async () => {
        try {
            await api('api/hr_structure.php?type=department', 'POST', {
                id: editingDeptId,
                name: document.getElementById('deptNameInput').value.trim()
            });
            resetDeptForm();
            await loadHrStructure();
        } catch (err) { alert(err.message); }
    });
    document.getElementById('deptTableBody').addEventListener('click', async (e) => {
        const id = Number(e.target.dataset.id || 0);
        if (e.target.classList.contains('btn-edit-dept')) {
            const d = hrDepartments.find(x => x.id === id);
            if (!d) return;
            editingDeptId = id;
            document.getElementById('deptBlockHeading').textContent = 'Редактирование отдела';
            document.getElementById('deptNameInput').value = d.name;
            document.getElementById('deptSubmitBtn').textContent = 'Сохранить';
            document.getElementById('deptCancelBtn').style.display = 'inline-flex';
        } else if (e.target.classList.contains('btn-del-dept')) {
            if (!confirm('Удалить отдел? У сотрудников отдела поле отдела будет очищено.')) return;
            try {
                await api('api/hr_structure.php?type=department&id=' + id, 'DELETE');
                await loadHrStructure();
            } catch (err) { alert(err.message); }
        }
    });

    document.getElementById('btnAddPosReq').addEventListener('click', () => addPosReqRow('', 2));
    document.getElementById('posReqContainer').addEventListener('click', (e) => {
        if (e.target.classList.contains('btn-remove-req')) e.target.closest('.req-row-edit').remove();
    });

    function resetPosForm() {
        editingPosId = 0;
        document.getElementById('posFormTitle').textContent = 'Создание новой должности';
        document.getElementById('posSubmitBtn').textContent = 'Добавить должность';
        document.getElementById('posNameInput').value = '';
        document.getElementById('posDeptSelect').value = '';
        document.getElementById('posCancelBtn').style.display = 'none';
        document.getElementById('posReqContainer').innerHTML = '';
        if (hrCompetencies.length) addPosReqRow('', 2);
    }
    document.getElementById('posCancelBtn').addEventListener('click', resetPosForm);
    document.getElementById('posSubmitBtn').addEventListener('click', async () => {
        const reqs = [];
        document.querySelectorAll('#posReqContainer .req-row-edit').forEach(row => {
            const cid = Number(row.querySelector('.req-comp-select').value);
            const lvl = Number(row.querySelector('.req-level-select').value);
            if (cid > 0) reqs.push({ competency_id: cid, level: lvl });
        });
        try {
            await api('api/hr_structure.php?type=position', 'POST', {
                id: editingPosId,
                name: document.getElementById('posNameInput').value.trim(),
                department_id: document.getElementById('posDeptSelect').value || null,
                requirements: reqs
            });
            resetPosForm();
            await loadHrStructure();
        } catch (err) { alert(err.message); }
    });
    document.getElementById('posTableBody').addEventListener('click', async (e) => {
        const id = Number(e.target.dataset.id || 0);
        if (e.target.classList.contains('btn-edit-pos')) {
            const p = hrPositions.find(x => x.id === id);
            if (!p) return;
            editingPosId = id;
            document.getElementById('posFormTitle').textContent = 'Редактирование должности';
            document.getElementById('posSubmitBtn').textContent = 'Сохранить изменения';
            document.getElementById('posNameInput').value = p.name;
            document.getElementById('posDeptSelect').value = p.department_id || '';
            document.getElementById('posCancelBtn').style.display = 'inline-flex';
            const container = document.getElementById('posReqContainer');
            container.innerHTML = '';
            p.requirements.forEach(r => addPosReqRow(r.competency_id, r.level));
        } else if (e.target.classList.contains('btn-del-pos')) {
            if (!confirm('Удалить должность? У сотрудников с этой должностью поле должности будет очищено.')) return;
            try {
                await api('api/hr_structure.php?type=position&id=' + id, 'DELETE');
                await loadHrStructure();
            } catch (err) { alert(err.message); }
        }
    });

    // ==================== HR: СОТРУДНИКИ ====================
    function showTempPasswordBanner(prefix, login, password) {
        lastGeneratedCredentials = 'Логин: ' + login + '\nПароль: ' + password;
        document.getElementById('tempPassText').innerHTML =
            prefix + '. Логин: <strong>' + esc(login) + '</strong> | Временный пароль: <span class="temp-pass-code">' + esc(password) + '</span> ' +
            '<span style="color:var(--text-secondary); font-size:12px;">(передайте эти данные сотруднику, пароль отображается один раз)</span>';
        document.getElementById('tempPassBanner').classList.add('visible');
    }

    document.getElementById('btnCopyTempPass').addEventListener('click', () => {
        if (navigator.clipboard && lastGeneratedCredentials) {
            navigator.clipboard.writeText(lastGeneratedCredentials);
            alert('Логин и пароль скопированы в буфер обмена');
        }
    });
    document.getElementById('btnHideTempPass').addEventListener('click', () => {
        document.getElementById('tempPassBanner').classList.remove('visible');
    });

    async function loadHrEmployees() {
        const res = await api('api/hr_employees.php');
        hrEmployees = res.items;

        const tbody = document.getElementById('empTableBody');
        tbody.innerHTML = hrEmployees.length
            ? hrEmployees.map(e => `
                <tr>
                    <td><strong>${esc(e.фио)}</strong></td>
                    <td>${esc(e.логин)}</td>
                    <td>${esc(e.email)}</td>
                    <td>${esc(e.отдел || '—')}</td>
                    <td>${esc(e.должность || '—')}</td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-outline btn-sm btn-edit-emp" data-id="${e.id_пользователя}">Изменить</button>
                        <button type="button" class="btn btn-outline btn-sm btn-reset-emp-pwd" data-id="${e.id_пользователя}">Сбросить пароль</button>
                        <button type="button" class="btn btn-danger-outline btn-sm btn-del-emp" data-id="${e.id_пользователя}">Удалить</button>
                    </td>
                </tr>`).join('')
            : '<tr><td colspan="6" class="empty-cell">Сотрудники пока не добавлены</td></tr>';

        const sel = document.getElementById('assignEmpSelect');
        sel.innerHTML = hrEmployees.length
            ? hrEmployees.map(e => `<option value="${e.id_пользователя}">${esc(e.фио)}</option>`).join('')
            : '<option value="">Нет сотрудников</option>';
    }

    function updateEmpPositionsByDept(selectedPosId = '') {
        const deptId = document.getElementById('empDeptSelect').value;
        const empPos = document.getElementById('empPosSelect');
        if (!deptId) {
            empPos.innerHTML = '<option value="">— Сначала выберите отдел —</option>';
            empPos.disabled = true;
            return;
        }
        const filtered = hrPositions.filter(p => String(p.department_id) === String(deptId));
        empPos.disabled = false;
        empPos.innerHTML = filtered.length
            ? '<option value="">— Выберите должность —</option>' + filtered.map(p => `<option value="${p.id}">${esc(p.name)}</option>`).join('')
            : '<option value="">— В выбранном отделе нет должностей —</option>';
        if (selectedPosId) {
            empPos.value = String(selectedPosId);
        }
    }

    document.getElementById('empDeptSelect').addEventListener('change', () => {
        updateEmpPositionsByDept();
    });

    function resetEmpForm() {
        editingEmpId = 0;
        document.getElementById('empFormTitle').textContent = 'Добавление сотрудника';
        document.getElementById('empSubmitBtn').textContent = 'Добавить сотрудника';
        document.getElementById('empFioInput').value = '';
        document.getElementById('empLoginInput').value = '';
        document.getElementById('empEmailInput').value = '';
        document.getElementById('empDeptSelect').value = '';
        updateEmpPositionsByDept();
        document.getElementById('empCancelBtn').style.display = 'none';
    }
    document.getElementById('empCancelBtn').addEventListener('click', resetEmpForm);
    document.getElementById('empSubmitBtn').addEventListener('click', async () => {
        try {
            const res = await api('api/hr_employees.php', 'POST', {
                id: editingEmpId,
                fio: document.getElementById('empFioInput').value.trim(),
                login: document.getElementById('empLoginInput').value.trim(),
                email: document.getElementById('empEmailInput').value.trim(),
                department_id: document.getElementById('empDeptSelect').value || null,
                position_id: document.getElementById('empPosSelect').value || null
            });
            if (res.password) {
                showTempPasswordBanner('Сотрудник <strong>' + esc(res.fio) + '</strong> добавлен в систему', res.login, res.password);
            }
            resetEmpForm();
            await loadHrEmployees();
        } catch (err) { alert(err.message); }
    });

    document.getElementById('empTableBody').addEventListener('click', async (e) => {
        const id = Number(e.target.dataset.id || 0);
        if (e.target.classList.contains('btn-edit-emp')) {
            const emp = hrEmployees.find(x => Number(x.id_пользователя) === id);
            if (!emp) return;
            editingEmpId = id;
            document.getElementById('empFormTitle').textContent = 'Редактирование сотрудника';
            document.getElementById('empSubmitBtn').textContent = 'Сохранить изменения';
            document.getElementById('empFioInput').value = emp.фио;
            document.getElementById('empLoginInput').value = emp.логин;
            document.getElementById('empEmailInput').value = emp.email;
            document.getElementById('empDeptSelect').value = emp.id_отдела || '';
            updateEmpPositionsByDept(emp.id_должности || '');
            document.getElementById('empCancelBtn').style.display = 'inline-flex';
        } else if (e.target.classList.contains('btn-reset-emp-pwd')) {
            if (!confirm('Сбросить пароль и сгенерировать новый временный пароль?')) return;
            try {
                const res = await api('api/hr_employees.php?action=reset_password', 'POST', { id });
                showTempPasswordBanner('Для сотрудника <strong>' + esc(res.fio) + '</strong> сгенерирован новый временный пароль', res.login, res.password);
            } catch (err) { alert(err.message); }
        } else if (e.target.classList.contains('btn-del-emp')) {
            if (!confirm('Удалить учётную запись сотрудника и весь его прогресс?')) return;
            try {
                await api('api/hr_employees.php?id=' + id, 'DELETE');
                await loadHrEmployees();
            } catch (err) { alert(err.message); }
        }
    });

    // ==================== HR: КУРСЫ И ТЕСТЫ ====================
    function addQuestionBlock(qText = '', options = null) {
        qSeq++;
        const container = document.getElementById('questionsContainer');
        const qNum = container.querySelectorAll('.question-editor-box').length + 1;
        const opts = options && options.length ? options : [
            { text: '', is_correct: true },
            { text: '', is_correct: false }
        ];
        const div = document.createElement('div');
        div.className = 'question-editor-box';
        div.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <strong class="q-title-label" style="font-size:13.5px;">Вопрос ${qNum}</strong>
                <button type="button" class="btn btn-danger-outline btn-sm btn-remove-question">Удалить вопрос</button>
            </div>
            <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label">Текст вопроса</label>
                <input type="text" class="form-control q-text-input" value="${esc(qText)}" placeholder="Введите текст вопроса">
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <span style="font-size:13px; font-weight:600;">Варианты ответа</span>
                <button type="button" class="btn btn-outline btn-sm btn-add-option">Добавить вариант</button>
            </div>
            <div class="options-list">
                ${opts.map((o, idx) => `
                    <div class="option-edit-row">
                        <input type="radio" name="q_radio_${qSeq}" ${o.is_correct ? 'checked' : ''}>
                        <input type="text" class="form-control opt-text-input" value="${esc(o.text)}" placeholder="Вариант ответа ${idx + 1}">
                        <button type="button" class="btn btn-danger-outline btn-sm btn-remove-option">Удалить</button>
                    </div>
                `).join('')}
            </div>`;
        container.appendChild(div);
    }

    document.getElementById('ceAttemptMode').addEventListener('change', function () {
        document.getElementById('ceAttemptCount').style.display = this.value === 'custom' ? 'block' : 'none';
    });
    document.getElementById('btnAddQuestion').addEventListener('click', () => addQuestionBlock());
    document.getElementById('questionsContainer').addEventListener('click', (e) => {
        if (e.target.classList.contains('btn-remove-question')) {
            e.target.closest('.question-editor-box').remove();
            document.querySelectorAll('#questionsContainer .question-editor-box').forEach((box, idx) => {
                box.querySelector('.q-title-label').textContent = 'Вопрос ' + (idx + 1);
            });
        } else if (e.target.classList.contains('btn-add-option')) {
            const box = e.target.closest('.question-editor-box');
            const list = box.querySelector('.options-list');
            const firstRadio = list.querySelector('input[type="radio"]');
            const radioName = firstRadio ? firstRadio.name : ('q_radio_' + (++qSeq));
            const count = list.querySelectorAll('.option-edit-row').length + 1;
            const row = document.createElement('div');
            row.className = 'option-edit-row';
            row.innerHTML = `<input type="radio" name="${radioName}"><input type="text" class="form-control opt-text-input" placeholder="Вариант ответа ${count}"><button type="button" class="btn btn-danger-outline btn-sm btn-remove-option">Удалить</button>`;
            list.appendChild(row);
        } else if (e.target.classList.contains('btn-remove-option')) {
            e.target.closest('.option-edit-row').remove();
        }
    });

    function resetCourseForm() {
        editingCourseId = 0;
        document.getElementById('courseFormHeading').textContent = 'Создание курса';
        document.getElementById('courseSubmitBtn').textContent = 'Создать курс';
        document.getElementById('courseCancelEditBtn').style.display = 'none';
        document.getElementById('ceTitle').value = '';
        document.getElementById('ceTheory').value = '';
        document.getElementById('cePassThreshold').value = 80;
        document.getElementById('ceAttemptMode').value = 'unlimited';
        document.getElementById('ceAttemptCount').style.display = 'none';
        document.getElementById('questionsContainer').innerHTML = '';
        addQuestionBlock();
    }
    document.getElementById('courseCancelEditBtn').addEventListener('click', resetCourseForm);

    async function loadHrCourses() {
        const res = await api('api/hr_courses.php');
        hrCourses = res.items;

        const tbody = document.getElementById('coursesListBody');
        tbody.innerHTML = hrCourses.length
            ? hrCourses.map(c => `
                <tr>
                    <td><strong>${esc(c.наименование)}</strong></td>
                    <td>${esc(c.компетенция)}</td>
                    <td>${LEVEL_MAP[Number(c.присваиваемый_уровень)]}</td>
                    <td>${c.порог_прохождения}%</td>
                    <td>${c.макс_попыток === null ? 'Неограниченно' : c.макс_попыток}</td>
                    <td>${c.количество_вопросов}</td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="btn btn-outline btn-sm btn-edit-course" data-id="${c.id_курса}">Изменить</button>
                        <button type="button" class="btn btn-danger-outline btn-sm btn-del-course" data-id="${c.id_курса}">Удалить</button>
                    </td>
                </tr>`).join('')
            : '<tr><td colspan="7" class="empty-cell">Курсы пока не созданы</td></tr>';

        const sel = document.getElementById('assignCourseSelect');
        sel.innerHTML = hrCourses.length
            ? hrCourses.map(c => `<option value="${c.id_курса}">${esc(c.наименование)}</option>`).join('')
            : '<option value="">Нет курсов</option>';

        if (document.getElementById('questionsContainer').children.length === 0) {
            addQuestionBlock();
        }
    }

    document.getElementById('courseSubmitBtn').addEventListener('click', async () => {
        const mode = document.getElementById('ceAttemptMode').value;
        const maxAtt = mode === 'unlimited' ? null : (mode === 'single' ? 1 : Number(document.getElementById('ceAttemptCount').value));
        const questions = [];
        document.querySelectorAll('#questionsContainer .question-editor-box').forEach(box => {
            const text = box.querySelector('.q-text-input').value.trim();
            const options = [];
            box.querySelectorAll('.option-edit-row').forEach(row => {
                options.push({
                    text: row.querySelector('.opt-text-input').value.trim(),
                    is_correct: row.querySelector('input[type="radio"]').checked
                });
            });
            questions.push({ text, options });
        });

        try {
            await api('api/hr_courses.php', 'POST', {
                id: editingCourseId,
                title: document.getElementById('ceTitle').value.trim(),
                competency_id: Number(document.getElementById('ceComp').value),
                target_level: Number(document.getElementById('ceLevel').value),
                theory: document.getElementById('ceTheory').value.trim(),
                pass_threshold: Number(document.getElementById('cePassThreshold').value),
                max_attempts: maxAtt,
                questions
            });
            resetCourseForm();
            await loadHrCourses();
        } catch (err) { alert(err.message); }
    });

    document.getElementById('coursesListBody').addEventListener('click', async (e) => {
        const id = Number(e.target.dataset.id || 0);
        if (e.target.classList.contains('btn-edit-course')) {
            try {
                const res = await api('api/hr_courses.php?id=' + id);
                const c = res.course;
                editingCourseId = id;
                document.getElementById('courseFormHeading').textContent = 'Редактирование курса';
                document.getElementById('courseSubmitBtn').textContent = 'Сохранить изменения';
                document.getElementById('courseCancelEditBtn').style.display = 'inline-flex';
                document.getElementById('ceTitle').value = c.наименование;
                document.getElementById('ceComp').value = c.id_компетенции;
                document.getElementById('ceLevel').value = c.присваиваемый_уровень;
                document.getElementById('ceTheory').value = c.текст_теории;
                document.getElementById('cePassThreshold').value = c.порог_прохождения;

                if (c.макс_попыток === null) {
                    document.getElementById('ceAttemptMode').value = 'unlimited';
                    document.getElementById('ceAttemptCount').style.display = 'none';
                } else if (Number(c.макс_попыток) === 1) {
                    document.getElementById('ceAttemptMode').value = 'single';
                    document.getElementById('ceAttemptCount').style.display = 'none';
                } else {
                    document.getElementById('ceAttemptMode').value = 'custom';
                    document.getElementById('ceAttemptCount').style.display = 'block';
                    document.getElementById('ceAttemptCount').value = c.макс_попыток;
                }

                document.getElementById('questionsContainer').innerHTML = '';
                res.questions.forEach(q => addQuestionBlock(q.text, q.options));
                document.getElementById('courseFormCard').scrollIntoView({ behavior: 'smooth' });
            } catch (err) { alert(err.message); }
        } else if (e.target.classList.contains('btn-del-course')) {
            if (!confirm('Удалить курс вместе со всеми вопросами и назначениями?')) return;
            try {
                await api('api/hr_courses.php?id=' + id, 'DELETE');
                await loadHrCourses();
            } catch (err) { alert(err.message); }
        }
    });

    // ==================== HR: НАЗНАЧЕНИЕ И ПРОГРЕСС ====================
    async function loadHrAssignments() {
        const res = await api('api/hr_assignments.php');
        const tbody = document.getElementById('assignmentsBody');
        tbody.innerHTML = res.items.length
            ? res.items.map(a => {
                const st = STATUS_MAP[a.статус] || { label: a.статус, cls: 'badge-neutral' };
                const left = a.макс_попыток === null ? 'Неограниченно' : Math.max(0, Number(a.макс_попыток) - Number(a.использовано_попыток));
                const reassignBtn = a.статус === 'failed'
                    ? `<button type="button" class="btn btn-primary btn-sm btn-reassign" data-id="${a.id_назначения}">Назначить заново</button> `
                    : '';
                return `
                    <tr>
                        <td><strong>${esc(a.сотрудник)}</strong></td>
                        <td>${esc(a.курс)}</td>
                        <td><span class="badge ${st.cls}">${st.label}</span></td>
                        <td>${a.лучший_результат === null ? '—' : a.лучший_результат + '%'}</td>
                        <td>${left}</td>
                        <td style="white-space:nowrap;">
                            ${reassignBtn}
                            <button type="button" class="btn btn-danger-outline btn-sm btn-del-assign" data-id="${a.id_назначения}">Отменить</button>
                        </td>
                    </tr>`;
            }).join('')
            : '<tr><td colspan="6" class="empty-cell">Курсы сотрудникам пока не назначались</td></tr>';
    }

    document.getElementById('btnAddAssignment').addEventListener('click', async () => {
        try {
            await api('api/hr_assignments.php', 'POST', {
                employee_id: Number(document.getElementById('assignEmpSelect').value),
                course_id: Number(document.getElementById('assignCourseSelect').value)
            });
            await loadHrAssignments();
        } catch (err) { alert(err.message); }
    });

    document.getElementById('assignmentsBody').addEventListener('click', async (e) => {
        const id = Number(e.target.dataset.id || 0);
        if (e.target.classList.contains('btn-reassign')) {
            try {
                await api('api/hr_assignments.php?action=reassign', 'POST', { id });
                await loadHrAssignments();
            } catch (err) { alert(err.message); }
        } else if (e.target.classList.contains('btn-del-assign')) {
            if (!confirm('Отменить назначение курса?')) return;
            try {
                await api('api/hr_assignments.php?id=' + id, 'DELETE');
                await loadHrAssignments();
            } catch (err) { alert(err.message); }
        }
    });

    // ==================== HR: ПРОФИЛЬ И ОРГАНИЗАЦИЯ ====================
    document.getElementById('btnSaveOrgProfile').addEventListener('click', async () => {
        const name = document.getElementById('profOrgName').value.trim();
        const description = document.getElementById('profOrgDesc').value.trim();
        try {
            await api('api/hr_profile.php?action=update_org', 'POST', { name, description });
            document.getElementById('sidebarOrgName').textContent = name;
            alert('Изменения профиля организации сохранены!');
        } catch (err) { alert(err.message); }
    });

    document.getElementById('btnDeleteOrgProfile').addEventListener('click', async () => {
        const orgName = document.getElementById('profOrgName').value.trim() || 'организацию';
        if (!confirm('Вы действительно хотите удалить ' + orgName + '? Все сотрудники, курсы и данные организации будут удалены без возможности восстановления.')) return;
        try {
            await api('api/hr_profile.php?action=delete_org', 'POST');
            alert('Организация удалена.');
            showPublic();
        } catch (err) { alert(err.message); }
    });

    document.getElementById('btnSaveHrProfile').addEventListener('click', async () => {
        const fio = document.getElementById('profHrFio').value.trim();
        try {
            await api('api/hr_profile.php?action=update_profile', 'POST', {
                fio,
                login: document.getElementById('profHrLogin').value.trim(),
                email: document.getElementById('profHrEmail').value.trim(),
                password: document.getElementById('profHrPass').value,
                password_confirm: document.getElementById('profHrPassConfirm').value
            });
            document.getElementById('hdrUserFio').textContent = fio;
            document.getElementById('profHrPass').value = '';
            document.getElementById('profHrPassConfirm').value = '';
            alert('Изменения личного профиля сохранены!');
        } catch (err) { alert(err.message); }
    });

    // ==================== СОТРУДНИК: ОБУЧЕНИЕ, ТЕОРИЯ, ТЕСТ ====================
    function buildEmpTestButtonHtml(a) {
        const id = a.id_назначения;
        const maxAtt = a.макс_попыток === null ? null : Number(a.макс_попыток);
        const used = Number(a.использовано_попыток);
        const left = maxAtt === null ? 'неограниченно' : Math.max(0, maxAtt - used);

        if (a.статус === 'passed') {
            return '<button type="button" class="btn btn-success-muted btn-sm" disabled>Тестирование пройдено</button>';
        }
        if (!Number(a.теория_изучена)) {
            return '<button type="button" class="btn btn-primary btn-sm" disabled>Пройти тестирование</button>' +
                   '<span class="action-subtext">Изучите теорию перед прохождением</span>';
        }
        if (maxAtt !== null && used >= maxAtt) {
            return '<button type="button" class="btn btn-danger-outline btn-sm" disabled>Тестирование не пройдено</button>' +
                   '<span class="action-subtext">Попыток не осталось</span>';
        }
        if (a.лучший_результат === null) {
            return `<button type="button" class="btn btn-primary btn-sm btn-start-quiz" data-id="${id}">Пройти тестирование</button>
                    <span class="action-subtext">Попыток: ${left}</span>`;
        }
        return `<button type="button" class="btn btn-primary btn-sm btn-start-quiz" data-id="${id}">Пройти тестирование заново</button>
                <span class="action-subtext">Попыток: ${left}</span>`;
    }

    async function loadEmpLearning() {
        const res = await api('api/emp_learning.php?action=list');
        const tbody = document.getElementById('empLearningBody');
        tbody.innerHTML = res.items.length
            ? res.items.map(a => {
                const st = STATUS_MAP[a.статус] || { label: a.статус, cls: 'badge-neutral' };
                return `
                    <tr>
                        <td><strong>${esc(a.курс)}</strong></td>
                        <td>${esc(a.компетенция)}</td>
                        <td>${LEVEL_MAP[Number(a.присваиваемый_уровень)]}</td>
                        <td><span class="badge ${st.cls}">${st.label}</span></td>
                        <td>${a.порог_прохождения}%</td>
                        <td>${a.лучший_результат === null ? '—' : a.лучший_результат + '%'}</td>
                        <td>
                            <div style="display:flex; gap:8px; align-items:flex-start; flex-wrap:wrap;">
                                <button type="button" class="btn btn-outline btn-sm btn-open-theory" data-id="${a.id_назначения}">Просмотр теории</button>
                                <div class="action-stack">${buildEmpTestButtonHtml(a)}</div>
                            </div>
                        </td>
                    </tr>`;
            }).join('')
            : '<tr><td colspan="7" class="empty-cell">Вам пока не назначены учебные курсы</td></tr>';
    }

    async function openTheory(assignId) {
        try {
            const res = await api('api/emp_learning.php?action=theory&assignment_id=' + assignId);
            const item = res.item;
            document.getElementById('theoryCompBadge').textContent = 'Компетенция: ' + item.компетенция;
            document.getElementById('theoryCourseTitle').textContent = item.курс;
            document.getElementById('theoryTextContainer').textContent = item.текст_теории;
            document.getElementById('theoryFooterTestBtnWrap').innerHTML = buildEmpTestButtonHtml(item);
            openView('emp-theory-view');
        } catch (err) { alert(err.message); }
    }

    async function startQuiz(assignId) {
        try {
            const res = await api('api/emp_learning.php?action=quiz&assignment_id=' + assignId);
            activeQuizAssignmentId = assignId;
            const a = res.assignment;
            const left = a.макс_попыток === null ? 'неограниченно' : Math.max(0, Number(a.макс_попыток) - Number(a.использовано_попыток));
            document.getElementById('quizCourseTitle').textContent = 'Тестирование: ' + a.курс;
            document.getElementById('quizAttemptSub').textContent = `Порог прохождения: ${a.порог_прохождения}%. Доступно попыток: ${left}.`;

            const form = document.getElementById('activeQuizForm');
            form.innerHTML = res.questions.map((q, idx) => `
                <div class="quiz-item">
                    <h4>${idx + 1}. ${esc(q.text)}</h4>
                    ${q.options.map(o => `
                        <label class="choice-row">
                            <input type="radio" name="q_${q.id}" value="${o.id}">
                            <span>${esc(o.text)}</span>
                        </label>
                    `).join('')}
                </div>
            `).join('');
            openView('emp-quiz-view');
        } catch (err) { alert(err.message); }
    }

    document.body.addEventListener('click', (e) => {
        if (e.target.classList.contains('btn-open-theory')) {
            openTheory(Number(e.target.dataset.id));
        } else if (e.target.classList.contains('btn-start-quiz')) {
            startQuiz(Number(e.target.dataset.id));
        }
    });

    document.getElementById('btnFinishQuiz').addEventListener('click', async () => {
        const answers = {};
        document.querySelectorAll('#activeQuizForm input[type="radio"]:checked').forEach(inp => {
            const qId = inp.name.replace('q_', '');
            answers[qId] = Number(inp.value);
        });
        try {
            const res = await api('api/emp_learning.php?action=submit_quiz', 'POST', {
                assignment_id: activeQuizAssignmentId,
                answers
            });
            document.getElementById('resCourseSubtitle').textContent = res.course_title;
            document.getElementById('resScoreDetails').textContent =
                `Ваш результат: ${res.score_percent}% (верно ${res.correct} из ${res.total} вопросов, порог прохождения — ${res.threshold}%)`;

            const retryWrap = document.getElementById('resRetryWrap');
            if (res.passed) {
                document.getElementById('resMessage').textContent =
                    `Порог прохождения достигнут. Компетенция «${res.competency}» подтверждена на уровне «${res.target_level}».`;
                retryWrap.innerHTML = '';
            } else if (res.attempts_left === null || res.attempts_left > 0) {
                document.getElementById('resMessage').textContent = 'Порог прохождения не достигнут. Вы можете повторить попытку.';
                const leftText = res.attempts_left === null ? 'неограниченно' : res.attempts_left;
                retryWrap.innerHTML = `<button type="button" class="btn btn-primary btn-start-quiz" data-id="${res.assignment_id}">Пройти тестирование заново</button>
                                       <span class="action-subtext">Попыток: ${leftText}</span>`;
            } else {
                document.getElementById('resMessage').textContent = 'Порог прохождения не достигнут, доступные попытки закончились.';
                retryWrap.innerHTML = `<button type="button" class="btn btn-danger-outline" disabled>Пройти тестирование заново</button>
                                       <span class="action-subtext">Попытки закончились</span>`;
            }
            openView('emp-quiz-result-view');
        } catch (err) { alert(err.message); }
    });

    async function loadEmpSkills() {
        const res = await api('api/emp_skills.php');
        const tbody = document.getElementById('empSkillsBody');
        tbody.innerHTML = res.items.length
            ? res.items.map(s => `
                <tr>
                    <td><strong>${esc(s.компетенция)}</strong></td>
                    <td>${esc(s.описание || '—')}</td>
                    <td><span class="badge badge-match">${LEVEL_MAP[Number(s.текущий_уровень)]}</span></td>
                    <td>${esc(s.дата_подтверждения)}</td>
                </tr>`).join('')
            : '<tr><td colspan="4" class="empty-cell">Подтверждённых компетенций пока нет</td></tr>';
    }

    document.getElementById('btnSaveEmpPass').addEventListener('click', async () => {
        try {
            await api('api/emp_profile.php', 'POST', {
                password: document.getElementById('empNewPass').value,
                password_confirm: document.getElementById('empNewPassConfirm').value
            });
            document.getElementById('empNewPass').value = '';
            document.getElementById('empNewPassConfirm').value = '';
            alert('Новый пароль сохранён!');
        } catch (err) { alert(err.message); }
    });

    // ==================== АДМИНИСТРАТОР ПЛАТФОРМЫ ====================
    async function loadAdminStats() {
        const res = await api('api/admin.php?action=stats');
        document.getElementById('statOrgs').textContent = res.stats.organizations;
        document.getElementById('statUsers').textContent = res.stats.users;
        document.getElementById('statCourses').textContent = res.stats.courses;
        document.getElementById('statTests').textContent = res.stats.passed_tests;
        document.getElementById('statComps').textContent = res.stats.competencies;
    }

    async function loadAdminOrgs() {
        const res = await api('api/admin.php?action=orgs');
        const tbody = document.getElementById('admOrgsBody');
        tbody.innerHTML = res.items.length
            ? res.items.map(o => {
                const active = Boolean(Number(o.активна));
                return `
                    <tr>
                        <td><strong>${esc(o.наименование)}</strong></td>
                        <td>${esc(o.описание || '—')}</td>
                        <td>${esc(o.дата_регистрации)}</td>
                        <td>${esc(o.hr_email || '—')}</td>
                        <td>${o.количество_сотрудников}</td>
                        <td>${o.количество_курсов}</td>
                        <td><span class="badge ${active ? 'badge-match' : 'badge-gap-crit'}">${active ? 'Активна' : 'Заблокирована'}</span></td>
                        <td>
                            <button type="button" class="btn ${active ? 'btn-danger-outline' : 'btn-outline'} btn-sm btn-toggle-org" data-id="${o.id_организации}">
                                ${active ? 'Заблокировать' : 'Разблокировать'}
                            </button>
                        </td>
                    </tr>`;
            }).join('')
            : '<tr><td colspan="8" class="empty-cell">Организации пока не зарегистрированы</td></tr>';
    }

    document.getElementById('admOrgsBody').addEventListener('click', async (e) => {
        if (!e.target.classList.contains('btn-toggle-org')) return;
        try {
            await api('api/admin.php?action=toggle_org', 'POST', { id: Number(e.target.dataset.id) });
            await loadAdminOrgs();
        } catch (err) { alert(err.message); }
    });

    async function loadAdminUsers() {
        const res = await api('api/admin.php?action=users');
        const tbody = document.getElementById('admUsersBody');
        tbody.innerHTML = res.items.length
            ? res.items.map(u => {
                const active = Boolean(Number(u.активен));
                const roleName = u.роль === 'hr' ? 'HR-специалист' : 'Сотрудник';
                return `
                    <tr>
                        <td><strong>${esc(u.фио)}</strong></td>
                        <td>${esc(u.email)}</td>
                        <td>${esc(u.организация || '—')}</td>
                        <td>${roleName}</td>
                        <td><span class="badge ${active ? 'badge-match' : 'badge-gap-crit'}">${active ? 'Активен' : 'Заблокирован'}</span></td>
                        <td>
                            <button type="button" class="btn ${active ? 'btn-danger-outline' : 'btn-outline'} btn-sm btn-toggle-user" data-id="${u.id_пользователя}">
                                ${active ? 'Заблокировать' : 'Разблокировать'}
                            </button>
                        </td>
                    </tr>`;
            }).join('')
            : '<tr><td colspan="6" class="empty-cell">Пользователи не найдены</td></tr>';
    }

    document.getElementById('admUsersBody').addEventListener('click', async (e) => {
        if (!e.target.classList.contains('btn-toggle-user')) return;
        try {
            await api('api/admin.php?action=toggle_user', 'POST', { id: Number(e.target.dataset.id) });
            await loadAdminUsers();
        } catch (err) { alert(err.message); }
    });

    function getAuditBadgeClass(eventType) {
        if (eventType.includes('Удаление') || eventType.includes('Блокировка') || eventType.includes('Отмена')) return 'badge-gap-crit';
        if (eventType.includes('Сдача теста') || eventType.includes('Разблокировка') || eventType.includes('Согласие')) return 'badge-match';
        if (eventType.includes('Изменение') || eventType.includes('Сброс') || eventType.includes('Смена')) return 'badge-warning';
        if (eventType.includes('Создание') || eventType.includes('Добавление') || eventType.includes('Назначение')) return 'badge-extra';
        return 'badge-neutral';
    }

    async function loadAdminAudit() {
        const res = await api('api/admin.php?action=audit');
        const tbody = document.getElementById('admAuditBody');
        tbody.innerHTML = res.items.length
            ? res.items.map(a => `
                <tr>
                    <td>${esc(a.дата_время)}</td>
                    <td>${esc(a.организация || '—')}</td>
                    <td>${esc(a.пользователь || '—')}</td>
                    <td><span class="badge ${getAuditBadgeClass(a.тип_события)}">${esc(a.тип_события)}</span></td>
                    <td>${esc(a.детали || '—')}</td>
                </tr>`).join('')
            : '<tr><td colspan="5" class="empty-cell">Событий в журнале пока нет</td></tr>';
    }

    // ==================== ИНИЦИАЛИЗАЦИЯ СЕССИИ ====================
    (async function init() {
        try {
            const res = await api('api/auth.php?action=me');
            if (res.user) enterWorkspace(res.user);
            else showPublic();
        } catch {
            showPublic();
        }
    })();
});
