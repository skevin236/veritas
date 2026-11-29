# Veritas Web // PhishGuard AI
**Plataforma de Auditoría Heurística de Correo & Spam, Validación Institucional y Emisión de Dictámenes Periciales**

Stack: **Monolito MVC en PHP 8.x, MySQL InnoDB (PDO) & Agente Automatizado Node.js**  
Línea Gráfica: **Barracuda Email Protection & Cybersecurity SOC Theme**  
Fecha Límite: **6 de diciembre**

---

## 📁 Estructura Completa del Proyecto

```text
Desarrollo web/
├── api/                                # Endpoints REST y Webhooks transaccionales
│   ├── email_webhook.php               # Recepción automatizada de correos entrantes
│   ├── nequi_webhook.php               # Webhook para pasarela Nequi
│   ├── pdf_export.php                  # Endpoint de exportación de dictamen pericial
│   ├── scan_api.php                    # API REST JSON para análisis heurístico
│   └── wompi_webhook.php               # Webhook Wompi con validación SHA-256
├── assets/                             # Recursos estáticos del sistema
│   ├── css/
│   │   ├── dashboard.css               # Estilos del panel administrativo
│   │   ├── main.css                    # Estilos globales y consola SOC
│   │   └── variables.css               # Variables de color y tipografía
│   ├── img/                            # Iconos, marcas e insignias
│   └── js/
│       ├── admin.js                    # Lógica de administración y usuarios
│       ├── checkout_wompi.js           # Firma SHA-256 y widget Wompi
│       ├── nequi_widget.js             # Pasarela y botón Nequi
│       └── scanner.js                  # Lógica heurística y semáforo 0-100
├── config/                             # Configuración central
│   ├── config.php                      # Constantes globales, llaves API y WhatsApp
│   └── db.php                          # Conexión PDO MySQL InnoDB
├── controllers/                        # Controladores de la arquitectura MVC
│   ├── AuthController.php              # Login, registro, sesiones BCRYPT y RBAC
│   ├── ForensicController.php          # Telemetría IP/GeoIP, lista negra y peritajes
│   ├── PaymentController.php           # Pasarelas Wompi/Nequi y transacciones
│   └── ScanController.php              # Escáner heurístico y validación institucional
├── cron/                               # Tareas programadas en segundo plano
│   └── mail_agent.php                  # Agente de sondeo IMAP/POP3 en PHP CLI
├── models/                             # Capa de datos y motor de inferencia
│   ├── Brand.php                       # Lista Blanca de marcas oficiales
│   ├── HeuristicEngine.php             # Motor DNS, SPF/DKIM, GeoIP y auditoría DOM
│   ├── Payment.php                     # Gestión de transacciones PDO
│   ├── Report.php                      # Solicitudes de dictamen pericial
│   ├── ScanResult.php                  # Radicados VW-2026-XXXX y telemetría
│   └── User.php                        # Usuarios y control de acceso por roles
├── reports_pdf/                        # Almacén de dictámenes forenses generados
├── sql/
│   └── schema.sql                      # Script DDL de tablas InnoDB e inserts semilla
├── views/                              # Vistas modulares de presentación
│   ├── admin/                          # Vistas del perfil Administrador
│   │   ├── dashboard.php
│   │   ├── sales.php
│   │   └── users.php
│   ├── analyst/                        # Vistas del perfil Analista Forense
│   │   ├── pdf_template.php
│   │   └── threats.php
│   ├── client/                         # Vistas del perfil Cliente
│   │   ├── checkout_planes.php
│   │   └── home.php
│   └── layouts/                        # Encabezados y pies de página compartidos
│       ├── footer.php
│       └── header.php
├── agent.js                            # Daemon Node.js de monitoreo continuo de correo
├── ejecutar_agente.bat                 # Lanzador en 1 clic para Windows del Agente
├── index.html                          # Aplicación web interactiva completa (Barracuda UI + Sentinel AI)
├── index.php                           # Controlador frontal y enrutador MVC (PHP)
├── .gitignore                          # Exclusiones de control de versiones
└── README.md                           # Documentación técnica del proyecto
```

---

## 🚀 Formas de Ejecución

