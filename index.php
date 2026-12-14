<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ПлюсНавык — Система управления обучением и компетенциями персонала</title>
    <link rel="stylesheet" href="assets/css/style.css?v=8">
</head>
<body>

<header class="global-header">
    <div style="display:flex; align-items:center; gap:12px;">
        <button type="button" class="btn btn-outline btn-sm mobile-menu-btn" id="btnMobileMenu" style="display:none;">Меню</button>
        <div class="brand-logo" id="brandLogoBtn">ПлюсНавык</div>
    </div>
    <div class="header-right" id="headerGuestControls"></div>
    <div class="header-right" id="headerAuthControls" style="display:none;">
        <div class="header-user-info">
            <strong id="hdrUserFio"></strong>
            <span id="hdrUserMeta"></span>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="btnLogout">Выйти</button>
    </div>
</header>

<main id="publicView" class="public-body">
    <div>
        <h1 class="hero-title">Система управления обучением и компетенциями персонала</h1>
        <p class="hero-desc">
            Платформа для формирования модели компетенций компании, проведения обучения и оценки уровня подготовки сотрудников.
        </p>
        <ul class="feature-list">
            <li><strong>Регистрация организации:</strong> создайте профиль компании и учётную запись HR-специалиста для запуска обучения.</li>
            <li><strong>Обучение и аттестация:</strong> формируйте учебные курсы и отслеживайте результаты.</li>
            <li><strong>Матрица компетенций:</strong> наглядно сопоставляйте фактический уровень сотрудников с требованиями их должностей.</li>
        </ul>
    </div>

    <div class="auth-card">
        <div class="auth-tabs">
            <button type="button" class="auth-tab active" data-auth-tab="login">Авторизация</button>
            <button type="button" class="auth-tab" data-auth-tab="register">Регистрация организации</button>
        </div>

        <form id="tab-login" class="auth-pane active">
            <div class="form-error" id="loginError"></div>
            <div class="form-group">
                <label class="form-label">Логин</label>
                <input type="text" class="form-control" id="loginUsernameInput" placeholder="Введите логин" required>
            </div>
            <div class="form-group">
                <label class="form-label">Пароль</label>
                <input type="password" class="form-control" id="loginPasswordInput" placeholder="Введите пароль" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;" id="btnLogin">Войти</button>
        </form>

        <form id="tab-register" class="auth-pane">
            <div class="form-error" id="registerError"></div>
            <div class="reg-section-title">Профиль организации</div>
            <div class="form-group">
                <label class="form-label">Наименование организации</label>
                <input type="text" class="form-control" id="regOrgTitle" placeholder="ООО &quot;Компания&quot;" required>
            </div>
            <div class="form-group">
                <label class="form-label">Краткое описание организации</label>
                <textarea class="form-control" id="regOrgDesc" rows="2"></textarea>
            </div>

            <div class="reg-section-title">Профиль HR-специалиста</div>
            <div class="form-group">
                <label class="form-label">ФИО</label>
                <input type="text" class="form-control" id="regHrFio" placeholder="Иванов Иван Иванович" required>
            </div>
            <div class="grid-2" style="gap:10px;">
                <div class="form-group">
                    <label class="form-label">Логин</label>
                    <input type="text" class="form-control" id="regHrLogin" placeholder="ivanov" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" id="regHrEmail" placeholder="name@example.com" required>
                </div>
            </div>
            <div class="grid-2" style="gap:10px;">
                <div class="form-group">
                    <label class="form-label">Пароль</label>
                    <input type="password" class="form-control" id="regHrPass" placeholder="Минимум 6 символов" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Подтверждение пароля</label>
                    <input type="password" class="form-control" id="regHrPassConfirm" placeholder="Повторите пароль" required>
                </div>
            </div>

            <label style="display:flex; align-items:flex-start; gap:8px; font-size:12px; color:var(--text-secondary); margin-bottom:14px; cursor:pointer; line-height:1.4;">
                <input type="checkbox" id="regConsentCheck" required style="margin-top:2px;">
                <span>
                    Даю <a href="#" class="legal-trigger" data-legal="consent">согласие на обработку персональных данных</a> в соответствии с <a href="#" class="legal-trigger" data-legal="privacy">Политикой конфиденциальности</a>
                </span>
            </label>

            <button type="submit" class="btn btn-primary" style="width:100%;" id="btnRegisterOrg">Зарегистрироваться</button>
            <p class="agreement-note">
                Нажимая кнопку «Зарегистрироваться», вы принимаете условия <a href="#" class="legal-trigger" data-legal="agreement">Пользовательского соглашения</a>
            </p>
        </form>
    </div>
