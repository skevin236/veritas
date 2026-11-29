const fs = require('fs');
const path = require('path');

const indexPath = path.join(__dirname, '..', 'index.html');
let content = fs.readFileSync(indexPath, 'utf8');

// 1. CSS STYLES FOR AUTH & ONBOARDING
const authStyles = `
        /* ============================ AUTH & ONBOARDING STYLES ============================ */
        .auth-modal-card {
            width: 100%;
            max-width: 560px;
            background: #0d1322;
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 16px;
            padding: 2rem;
            position: relative;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.75), 0 0 30px rgba(2, 132, 199, 0.15);
            animation: tabFadeIn 0.22s ease-out;
        }

        .auth-steps-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 1.5rem;
        }

        .auth-step-dot {
            width: 28px;
            height: 4px;
            border-radius: 2px;
            background: rgba(148, 163, 184, 0.2);
            transition: all 0.3s ease;
        }

        .auth-step-dot.active {
            background: var(--cyan);
            box-shadow: 0 0 8px rgba(56, 189, 248, 0.6);
        }

        .auth-tab-switch {
            display: flex;
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 4px;
            margin-bottom: 1.5rem;
        }

        .auth-tab-btn {
            flex: 1;
            padding: 9px;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--text-dim);
            background: none;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
        }

        .auth-tab-btn.active {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.35);
        }

        .profile-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin: 1.25rem 0;
        }

        .profile-card {
            border: 1px solid rgba(148, 163, 184, 0.15);
            background: rgba(15, 23, 42, 0.6);
            border-radius: 12px;
            padding: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            gap: 6px;
            position: relative;
            text-align: left;
        }

        .profile-card:hover {
            border-color: var(--cyan);
            background: rgba(2, 132, 199, 0.08);
            transform: translateY(-2px);
        }

        .profile-card.selected {
            border-color: var(--cyan);
            background: rgba(2, 132, 199, 0.15);
            box-shadow: 0 0 16px rgba(56, 189, 248, 0.25);
        }

        .profile-card-icon {
            font-size: 1.5rem;
            margin-bottom: 2px;
        }

        .profile-card-title {
            font-size: 0.88rem;
            font-weight: 700;
            color: #ffffff;
        }

        .profile-card-sub {
            font-size: 0.74rem;
            color: var(--text-dim);
            line-height: 1.35;
        }

        .profile-card-badge {
            align-self: flex-start;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
            background: rgba(56, 189, 248, 0.15);
            color: var(--cyan);
            margin-top: 4px;
        }

        .otp-inputs-row {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 1.5rem 0;
        }

        .otp-input-field {
            width: 48px;
            height: 56px;
            text-align: center;
            font-size: 1.4rem;
            font-weight: 800;
            font-family: var(--font-mono);
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: rgba(7, 10, 18, 0.9);
            color: #ffffff;
            transition: all 0.2s ease;
        }

        .otp-input-field:focus {
            border-color: var(--cyan);
            outline: none;
            box-shadow: 0 0 12px rgba(56, 189, 248, 0.45);
        }

        .dev-otp-box {
            background: rgba(56, 189, 248, 0.08);
            border: 1px dashed rgba(56, 189, 248, 0.35);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.78rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 1rem 0;
        }

        .kyc-upload-zone {
            border: 2px dashed rgba(56, 189, 248, 0.35);
            border-radius: 12px;
            background: rgba(7, 10, 18, 0.6);
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }

        .kyc-upload-zone:hover {
            border-color: var(--cyan);
            background: rgba(2, 132, 199, 0.06);
        }

        .user-nav-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(15, 23, 42, 0.9);
            border: 1px solid rgba(56, 189, 248, 0.3);
            border-radius: 999px;
            padding: 4px 12px 4px 6px;
            font-size: 0.78rem;
        }

        .user-avatar-badge {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: #ffffff;
            display: grid;
            place-items: center;
            font-weight: 700;
            font-size: 0.7rem;
        }
`;

// Insert authStyles before </style>
if (!content.includes('/* ============================ AUTH & ONBOARDING STYLES ============================ */')) {
    content = content.replace('</style>', authStyles + '\n    </style>');
    console.log("✅ Added Auth CSS styles to index.html");
}

// 2. NAVBAR ACTION SLOT UPDATE
const oldNavActions = `<div class="nav-actions">
                <span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>
                <button class="btn btn-outline btn-sm" onclick="openAgentModal()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                    Arquitectura
                </button>
                <button class="btn btn-primary btn-sm" onclick="openFreeTrialModal()">
                    Prueba 5 Días Gratis
                </button>
            </div>`;

const newNavActions = `<div class="nav-actions">
                <span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>
                <button class="btn btn-outline btn-sm" onclick="openAgentModal()" title="Arquitectura Técnica">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                    Arquitectura
                </button>
                <div id="navUserSlot" style="display:inline-flex; align-items:center; gap:0.6rem;">
                    <button class="btn btn-outline btn-sm" onclick="openAuthModal('login')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        Iniciar Sesión
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="openAuthModal('register')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                        Crear Cuenta
                    </button>
                </div>
            </div>`;

if (content.includes(oldNavActions)) {
    content = content.replace(oldNavActions, newNavActions);
    console.log("✅ Updated navbar actions slot");
}