### Opción 1: Visualización Inmediata en Navegador (Recomendada)
- Haga doble clic sobre **`index.html`** para abrir la aplicación directamente en su navegador (**Opera GX**, Chrome o Edge).
- **Incluye:**
  - Estética **Barracuda Email Protection** (Dark Cyber Navy `#001428`, Electric Cyan `#00a4e4`).
  - **Muñequito Agente IA ("Sentinel AI")** interactivo en la esquina inferior derecha: atención al cliente 24/7, soporte, y comparador de correos oficial vs falso.
  - Consola SOC con simulación de llegada de correos sospechosos en vivo.
  - Bandeja interactiva con cuarentena de correos y descarga de dictámenes periciales PDF con sello SHA-256.
  - Modal de activación para la **Prueba Gratuita de 5 Días ($0 COP)** y pasarelas de pago.

### Opción 2: Ejecución del Agente Daemon en Windows
- Haga doble clic en el archivo **`ejecutar_agente.bat`**.
- Se abrirá la consola de Node.js monitoreando periódicamente la bandeja de entrada y spam, analizando cabeceras y detectando ataques de suplantación en segundo plano.

### Opción 3: Despliegue con Servidor Local (XAMPP / Laragon / PHP 8.x)
1. **Base de Datos MySQL:**
   - Inicie el servicio **MySQL** en su panel de XAMPP o Laragon.
   - Abra phpMyAdmin (`http://localhost/phpmyadmin`) e importe el script:
     ```sql
     sql/schema.sql
     ```
   - Esto creará la base de datos `veritas_db` con todas las tablas InnoDB, planes (incluyendo la Prueba Gratis de 5 Días), marcas protegidas y usuarios de prueba.

2. **Configuración (`config/config.php`):**
   - Verifique sus credenciales de MySQL (por defecto usuario `root` sin contraseña en el puerto `3306`).

3. **Acceso Web:**
   - Con XAMPP/Laragon: `http://localhost/Desarrollo%20web/index.php`
   - O con el servidor integrado de PHP:
     ```bash
     php -S localhost:8000
     ```

---

## 🔑 Credenciales de Acceso Semilla

| Perfil | Correo Institucional | Contraseña | Rol / Alcance |
|---|---|---|---|
| **Administrador** | `admin@veritasweb.co` | `Admin123*` | Control total, métricas de ventas, lista blanca de marcas y gestión de usuarios. |
| **Analista Forense** | `analista@veritasweb.co` | `Analista123*` | Telemetría completa (IP pública, GeoIP, ASN), auditoría DOM, bloqueo de sitios y emisión de peritajes PDF. |
| **Cliente** | `cliente@veritasweb.co` | `Cliente123*` | Monitoreo de correo, prueba gratis, planes comerciales y solicitud formal de dictámenes. |

---

## 🛡️ Características Principales Implementadas

1. **Auditoría Heurística de Correos y Spam (Sustitución de URL manual):**
   - Monitoreo continuo de remitentes y análisis de cabeceras SPF, DKIM y DMARC.
   - Detección de homoglyphs y typosquatting (ej. reemplazo de letras por números como `banc0lombia` o dominios offshore `.xyz`, `.ru`).
   - Semáforo de riesgo (0 a 100): Seguro (0-25), Sospechoso (26-69) y Crítico (70-100).

2. **Muñequito Agente IA ("Sentinel AI"):**
   - Avatar interactivo animado que se comprime ("espicha") al hacerle clic.
   - Chatbot de atención al cliente 24/7 con protocolo de emergencia si el usuario hizo clic en un enlace falso.
   - **Comparador Heurístico Cruzado:** Compara en tiempo real un correo oficial contra uno falso, mostrando las discrepancias de seguridad en una tabla visual.

3. **Planes Comerciales y Prueba Gratuita:**
   - **Prueba Gratis (5 Días) — $0 COP:** 1 correo protegido, 3 dictámenes periciales, sin tarjeta de crédito.
   - **Plan Básico — $29.900 COP / mes:** 1 cuenta, 10 dictámenes periciales en PDF, soporte por WhatsApp.
   - **Plan Profesional — $89.900 COP / mes:** Hasta 5 correos, 50 dictámenes forenses, telemetría IP y GeoIP.

4. **Dictamen Forense con Validez Pericial:**
   - Radicado formal único (`VW-2026-XXXX`).
   - Resguardo de cadena de custodia y firma de integridad SHA-256.
   - Formato listo para impresión y guardado en PDF para radicar denuncias ante el CAI Virtual.