</main>

<div id="workspaceView" class="workspace-body">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <aside class="sidebar" id="appSidebar">
        <div>
            <div class="org-banner" id="sidebarOrgBanner">
                <span>Организация</span>
                <strong id="sidebarOrgName"></strong>
            </div>

            <div id="nav-hr" style="display:none;">
                <div class="nav-group">
                    <div class="nav-group-label">Обучение и оценка</div>
                    <button type="button" class="nav-btn active" data-view="hr-matrix">Матрица компетенций</button>
                    <button type="button" class="nav-btn" data-view="hr-courses">Курсы и тесты</button>
                    <button type="button" class="nav-btn" data-view="hr-assign">Назначение и прогресс</button>
                </div>
                <div class="nav-group">
                    <div class="nav-group-label">Справочники</div>
                    <button type="button" class="nav-btn" data-view="hr-employees">Сотрудники</button>
                    <button type="button" class="nav-btn" data-view="hr-structure">Отделы и должности</button>
                    <button type="button" class="nav-btn" data-view="hr-competencies">Каталог компетенций</button>
                </div>
                <div class="nav-group">
                    <div class="nav-group-label">Настройки</div>
                    <button type="button" class="nav-btn" data-view="hr-profile">Профиль и организация</button>
                </div>
            </div>

            <div id="nav-employee" style="display:none;">
                <div class="nav-group">
                    <div class="nav-group-label">Моё обучение и компетенции</div>
                    <button type="button" class="nav-btn active" data-view="emp-learning">Обучение</button>
                    <button type="button" class="nav-btn" data-view="emp-skills">Компетенции</button>
                </div>
                <div class="nav-group">
                    <div class="nav-group-label">Настройки</div>
                    <button type="button" class="nav-btn" data-view="emp-profile">Профиль</button>
                </div>
            </div>

            <div id="nav-admin" style="display:none;">
                <div class="nav-group">
                    <div class="nav-group-label">Администрирование</div>
                    <button type="button" class="nav-btn active" data-view="adm-stats">Сводная статистика</button>
                    <button type="button" class="nav-btn" data-view="adm-orgs">Организации</button>
                    <button type="button" class="nav-btn" data-view="adm-users">Пользователи</button>
                    <button type="button" class="nav-btn" data-view="adm-audit">Журнал действий</button>
                </div>
            </div>
        </div>
    </aside>

    <main class="content-area">

        <div id="hr-matrix" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Матрица компетенций</h1>
                    <p>Фактический и требующийся уровни компетенций сотрудников организации</p>
                </div>
            </div>
            <div class="card">
                <div class="table-scroll-wrap">
                    <table id="matrixTable" class="matrix-table">
                        <thead id="matrixHead"></thead>
                        <tbody id="matrixBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="hr-courses" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Курсы и тесты</h1>
                    <p>Управление учебными курсами и тестовыми заданиями организации</p>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Учебные курсы организации</h3></div>
                <div class="table-scroll-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Наименование курса</th>
                                <th>Связанная компетенция</th>
                                <th>Присваиваемый уровень</th>
                                <th>Порог прохождения</th>
                                <th>Попыток</th>
                                <th>Вопросов</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody id="coursesListBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="card" id="courseFormCard">
                <div class="card-head">
                    <h3 id="courseFormHeading">Создание курса</h3>
                    <button type="button" class="btn btn-outline btn-sm" id="courseCancelEditBtn" style="display:none;">Отмена</button>
                </div>

                <div class="section-divider" style="margin-top:0;">Общее</div>
                <div class="form-group">
                    <label class="form-label">Наименование курса</label>
                    <input type="text" class="form-control" id="ceTitle" placeholder="Введите наименование курса">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Связанная компетенция</label>
                        <select class="form-control" id="ceComp"></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Присваиваемый уровень при сдаче</label>
                        <select class="form-control" id="ceLevel">
                            <option value="1">Начальный</option>
                            <option value="2">Средний</option>
                            <option value="3" selected>Высокий</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Текст теоретической части</label>
                    <textarea class="form-control" id="ceTheory" rows="8" placeholder="Введите теоретический материал курса..."></textarea>
                </div>

                <div class="section-divider">Тестирование</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Порог прохождения (%)</label>
                        <input type="number" class="form-control" id="cePassThreshold" value="80" min="1" max="100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Количество попыток</label>
                        <div style="display:flex; gap:10px; align-items:center;">
                            <select class="form-control" id="ceAttemptMode">
                                <option value="unlimited">Неограниченно</option>
                                <option value="single">Одна</option>
                                <option value="custom">Несколько</option>
                            </select>
                            <input type="number" class="form-control" id="ceAttemptCount" placeholder="Сколько" value="3" min="2" max="50" style="width:115px; display:none;">
                        </div>
                    </div>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; margin:14px 0 10px;">
                    <strong style="font-size:14px;">Вопросы</strong>
                    <button type="button" class="btn btn-outline btn-sm" id="btnAddQuestion">Добавить вопрос</button>
                </div>

                <div id="questionsContainer"></div>

                <button type="button" class="btn btn-primary" id="courseSubmitBtn" style="margin-top:8px;">Создать курс</button>
            </div>
        </div>

        <div id="hr-assign" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Назначение и прогресс</h1>
                    <p>Назначение курсов сотрудникам и контроль результатов прохождения</p>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Назначить курс</h3></div>
                <div class="grid-3" style="align-items:end;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Сотрудник</label>
                        <select class="form-control" id="assignEmpSelect"></select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Курс</label>
                        <select class="form-control" id="assignCourseSelect"></select>
                    </div>
                    <div>
                        <button type="button" class="btn btn-primary" style="width:100%;" id="btnAddAssignment">Назначить курс</button>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Назначенные курсы и прогресс</h3></div>
                <div class="table-scroll-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ФИО сотрудника</th>
                                <th>Назначенные курсы</th>
                                <th>Статус</th>
                                <th>Лучший результат</th>
                                <th>Осталось попыток</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody id="assignmentsBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="hr-employees" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Сотрудники</h1>
                    <p>Добавление сотрудников, управление учётными записями и сброс паролей</p>
                </div>
            </div>

            <div id="tempPassBanner" class="temp-pass-alert">
                <div id="tempPassText"></div>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="btn btn-outline btn-sm" id="btnCopyTempPass">Скопировать логин и пароль</button>
                    <button type="button" class="btn btn-outline btn-sm" id="btnHideTempPass">Скрыть</button>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h3 id="empFormTitle">Добавление сотрудника</h3>
                    <button type="button" class="btn btn-outline btn-sm" id="empCancelBtn" style="display:none;">Отмена</button>
                </div>
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">ФИО</label>
                        <input type="text" class="form-control" id="empFioInput" placeholder="Козлова Елена Дмитриевна">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Логин</label>
                        <input type="text" class="form-control" id="empLoginInput" placeholder="kozlova.ed">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="empEmailInput" placeholder="kozlova.ed@company.ru">
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Отдел</label>
                        <select class="form-control" id="empDeptSelect"></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Должность</label>
                        <select class="form-control" id="empPosSelect"></select>
                    </div>
                </div>
                <button type="button" class="btn btn-primary" id="empSubmitBtn">Добавить сотрудника</button>
            </div>

            <div class="card">
                <div class="card-head"><h3>Список сотрудников</h3></div>
                <div class="table-scroll-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ФИО</th>
                                <th>Логин</th>
                                <th>Email</th>
                                <th>Отдел</th>
                                <th>Должность</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody id="empTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="hr-structure" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Отделы и должности</h1>
                    <p>Управление отделами, должностями и требованиями к компетенциям</p>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h3 id="deptBlockHeading">Отделы</h3>
                    <button type="button" class="btn btn-outline btn-sm" id="deptCancelBtn" style="display:none;">Отмена</button>
                </div>
                <div style="display:flex; gap:10px; margin-bottom:16px;">
                    <input type="text" class="form-control" id="deptNameInput" placeholder="Название нового отдела">
                    <button type="button" class="btn btn-primary" id="deptSubmitBtn">Добавить</button>
                </div>
                <table>
                    <thead>
                        <tr><th>Наименование</th><th>Действия</th></tr>
                    </thead>
                    <tbody id="deptTableBody"></tbody>
                </table>
            </div>

            <div class="card">
                <div class="card-head">
                    <h3 id="posFormTitle">Создание новой должности</h3>
                    <button type="button" class="btn btn-outline btn-sm" id="posCancelBtn" style="display:none;">Отмена</button>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Наименование должности</label>
                        <input type="text" class="form-control" id="posNameInput" placeholder="Введите наименование должности">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Принадлежность к отделу</label>
                        <select class="form-control" id="posDeptSelect"></select>
                    </div>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; margin:14px 0 10px;">
                    <strong style="font-size:13.5px;">Требуемые компетенции и минимальный уровень</strong>
                    <button type="button" class="btn btn-outline btn-sm" id="btnAddPosReq">Добавить компетенцию</button>
                </div>

                <div id="posReqContainer"></div>

                <button type="button" class="btn btn-primary" id="posSubmitBtn" style="margin-top:8px;">Добавить должность</button>
            </div>

            <div class="card">
                <div class="card-head"><h3>Список должностей</h3></div>
                <table>
                    <thead>
                        <tr><th>Должность</th><th>Отдел</th><th>Требуемые компетенции и уровни</th><th>Действия</th></tr>
                    </thead>
                    <tbody id="posTableBody"></tbody>
                </table>
            </div>
        </div>

        <div id="hr-competencies" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Каталог компетенций</h1>
                    <p>Перечень профессиональных компетенций организации</p>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h3 id="compFormTitle">Добавление новой компетенции</h3>
                    <button type="button" class="btn btn-outline btn-sm" id="compCancelBtn" style="display:none;">Отмена</button>
                </div>
                <div class="form-group">
                    <label class="form-label">Наименование компетенции</label>
                    <input type="text" class="form-control" id="compTitleInput" placeholder="Введите наименование компетенции">
                </div>
                <div class="form-group">
                    <label class="form-label">Описание</label>
                    <textarea class="form-control" id="compDescInput" rows="3" placeholder="Введите описание компетенции"></textarea>
                </div>
                <button type="button" class="btn btn-primary" id="compSubmitBtn">Добавить</button>
            </div>

            <div class="card">
                <div class="card-head"><h3>Компетенции в каталоге</h3></div>
                <table>
                    <thead>
                        <tr><th>Наименование</th><th>Описание</th><th>Действия</th></tr>
                    </thead>
                    <tbody id="compTableBody"></tbody>
                </table>
            </div>
        </div>

        <div id="hr-profile" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Профиль и организация</h1>
                    <p>Настройки данных организации и учётной записи HR-специалиста</p>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Редактирование профиля организации</h3></div>
                <div class="form-group">
                    <label class="form-label">Наименование организации</label>
                    <input type="text" class="form-control" id="profOrgName">
                </div>
                <div class="form-group">
                    <label class="form-label">Краткое описание организации</label>
                    <textarea class="form-control" id="profOrgDesc" rows="3"></textarea>
                </div>
                <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <button type="button" class="btn btn-primary" id="btnSaveOrgProfile">Сохранить изменения</button>
                    <button type="button" class="btn btn-danger-outline" id="btnDeleteOrgProfile">Удалить организацию</button>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Редактирование личного профиля HR-специалиста</h3></div>
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">ФИО</label>
                        <input type="text" class="form-control" id="profHrFio">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Логин</label>
                        <input type="text" class="form-control" id="profHrLogin">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="profHrEmail">
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Новый пароль</label>
                        <input type="password" class="form-control" id="profHrPass" placeholder="Оставьте пустым, если не меняете">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Подтверждение нового пароля</label>
                        <input type="password" class="form-control" id="profHrPassConfirm" placeholder="Повторите новый пароль">
                    </div>
                </div>
                <button type="button" class="btn btn-primary" id="btnSaveHrProfile">Сохранить изменения</button>
            </div>
        </div>

        <div id="emp-learning" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Обучение</h1>
                    <p>Назначенные курсы, изучение теории и результаты тестирования</p>
                </div>
            </div>

            <div class="card">
                <div class="table-scroll-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Наименование курса</th>
                                <th>Компетенция</th>
                                <th>Присваиваемый уровень</th>
                                <th>Статус</th>
                                <th>Порог прохождения</th>
                                <th>Лучший результат</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody id="empLearningBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="emp-theory-view" class="view-section">
            <div class="page-head">
                <div>
                    <span class="badge badge-extra" style="margin-bottom:6px;" id="theoryCompBadge"></span>
                    <h1 id="theoryCourseTitle"></h1>
                </div>
                <button type="button" class="btn btn-outline" data-goto="emp-learning">Вернуться к списку курсов</button>
            </div>
            <div class="card">
                <div class="card-head"><h3>Теоретическая часть</h3></div>
                <div class="theory-viewer" id="theoryTextContainer"></div>
                <div style="margin-top:20px; padding-top:14px; border-top:1px solid var(--border); display:flex; justify-content:flex-end;">
                    <div class="action-stack" id="theoryFooterTestBtnWrap"></div>
                </div>
            </div>
        </div>

        <div id="emp-quiz-view" class="view-section">
            <div class="page-head">
                <div>
                    <h1 id="quizCourseTitle">Тестирование</h1>
                    <p id="quizAttemptSub"></p>
                </div>
                <button type="button" class="btn btn-outline" data-goto="emp-learning">Вернуться к списку курсов</button>
            </div>
            <form id="activeQuizForm"></form>
            <button type="button" class="btn btn-primary" id="btnFinishQuiz">Завершить тестирование</button>
        </div>

        <div id="emp-quiz-result-view" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Результаты тестирования</h1>
                    <p id="resCourseSubtitle"></p>
                </div>
            </div>
            <div class="card" style="max-width:620px;">
                <div class="card-head"><h3>Результат попытки</h3></div>
                <p id="resScoreDetails" style="font-size:15px; font-weight:600; margin-bottom:8px;"></p>
                <p id="resMessage" style="font-size:13.5px; color:var(--text-secondary); margin-bottom:20px; line-height:1.5;"></p>
                <div style="display:flex; gap:12px; align-items:flex-start; flex-wrap:wrap;">
                    <div class="action-stack" id="resRetryWrap"></div>
                    <button type="button" class="btn btn-outline" data-goto="emp-learning">Вернуться к списку курсов</button>
                </div>
            </div>
        </div>

        <div id="emp-skills" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Компетенции</h1>
                    <p>Подтверждённые компетенции и текущие уровни владения</p>
                </div>
            </div>
            <div class="card">
                <table>
                    <thead>
                        <tr><th>Компетенция</th><th>Описание</th><th>Текущий уровень</th><th>Дата подтверждения</th></tr>
                    </thead>
                    <tbody id="empSkillsBody"></tbody>
                </table>
            </div>
        </div>

        <div id="emp-profile" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Профиль</h1>
                    <p>Просмотр учётных данных и смена пароля</p>
                </div>
            </div>
            <div class="card" style="max-width:560px;">
                <div class="card-head"><h3>Редактирование личного профиля сотрудника</h3></div>
                <div class="form-group">
                    <label class="form-label">ФИО</label>
                    <input type="text" class="form-control" id="empProfFio" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Логин</label>
                    <input type="text" class="form-control" id="empProfLogin" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" id="empProfEmail" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Новый пароль</label>
                    <input type="password" class="form-control" id="empNewPass" placeholder="Минимум 6 символов">
                </div>
                <div class="form-group">
                    <label class="form-label">Подтверждение нового пароля</label>
                    <input type="password" class="form-control" id="empNewPassConfirm" placeholder="Повторите новый пароль">
                </div>
                <button type="button" class="btn btn-primary" id="btnSaveEmpPass">Сохранить новый пароль</button>
            </div>
        </div>

        <div id="adm-stats" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Сводная статистика</h1>
                    <p>Количественные показатели элементов в системе</p>
                </div>
            </div>
            <div class="stats-grid">
                <div class="stat-box"><span>Организаций</span><strong id="statOrgs">0</strong></div>
                <div class="stat-box"><span>Пользователей</span><strong id="statUsers">0</strong></div>
                <div class="stat-box"><span>Курсов</span><strong id="statCourses">0</strong></div>
                <div class="stat-box"><span>Пройдено тестов</span><strong id="statTests">0</strong></div>
                <div class="stat-box"><span>Компетенций</span><strong id="statComps">0</strong></div>
            </div>
        </div>

        <div id="adm-orgs" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Организации</h1>
                    <p>Зарегистрированные организации на платформе</p>
                </div>
            </div>
            <div class="card">
                <div class="table-scroll-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Наименование организации</th>
                                <th>Краткое описание организации</th>
                                <th>Дата регистрации</th>
                                <th>Email HR-специалиста</th>
                                <th>Количество сотрудников</th>
                                <th>Количество курсов</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody id="admOrgsBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="adm-users" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Пользователи</h1>
                    <p>Реестр пользователей всех организаций</p>
                </div>
            </div>
            <div class="card">
                <div class="table-scroll-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ФИО</th>
                                <th>Email</th>
                                <th>Организация</th>
                                <th>Роль</th>
                                <th>Статус</th>
                                <th>Действие</th>
                            </tr>
                        </thead>
                        <tbody id="admUsersBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="adm-audit" class="view-section">
            <div class="page-head">
                <div>
                    <h1>Журнал действий</h1>
                    <p>Последние 200 изменений и событий в системе</p>
                </div>
            </div>
            <div class="card">
                <div class="table-scroll-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Дата и время</th>
                                <th>Организация</th>
                                <th>ФИО пользователя</th>
                                <th>Тип события</th>
                                <th>Детали</th>
                            </tr>
                        </thead>
                        <tbody id="admAuditBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<footer class="global-footer">
    <div class="footer-contacts">
        <span>© 2026 ПлюсНавык</span>
        <span>Email: support@plusnavyk.ru</span>
        <span>Тел.: +7 (800) 555-35-35</span>
    </div>
    <div class="footer-links">
        <a href="#" class="legal-trigger" data-legal="agreement">Пользовательское соглашение</a>
        <a href="#" class="legal-trigger" data-legal="privacy">Политика конфиденциальности</a>
        <a href="#" class="legal-trigger" data-legal="consent">Согласие на обработку ПДн</a>
        <span class="version-badge">Версия 1.0.0</span>
    </div>