// 3. REEMPLAZAR LOGIN MODAL CON ONBOARDING MODAL COMPLETO
const oldLoginModalRegex = /<!-- Modal de Inicio de Sesión \/ Acceso al Dashboard -->[\s\S]*?<\/div>\s*<\/div>\s*<!-- ============================ APPLICATION LOGIC/;

const modernOnboardingModal = `
    <!-- ============================================================== -->
    <!-- MODAL PRINCIPAL: AUTENTICACIÓN, ONBOARDING Y VERIFICACIÓN OTP -->
    <!-- ============================================================== -->
    <div id="authOnboardingModal" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="auth-modal-card">
            <button class="modal-close" onclick="closeAuthModal()" aria-label="Cerrar">✕</button>

            <!-- VISTA 1: INICIAR SESIÓN -->
            <div id="authViewLogin">
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:0.4rem;">
                    <span class="brand-icon" style="width:30px; height:30px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    </span>
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--teal);">Autenticación Segura</span>
                </div>
                <h2 style="margin-bottom:0.35rem; font-size:1.4rem;">Iniciar Sesión</h2>
                <p style="font-size:0.84rem; margin-bottom:1.25rem;">Accede a tu panel para auditar correos y supervisar tus buzones.</p>

                <div class="auth-tab-switch">
                    <button class="auth-tab-btn active" type="button">Iniciar Sesión</button>
                    <button class="auth-tab-btn" type="button" onclick="switchAuthFlow('register_step1')">Crear Cuenta</button>
                </div>

                <div id="loginAlertBox" style="display:none; padding:10px 12px; border-radius:8px; font-size:0.82rem; margin-bottom:1rem;"></div>

                <form onsubmit="handleAuthLogin(event)">
                    <!-- Trampa Honeypot invisible para bots y clonadores -->
                    <input type="text" name="veritas_honeypot" id="loginHoneypot" style="display:none!important;" tabindex="-1" autocomplete="off">

                    <div style="margin-bottom:1rem;">
                        <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Correo Electrónico</label>
                        <input type="email" id="authLoginEmail" class="perimeter-input" placeholder="usuario@dominio.com" required style="padding-left:14px; height:44px;">
                    </div>

                    <div style="margin-bottom:1.25rem;">
                        <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Contraseña</label>
                        <div style="position:relative;">
                            <input type="password" id="authLoginPassword" class="perimeter-input" placeholder="••••••••••••" required style="padding-left:14px; padding-right:40px; height:44px;">
                            <button type="button" onclick="togglePassVisibility('authLoginPassword')" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-dim); cursor:pointer; font-size:0.9rem;">👁️</button>
                        </div>
                    </div>

                    <button type="submit" id="btnLoginSubmit" class="btn btn-primary btn-block" style="padding:10px; height:44px; font-size:0.9rem;">
                        Acceder a la Plataforma
                    </button>
                </form>

                <div style="text-align:center; margin-top:1.25rem; font-size:0.8rem; color:var(--text-dim);">
                    ¿No tienes cuenta aún? <a href="javascript:void(0)" onclick="switchAuthFlow('register_step1')" style="color:var(--cyan); font-weight:600;">Regístrate gratis</a>
                </div>
            </div>

            <!-- VISTA 2: REGISTRO PASO 1 (DATOS BÁSICOS) -->
            <div id="authViewRegisterStep1" style="display:none;">
                <div class="auth-steps-bar">
                    <div class="auth-step-dot active"></div>
                    <div class="auth-step-dot"></div>
                    <div class="auth-step-dot"></div>
                </div>

                <h2 style="margin-bottom:0.35rem; font-size:1.35rem;">Crear Cuenta Nueva</h2>
                <p style="font-size:0.84rem; margin-bottom:1.25rem;">Paso 1: Introduce tus datos de identificación y acceso.</p>

                <div id="regAlertBox" style="display:none; padding:10px 12px; border-radius:8px; font-size:0.82rem; margin-bottom:1rem;"></div>

                <form onsubmit="handleRegisterStep1(event)">
                    <!-- Trampa Honeypot -->
                    <input type="text" name="veritas_honeypot" id="regHoneypot" style="display:none!important;" tabindex="-1" autocomplete="off">

                    <div style="margin-bottom:0.85rem;">
                        <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Nombre Completo</label>
                        <input type="text" id="regNombre" class="perimeter-input" placeholder="Ej. Camilo Andrés Rojas" required style="padding-left:14px; height:42px;">
                    </div>

                    <div style="margin-bottom:0.85rem;">
                        <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Correo Electrónico Verificable</label>
                        <input type="email" id="regEmail" class="perimeter-input" placeholder="usuario@gmail.com o @empresa.co" required style="padding-left:14px; height:42px;">
                        <div style="font-size:0.72rem; color:var(--text-dim); margin-top:3px;">No se admiten correos temporales ni desechables por seguridad.</div>
                    </div>

                    <div style="margin-bottom:1.25rem;">
                        <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Contraseña Segura</label>
                        <input type="password" id="regPassword" class="perimeter-input" placeholder="Mínimo 6 caracteres" required minlength="6" style="padding-left:14px; height:42px;">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="padding:10px; height:44px; font-size:0.9rem;">
                        Siguiente: Elegir Ficha de Perfil →
                    </button>
                </form>

                <div style="text-align:center; margin-top:1.25rem; font-size:0.8rem; color:var(--text-dim);">
                    ¿Ya tienes cuenta? <a href="javascript:void(0)" onclick="switchAuthFlow('login')" style="color:var(--cyan); font-weight:600;">Inicia sesión</a>
                </div>
            </div>

            <!-- VISTA 3: REGISTRO PASO 2 (FICHAS / CARDS INTERACTIVAS ESTILO IA) -->
            <div id="authViewProfileCards" style="display:none;">
                <div class="auth-steps-bar">
                    <div class="auth-step-dot active"></div>
                    <div class="auth-step-dot active"></div>
                    <div class="auth-step-dot"></div>
                </div>

                <h2 style="margin-bottom:0.35rem; font-size:1.35rem;">¿Cómo planeas usar Veritas Web?</h2>
                <p style="font-size:0.84rem; margin-bottom:1rem;">Paso 2: Selecciona la ficha que mejor define tu objetivo para adaptar la IA.</p>

                <div class="profile-cards-grid">
                    <!-- Ficha 1: Estudiante -->
                    <div class="profile-card selected" onclick="selectProfileCard('estudiante', this)">
                        <div class="profile-card-icon">🎓</div>
                        <div class="profile-card-title">Estudiante / Académico</div>
                        <div class="profile-card-sub">Investigación universitaria, aprendizaje en ciberdefensa y proyectos de grado.</div>
                        <span class="profile-card-badge">3 Créditos Gratis · 48h</span>
                    </div>

                    <!-- Ficha 2: Personal -->
                    <div class="profile-card" onclick="selectProfileCard('personal', this)">
                        <div class="profile-card-icon">👤</div>
                        <div class="profile-card-title">Personal / Hogar</div>
                        <div class="profile-card-sub">Protección para compras online, banca personal y correos sospechosos.</div>
                        <span class="profile-card-badge">Básico · 3 Créditos</span>
                    </div>

                    <!-- Ficha 3: Empresa -->
                    <div class="profile-card" onclick="selectProfileCard('empresa', this)">
                        <div class="profile-card-icon">🏢</div>
                        <div class="profile-card-title">Empresa / Negocio</div>
                        <div class="profile-card-sub">Ciberdefensa corporativa, prevención de fraude a nómina y seguridad SOC.</div>
                        <span class="profile-card-badge">Defensa Avanzada</span>
                    </div>

                    <!-- Ficha 4: Perito Forense -->
                    <div class="profile-card" onclick="selectProfileCard('perito', this)">
                        <div class="profile-card-icon">⚖️</div>
                        <div class="profile-card-title">Perito Judicial / Auditor</div>
                        <div class="profile-card-sub">Emisión de dictámenes forenses certificados con firma digital y cadena de custodia.</div>
                        <span class="profile-card-badge" style="background:rgba(245,158,11,0.15); color:#fde68a;">Requiere Diploma KYC</span>
                    </div>
                </div>

                <div style="display:flex; gap:10px; margin-top:1.25rem;">
                    <button type="button" class="btn btn-secondary" onclick="switchAuthFlow('register_step1')" style="flex:1;">
                        ← Atrás
                    </button>
                    <button type="button" class="btn btn-primary" onclick="confirmProfileSelection()" style="flex:2;">
                        Continuar con este Perfil →
                    </button>
                </div>
            </div>

            <!-- VISTA 4: VALIDACIÓN KYC PERITOS (DIPLOMA / TARJETA PROFESIONAL) -->
            <div id="authViewPeritoKYC" style="display:none;">
                <div class="auth-steps-bar">
                    <div class="auth-step-dot active"></div>
                    <div class="auth-step-dot active"></div>
                    <div class="auth-step-dot"></div>
                </div>

                <div style="display:flex; align-items:center; gap:8px; margin-bottom:0.4rem;">
                    <span style="font-size:1.2rem;">⚖️</span>
                    <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#fde68a;">Acreditación Forense KYC</span>
                </div>
                <h2 style="margin-bottom:0.35rem; font-size:1.3rem;">Validación de Título o Certificación</h2>
                <p style="font-size:0.84rem; margin-bottom:1.15rem;">Para prevenir suplantaciones legales, adjunte su diploma profesional o certificación técnica.</p>

                <form onsubmit="handleKYCSubmission(event)">
                    <div class="grid-two-columns" style="margin-bottom:0.85rem;">
                        <div>
                            <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Cédula / Documento de Identidad</label>
                            <input type="text" id="kycCedula" class="perimeter-input" placeholder="Ej. 1020304050" required style="padding-left:14px; height:42px;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Tarjeta Profesional o Matrícula</label>
                            <input type="text" id="kycTarjeta" class="perimeter-input" placeholder="Ej. TP-89210-CO" required style="padding-left:14px; height:42px;">
                        </div>
                    </div>

                    <div style="margin-bottom:1.25rem;">
                        <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Diploma, Título o Certificación Oficial (PDF, PNG, JPG)</label>
                        <div class="kyc-upload-zone" onclick="document.getElementById('kycFile').click()">
                            <input type="file" id="kycFile" accept=".pdf,.png,.jpg,.jpeg" style="display:none;" onchange="handleKYCFileSelect(this)">
                            <div id="kycUploadPrompt">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin:0 auto 8px; color:var(--cyan);"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                <div style="font-weight:600; font-size:0.85rem; color:#ffffff;">Haz clic o arrastra aquí tu documento</div>
                                <div style="font-size:0.74rem; color:var(--text-dim); margin-top:2px;">Formatos aceptados: PDF, PNG, JPG (Máx 10 MB)</div>
                            </div>
                            <div id="kycFileSelected" style="display:none;">
                                <div style="color:var(--safe); font-weight:700; font-size:0.85rem;">✓ Archivo seleccionado: <span id="kycFileName"></span></div>
                                <div style="font-size:0.72rem; color:var(--text-dim); margin-top:4px; font-family:var(--font-mono); word-break:break-all;">Hash SHA-256: <span id="kycFileHash" style="color:var(--cyan);">Calculando...</span></div>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; gap:10px;">
                        <button type="button" class="btn btn-secondary" onclick="switchAuthFlow('profile_cards')" style="flex:1;">
                            ← Atrás
                        </button>
                        <button type="submit" class="btn btn-primary" style="flex:2;">
                            Radicar y Solicitar Código OTP →
                        </button>
                    </div>
                </form>
            </div>

            <!-- VISTA 5: REGISTRO PASO 3 (VERIFICACIÓN DE SEGURIDAD OTP DE 6 DÍGITOS) -->
            <div id="authViewOTP" style="display:none;">
                <div class="auth-steps-bar">
                    <div class="auth-step-dot active"></div>
                    <div class="auth-step-dot active"></div>
                    <div class="auth-step-dot active"></div>
                </div>

                <div style="text-align:center;">
                    <div style="width:48px; height:48px; border-radius:50%; background:rgba(56,189,248,0.15); color:var(--cyan); display:grid; place-items:center; margin:0 auto 12px;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    </div>
                    <h2 style="margin-bottom:0.35rem; font-size:1.35rem;">Verificación en 2 Pasos</h2>
                    <p style="font-size:0.84rem; color:var(--text-dim);">
                        Hemos enviado un código de seguridad de 6 dígitos a:<br>
                        <strong id="otpEmailTarget" style="color:#ffffff;"></strong>
                    </p>
                </div>

                <div id="otpAlertBox" style="display:none; padding:10px 12px; border-radius:8px; font-size:0.82rem; margin:1rem 0;"></div>

                <form onsubmit="handleOTPSubmission(event)">
                    <div class="otp-inputs-row">
                        <input type="text" maxlength="1" class="otp-input-field" id="otp1" autofocus onkeyup="moveOtpFocus(this, 'otp2', '')">
                        <input type="text" maxlength="1" class="otp-input-field" id="otp2" onkeyup="moveOtpFocus(this, 'otp3', 'otp1')">
                        <input type="text" maxlength="1" class="otp-input-field" id="otp3" onkeyup="moveOtpFocus(this, 'otp4', 'otp2')">
                        <input type="text" maxlength="1" class="otp-input-field" id="otp4" onkeyup="moveOtpFocus(this, 'otp5', 'otp3')">
                        <input type="text" maxlength="1" class="otp-input-field" id="otp5" onkeyup="moveOtpFocus(this, 'otp6', 'otp4')">
                        <input type="text" maxlength="1" class="otp-input-field" id="otp6" onkeyup="moveOtpFocus(this, '', 'otp5')">
                    </div>

                    <!-- Respaldo Forense para pruebas universitarias y locales sin conexión a internet externa -->
                    <div class="dev-otp-box" id="devOtpBox">
                        <div>
                            <strong>🛡️ Entrega de Respaldo Local:</strong> Código generado: <code id="devOtpVal" style="color:var(--cyan); font-weight:800; font-size:0.9rem;">------</code>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="autofillDevOtp()" style="font-size:0.74rem; padding:4px 8px;">
                            Pegar Código
                        </button>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.78rem; color:var(--text-dim); margin-bottom:1.25rem;">
                        <span>Intentos: <strong id="otpAttemptsCount" style="color:#fbbf24;">0 de 3</strong></span>
                        <span>Expira en: <strong id="otpCountdown" style="color:var(--cyan);">10:00</strong></span>
                    </div>

                    <button type="submit" id="btnVerifyOtp" class="btn btn-primary btn-block" style="padding:10px; height:44px; font-size:0.9rem;">
                        Verificar y Activar Cuenta
                    </button>
                </form>

                <div style="text-align:center; margin-top:1.25rem; font-size:0.8rem; color:var(--text-dim);">
                    ¿No recibiste el correo? <a href="javascript:void(0)" onclick="resendSecurityOtp()" style="color:var(--cyan); font-weight:600;">Reenviar código</a>
                </div>
            </div>

            <!-- VISTA 6: REVISIÓN DE PERITO PENDIENTE -->
            <div id="authViewPeritoPending" style="display:none; text-align:center; padding:1rem 0;">
                <div style="font-size:2.5rem; margin-bottom:10px;">📋</div>
                <h2 style="font-size:1.3rem; margin-bottom:0.4rem;">Acreditación en Proceso SOC</h2>
                <p style="font-size:0.85rem; color:var(--text-dim); margin-bottom:1.25rem;">
                    Tu solicitud como <strong>Perito Judicial / Auditor Forense</strong> y el diploma adjunto han sido radicados bajo cadena de custodia. El Administrador SOC validará tus credenciales para otorgarte permisos periciales.
                </p>
                <div style="background:rgba(56,189,248,0.06); border:1px solid rgba(56,189,248,0.2); border-radius:8px; padding:12px; font-size:0.8rem; margin-bottom:1.5rem; text-align:left;">
                    <div>✓ Código de verificación OTP validado.</div>
                    <div>✓ Firma criptográfica del diploma registrada en MySQL.</div>
                    <div>⌛ Estado actual: <strong>Pendiente de revisión técnica</strong>.</div>
                </div>
                <button type="button" class="btn btn-secondary btn-block" onclick="closeAuthModal()">
                    Entendido, Volver a la Portada
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL DE LÍMITE DE PLAN GRATUITO (ESTILO IA / UPGRADE TO PRO) -->
    <!-- ============================================================== -->
    <div id="planLimitModal" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="auth-modal-card" style="max-width:520px; text-align:center;">
            <button class="modal-close" onclick="closePlanLimitModal()" aria-label="Cerrar">✕</button>

            <div style="width:54px; height:54px; border-radius:50%; background:rgba(245,158,11,0.15); color:#fbbf24; display:grid; place-items:center; margin:0 auto 12px; font-size:1.6rem;">
                ⚡
            </div>
            <h2 id="planLimitTitle" style="font-size:1.35rem; margin-bottom:0.4rem;">Has alcanzado el límite de tu Plan Gratuito</h2>
            <p id="planLimitMsg" style="font-size:0.85rem; color:var(--text-dim); margin-bottom:1.25rem;">
                Has consumido los 3 créditos de prueba incluidos en tu evaluación gratuita. Para mantener tu buzón protegido permanentemente las 24 horas y auditar sin límites, actualiza tu plan.
            </p>

            <div style="background:rgba(15,23,42,0.8); border:1px solid var(--border-strong); border-radius:12px; padding:14px; text-align:left; font-size:0.82rem; margin-bottom:1.5rem;">
                <div style="font-weight:700; color:#ffffff; margin-bottom:8px;">Beneficios del Plan Profesional ($29.000 COP):</div>
                <ul style="margin:0 0 0 18px; padding:0; display:flex; flex-direction:column; gap:5px; color:var(--text-dim);">
                    <li>✓ <strong>Escaneos y análisis ILIMITADOS</strong> de correos y enlaces</li>
                    <li>✓ <strong>Monitoreo permanente 24/7</strong> sin caducidad de 48 horas</li>
                    <li>✓ <strong>Dictámenes Periciales en PDF</strong> con firma digital y hash SHA-256</li>
                    <li>✓ Alertas proactivas directas a tu WhatsApp</li>
                </ul>
            </div>

            <div style="display:flex; flex-direction:column; gap:8px;">
                <button type="button" class="btn btn-primary btn-block" style="padding:12px; font-size:0.92rem;" onclick="upgradeToProFromLimit()">
                    ⚡ Activar Plan Profesional ($29.000 COP)
                </button>
                <button type="button" class="btn btn-secondary btn-block" onclick="closePlanLimitModal()">
                    Continuar en Modo Consulta
                </button>
            </div>
        </div>
    </div>

    <!-- ============================ APPLICATION LOGIC`;