</footer>

<div id="firstLoginConsentModal" class="modal-backdrop">
    <div class="modal-box" style="max-width:520px;">
        <div class="card-head" style="margin-bottom:0;">
            <h3>Подтверждение согласия на обработку персональных данных</h3>
        </div>
        <div class="modal-body">
            <p style="margin-bottom:14px;">
                Для продолжения работы на платформе «ПлюсНавык» необходимо подтвердить согласие на обработку ваших персональных данных.
            </p>
            <label style="display:flex; align-items:flex-start; gap:9px; font-size:13.5px; color:var(--text-main); cursor:pointer; line-height:1.45;">
                <input type="checkbox" id="firstLoginConsentCheck" style="margin-top:3px;">
                <span>
                    Даю <a href="#" class="legal-trigger" data-legal="consent">согласие на обработку персональных данных</a> в соответствии с <a href="#" class="legal-trigger" data-legal="privacy">Политикой конфиденциальности</a>
                </span>
            </label>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:10px;">
            <button type="button" class="btn btn-outline btn-sm" id="btnFirstLoginCancel">Выйти</button>
            <button type="button" class="btn btn-primary btn-sm" id="btnFirstLoginConfirm" disabled>Продолжить</button>
        </div>
    </div>
</div>

<div id="legalModal" class="modal-backdrop" style="z-index:1100;">
    <div class="modal-box">
        <div class="card-head" style="margin-bottom:0;">
            <h3 id="legalModalTitle">Документ</h3>
        </div>
        <div class="modal-body" id="legalModalBody"></div>
        <div style="text-align:right;">
            <button type="button" class="btn btn-primary btn-sm btn-close-legal">Закрыть</button>
        </div>
    </div>
</div>

<script src="assets/js/app.js?v=8"></script>
</body>
</html>