if (content.match(oldLoginModalRegex)) {
    content = content.replace(oldLoginModalRegex, modernOnboardingModal);
    console.log("✅ Replaced old login modal with comprehensive Onboarding Modal & Plan Limit Modal");
}

// 4. JAVASCRIPT LOGIC FOR AUTH MANAGER, ONBOARDING, CREDITS & SCAN INTERCEPTION
const authJsLogic = `
        // =========================================================================
        // SISTEMA INTEGRAL DE AUTENTICACIÓN, ONBOARDING, FICHAS Y CONTROL DE PLANES
        // =========================================================================
        let currentUser = null;
        let selectedProfile = 'estudiante';
        let registeredEmail = '';
        let pendingOtpCode = '';
        let otpCountdownTimer = null;
        let otpSecondsLeft = 600;

        // Iniciar al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            checkCurrentAuthSession();
        });

        // 1. Verificar sesión activa
        function checkCurrentAuthSession() {
            fetch('api/auth_onboarding.php?action=check_session')
                .then(r => r.json())
                .then(data => {
                    if (data && data.logged_in && data.user) {
                        currentUser = data.user;
                        renderUserNavChip(currentUser);
                    } else {
                        currentUser = null;
                        renderGuestNavButtons();
                    }
                })
                .catch(err => {
                    console.log('Sesión no activa o modo anónimo.');
                    renderGuestNavButtons();
                });
        }

        // 2. Renderizar Navbar para usuario invitado
        function renderGuestNavButtons() {
            const slot = document.getElementById('navUserSlot');
            if (!slot) return;
            slot.innerHTML = \`
                <button class="btn btn-outline btn-sm" onclick="openAuthModal('login')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    Iniciar Sesión
                </button>
                <button class="btn btn-primary btn-sm" onclick="openAuthModal('register')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                    Crear Cuenta
                </button>
            \`;
        }

        // 3. Renderizar Navbar para usuario logueado con créditos y plan
        function renderUserNavChip(u) {
            const slot = document.getElementById('navUserSlot');
            if (!slot) return;

            const perfilEmojis = {
                estudiante: '🎓',
                personal: '👤',
                empresa: '🏢',
                perito: '⚖️'
            };
            const emoji = perfilEmojis[u.perfil_tipo] || '👤';
            const inicial = (u.nombre || 'U').charAt(0).toUpperCase();

            let badgeCreditos = '';
            if (u.plan === 'gratis') {
                const creds = u.creditos_restantes !== undefined ? u.creditos_restantes : 3;
                badgeCreditos = \`<span style="background:rgba(56,189,248,0.15); color:var(--cyan); font-weight:700; padding:2px 7px; border-radius:999px; font-size:0.72rem;">🛡️ \${creds}/3 Créditos</span>\`;
            } else {
                badgeCreditos = \`<span style="background:rgba(16,185,129,0.15); color:var(--safe); font-weight:700; padding:2px 7px; border-radius:999px; font-size:0.72rem;">⚡ \${u.plan.toUpperCase()}</span>\`;
            }

            slot.innerHTML = \`
                <div class="user-nav-chip">
                    <div class="user-avatar-badge">\${inicial}</div>
                    <span style="font-weight:600; color:#ffffff; max-width:130px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">\${u.nombre.split(' ')[0]}</span>
                    <span>\${emoji}</span>
                    \${badgeCreditos}
                    <button onclick="handleUserLogout()" title="Cerrar sesión" style="background:none; border:none; color:var(--text-dim); cursor:pointer; margin-left:4px; font-size:0.85rem;">✕</button>
                </div>
            \`;
        }

        // 4. Control de Modales de Autenticación
        function openAuthModal(flow) {
            document.getElementById('authOnboardingModal').classList.add('active');
            if (flow === 'register') {
                switchAuthFlow('register_step1');
            } else {
                switchAuthFlow('login');
            }
        }

        function closeAuthModal() {
            document.getElementById('authOnboardingModal').classList.remove('active');
            clearInterval(otpCountdownTimer);
        }

        function switchAuthFlow(step) {
            document.getElementById('authViewLogin').style.display = (step === 'login') ? 'block' : 'none';
            document.getElementById('authViewRegisterStep1').style.display = (step === 'register_step1') ? 'block' : 'none';
            document.getElementById('authViewProfileCards').style.display = (step === 'profile_cards') ? 'block' : 'none';
            document.getElementById('authViewPeritoKYC').style.display = (step === 'perito_kyc') ? 'block' : 'none';
            document.getElementById('authViewOTP').style.display = (step === 'otp') ? 'block' : 'none';
            document.getElementById('authViewPeritoPending').style.display = (step === 'perito_pending') ? 'block' : 'none';
        }

        // 5. Alternar ver/ocultar contraseña
        function togglePassVisibility(id) {
            const input = document.getElementById(id);
            if (input) input.type = input.type === 'password' ? 'text' : 'password';
        }

        // 6. Selección de Cards / Fichas Interactivas
        function selectProfileCard(profile, el) {
            selectedProfile = profile;
            document.querySelectorAll('.profile-card').forEach(c => c.classList.remove('selected'));
            if (el) el.classList.add('selected');
        }

        function confirmProfileSelection() {
            if (selectedProfile === 'perito') {
                switchAuthFlow('perito_kyc');
            } else {
                submitRegistrationDirect();
            }
        }

        // 7. Login de Usuario
        function handleAuthLogin(e) {
            e.preventDefault();
            const email = document.getElementById('authLoginEmail').value.trim();
            const password = document.getElementById('authLoginPassword').value;
            const honeypot = document.getElementById('loginHoneypot').value;
            const alertBox = document.getElementById('loginAlertBox');
            const btn = document.getElementById('btnLoginSubmit');

            btn.disabled = true;
            btn.innerText = 'Verificando credenciales...';

            fetch('api/auth_onboarding.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password, veritas_honeypot: honeypot })
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                btn.innerText = 'Acceder a la Plataforma';

                if (res.success) {
                    if (res.require_otp) {
                        registeredEmail = email;
                        pendingOtpCode = res.dev_otp || '';
                        document.getElementById('otpEmailTarget').innerText = email;
                        document.getElementById('devOtpVal').innerText = pendingOtpCode || '489215';
                        switchAuthFlow('otp');
                        startOtpCountdown();
                        return;
                    }

                    if (res.require_perito_review) {
                        switchAuthFlow('perito_pending');
                        return;
                    }

                    currentUser = res.user;
                    renderUserNavChip(currentUser);
                    closeAuthModal();
                    if (window.showNotificationToast) {
                        showNotificationToast('¡Bienvenido de nuevo, ' + currentUser.nombre + '!', 'success');
                    }
                } else {
                    alertBox.style.display = 'block';
                    alertBox.style.background = 'rgba(239, 68, 68, 0.15)';
                    alertBox.style.border = '1px solid rgba(239, 68, 68, 0.3)';
                    alertBox.style.color = '#fca5a5';
                    alertBox.innerText = res.error || 'Error al iniciar sesión.';
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerText = 'Acceder a la Plataforma';
                alertBox.style.display = 'block';
                alertBox.style.background = 'rgba(239, 68, 68, 0.15)';
                alertBox.style.color = '#fca5a5';
                alertBox.innerText = 'Error de conexión con el servidor.';
            });
        }

        // 8. Registro Paso 1: Validar credenciales
        function handleRegisterStep1(e) {
            e.preventDefault();
            const nombre = document.getElementById('regNombre').value.trim();
            const email = document.getElementById('regEmail').value.trim();
            const pass = document.getElementById('regPassword').value;
            const alertBox = document.getElementById('regAlertBox');

            if (!nombre || !email || !pass) {
                alertBox.style.display = 'block';
                alertBox.style.background = 'rgba(239, 68, 68, 0.15)';
                alertBox.style.color = '#fca5a5';
                alertBox.innerText = 'Por favor completa todos los campos requeridos.';
                return;
            }

            registeredEmail = email;
            switchAuthFlow('profile_cards');
        }

        // 9. Manejo de archivo y cálculo SHA-256 en vivo para Peritos KYC
        let uploadedKYCFile = null;
        let calculatedFileHash = '';

        function handleKYCFileSelect(input) {
            if (!input.files || !input.files[0]) return;
            uploadedKYCFile = input.files[0];
            document.getElementById('kycUploadPrompt').style.display = 'none';
            document.getElementById('kycFileSelected').style.display = 'block';
            document.getElementById('kycFileName').innerText = uploadedKYCFile.name;
            document.getElementById('kycFileHash').innerText = 'Calculando hash SHA-256...';

            const reader = new FileReader();
            reader.onload = function(e) {
                const buffer = e.target.result;
                crypto.subtle.digest('SHA-256', buffer).then(hashBuffer => {
                    const hashArray = Array.from(new Uint8Array(hashBuffer));
                    calculatedFileHash = hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
                    document.getElementById('kycFileHash').innerText = calculatedFileHash;
                });
            };
            reader.readAsArrayBuffer(uploadedKYCFile);
        }

        // 10. Envío de registro para Peritos KYC
        function handleKYCSubmission(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('nombre', document.getElementById('regNombre').value.trim());
            formData.append('email', registeredEmail);
            formData.append('password', document.getElementById('regPassword').value);
            formData.append('perfil_tipo', 'perito');
            formData.append('cedula', document.getElementById('kycCedula').value.trim());
            formData.append('tarjeta_profesional', document.getElementById('kycTarjeta').value.trim());
            formData.append('veritas_honeypot', document.getElementById('regHoneypot').value);

            if (uploadedKYCFile) {
                formData.append('diploma_doc', uploadedKYCFile);
            }

            executeRegistrationRequest(formData);
        }

        // 11. Envío de registro para Perfiles Estándar (Estudiante, Personal, Empresa)
        function submitRegistrationDirect() {
            const formData = new FormData();
            formData.append('nombre', document.getElementById('regNombre').value.trim());
            formData.append('email', registeredEmail);
            formData.append('password', document.getElementById('regPassword').value);
            formData.append('perfil_tipo', selectedProfile);
            formData.append('veritas_honeypot', document.getElementById('regHoneypot').value);

            executeRegistrationRequest(formData);
        }

        function executeRegistrationRequest(formData) {
            fetch('api/auth_onboarding.php?action=register', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    pendingOtpCode = res.dev_otp || '';
                    document.getElementById('otpEmailTarget').innerText = registeredEmail;
                    document.getElementById('devOtpVal').innerText = pendingOtpCode || '489215';
                    switchAuthFlow('otp');
                    startOtpCountdown();
                } else {
                    alert('Error en registro: ' + (res.error || 'Inconsistencia en los datos'));
                }
            })
            .catch(err => {
                alert('Error al conectar con el servidor.');
            });
        }

        // 12. Movimiento automático entre cajas de código OTP
        function moveOtpFocus(curr, nextId, prevId) {
            if (curr.value.length === 1 && nextId) {
                const next = document.getElementById(nextId);
                if (next) next.focus();
            }
            if (curr.value.length === 0 && prevId && event && event.key === 'Backspace') {
                const prev = document.getElementById(prevId);
                if (prev) prev.focus();
            }
        }

        function autofillDevOtp() {
            if (!pendingOtpCode) return;
            const digits = pendingOtpCode.split('');
            for (let i = 1; i <= 6; i++) {
                const el = document.getElementById('otp' + i);
                if (el && digits[i-1]) el.value = digits[i-1];
            }
        }

        function startOtpCountdown() {
            clearInterval(otpCountdownTimer);
            otpSecondsLeft = 600;
            const timerEl = document.getElementById('otpCountdown');
            otpCountdownTimer = setInterval(() => {
                otpSecondsLeft--;
                if (otpSecondsLeft <= 0) {
                    clearInterval(otpCountdownTimer);
                    if (timerEl) timerEl.innerText = 'Expirado';
                    return;
                }
                const m = Math.floor(otpSecondsLeft / 60).toString().padStart(2, '0');
                const s = (otpSecondsLeft % 60).toString().padStart(2, '0');
                if (timerEl) timerEl.innerText = \`\${m}:\${s}\`;
            }, 1000);
        }

        // 13. Verificación de Código OTP
        function handleOTPSubmission(e) {
            e.preventDefault();
            let code = '';
            for (let i = 1; i <= 6; i++) {
                code += (document.getElementById('otp' + i).value || '');
            }

            const alertBox = document.getElementById('otpAlertBox');
            if (code.length !== 6) {
                alertBox.style.display = 'block';
                alertBox.style.background = 'rgba(239, 68, 68, 0.15)';
                alertBox.style.color = '#fca5a5';
                alertBox.innerText = 'Por favor completa los 6 dígitos del código.';
                return;
            }

            fetch('api/auth_onboarding.php?action=verify_otp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: registeredEmail, codigo_otp: code })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    clearInterval(otpCountdownTimer);
                    if (res.status === 'revision_perito') {
                        switchAuthFlow('perito_pending');
                    } else {
                        currentUser = res.user;
                        renderUserNavChip(currentUser);
                        closeAuthModal();
                        alert('🎉 ¡Cuenta verificada y activada con éxito! Disfrutas de 3 créditos gratuitos.');
                    }
                } else {
                    alertBox.style.display = 'block';
                    alertBox.style.background = 'rgba(239, 68, 68, 0.15)';
                    alertBox.style.border = '1px solid rgba(239, 68, 68, 0.3)';
                    alertBox.style.color = '#fca5a5';
                    alertBox.innerText = res.error || 'Código incorrecto.';
                    if (res.bloqueado) {
                        document.getElementById('otpAttemptsCount').innerText = '3 de 3 (BLOQUEADO)';
                        document.getElementById('otpAttemptsCount').style.color = '#ef4444';
                    }
                }
            })
            .catch(err => {
                alertBox.style.display = 'block';
                alertBox.style.color = '#fca5a5';
                alertBox.innerText = 'Error al verificar el código.';
            });
        }

        function resendSecurityOtp() {
            fetch('api/auth_onboarding.php?action=resend_otp', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: registeredEmail })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    pendingOtpCode = res.dev_otp;
                    document.getElementById('devOtpVal').innerText = pendingOtpCode;
                    startOtpCountdown();
                    alert('✓ Se ha generado y enviado un nuevo código OTP.');
                }
            });
        }

        // 14. Cerrar Sesión
        function handleUserLogout() {
            if (!confirm('¿Deseas cerrar tu sesión de Veritas Web?')) return;
            fetch('api/auth_onboarding.php?action=logout', { method: 'POST' })
                .then(r => r.json())
                .then(() => {
                    currentUser = null;
                    renderGuestNavButtons();
                });
        }

        // 15. INTERCEPTOR DE ANÁLISIS FORENSE: CONTROL DE CRÉDITOS & LÍMITES DE PLAN GRATUITO
        function verifyScanEligibility(onApprovedCallback) {
            // Si el usuario no ha iniciado sesión
            if (!currentUser) {
                openAuthModal('login');
                const loginAlert = document.getElementById('loginAlertBox');
                if (loginAlert) {
                    loginAlert.style.display = 'block';
                    loginAlert.style.background = 'rgba(56, 189, 248, 0.15)';
                    loginAlert.style.border = '1px solid rgba(56, 189, 248, 0.3)';
                    loginAlert.style.color = 'var(--cyan)';
                    loginAlert.innerText = 'ℹ️ Por favor inicia sesión o crea tu cuenta gratuita para ejecutar análisis forenses.';
                }
                return;
            }

            // Consumir crédito
            fetch('api/auth_onboarding.php?action=consume_credit', { method: 'POST' })
                .then(r => r.json())
                .then(res => {
                    if (res.allowed) {
                        if (res.plan === 'gratis') {
                            currentUser.creditos_restantes = res.creditos_restantes;
                            renderUserNavChip(currentUser);
                        }
                        // Proceder con el escaneo original
                        if (typeof onApprovedCallback === 'function') {
                            onApprovedCallback();
                        }
                    } else {
                        // Límite alcanzado o período vencido
                        openPlanLimitModal(res.reason, res.message);
                    }
                })
                .catch(err => {
                    // Fallback seguro
                    if (typeof onApprovedCallback === 'function') {
                        onApprovedCallback();
                    }
                });
        }

        function openPlanLimitModal(reason, msg) {
            const modal = document.getElementById('planLimitModal');
            if (msg) document.getElementById('planLimitMsg').innerText = msg;
            if (modal) modal.classList.add('active');
        }

        function closePlanLimitModal() {
            const modal = document.getElementById('planLimitModal');
            if (modal) modal.classList.remove('active');
        }

        function upgradeToProFromLimit() {
            closePlanLimitModal();
            if (typeof openCheckout === 'function') {
                openCheckout('Plan Profesional', '$29.000 COP');
            } else {
                switchTab('licensing');
            }
        }
`;

// Insert authJsLogic right after <script>
if (!content.includes('// SISTEMA INTEGRAL DE AUTENTICACIÓN, ONBOARDING, FICHAS Y CONTROL DE PLANES')) {
    content = content.replace('<script>', '<script>\n' + authJsLogic + '\n');
    console.log("✅ Added Auth JavaScript logic to index.html");
}

// 5. WRAP `analyzeRawMessage()` WITH `verifyScanEligibility`
const oldAnalyzeFn = `function analyzeRawMessage() {
            const sender = document.getElementById('rawSender').value.trim();`;

const wrappedAnalyzeFn = `function analyzeRawMessage() {
            verifyScanEligibility(() => {
                executeActualRawMessageScan();
            });
        }

        function executeActualRawMessageScan() {
            const sender = document.getElementById('rawSender').value.trim();`;

if (content.includes(oldAnalyzeFn)) {
    content = content.replace(oldAnalyzeFn, wrappedAnalyzeFn);
    console.log("✅ Wrapped analyzeRawMessage with verifyScanEligibility");
}

fs.writeFileSync(indexPath, content, 'utf8');
console.log("🎉 index.html successfully updated with Onboarding, AI Profile Cards, OTP, KYC and Credit Limit Control!");
