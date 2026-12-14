# 🐾 PetCare

Plataforma web para el cuidado de mascotas: los dueños llevan el perfil y el historial médico de sus mascotas y sacan turnos en veterinarias; los veterinarios gestionan su agenda y los historiales de sus pacientes; y un administrador supervisa todo el sistema.

Proyecto de tesis de **Ailén Barbagiovanni** y **Geronimo Ibañez** — Escuela Da Vinci, Buenos Aires (2026).

| | |
|---|---|
| 🌐 Web en producción | https://petcare-gnqq.onrender.com/ |
| 📱 App móvil (repositorio) | https://github.com/geroiba3/petcare-mobile-app |
| 💻 Este repositorio | https://github.com/geroiba3/petcare |

> La web está alojada en el plan gratuito de Render: si estuvo un rato sin uso, **la primera carga puede tardar hasta 1 minuto** en despertar.

---

## ✨ Funcionalidades

### Dueño de mascota
- Registro e inicio de sesión (correo y contraseña, o cuenta de Google).
- Alta, edición y baja de mascotas, con foto.
- **Historial médico** de cada mascota (vacunas, consultas, tratamientos, desparasitaciones, enfermedades) con descarga en **PDF**.
- Búsqueda de veterinarias con mapa y dirección, y **sacar turno** eligiendo veterinaria, profesional, día y horario libre.
- Turnos próximos y anteriores, cancelación y **agregar el turno al calendario**.
- Perfil con foto, cambio de datos y de contraseña.
- **Recordatorios por correo**: confirmación al agendar, recordatorio el día anterior y aviso cuando una vacuna o desparasitación está por vencer.

### Veterinario
- **Agenda** con los turnos pendientes y cierre de la consulta, que carga el registro en el historial de la mascota.
- **Mis pacientes**: acceso al historial solo de las mascotas que atendió.
- **Mi horario**: días y horas de atención.
- Agendar turnos para sus pacientes.

### Administrador
- Panel con resumen general.
- Gestión de **usuarios** (roles, activar o desactivar cuentas), **veterinarios** (asignación a una veterinaria), **veterinarias** (con ubicación en el mapa y validación para no repetirlas) y **mascotas**.

### Para todos los roles
- **Foro** de la comunidad con categorías (General, Salud, Alimentación y Comportamiento).

Cada rol ve únicamente las secciones que usa; las rutas están protegidas por rol.

---

## 🧱 Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.3 · Laravel 13 · Laravel Fortify (autenticación) · Laravel Socialite (Google) |
| Base de datos | Firebase Realtime Database (`kreait/laravel-firebase`) |
| Frontend | Blade · Bootstrap 5 · Vite |
| Correos | Brevo (API HTTP) mediante un transporte propio de Laravel |
| Mapas | OpenStreetMap / Leaflet |
| Despliegue | Docker + Render |
| App móvil | React Native · Expo (repositorio aparte) |

### Cómo se organizan los datos (Realtime Database)

| Nodo | Contenido |
|---|---|
| `usuarios` | Datos de cada usuario, rol (`user`, `vet`, `admin`) y estado `activo` |
| `mascotas/{usuario}/{id}` | Mascotas de cada dueño |
| `historial/{usuario}/{mascota}/{registro}` | Registros médicos |
| `turnos/{usuario}` y `turnos_pendientes` | Turnos del dueño y cola de la veterinaria |
| `agenda/{veterinario}/{fecha}/{hora}` | Horarios ocupados |
| `veterinarias` | Veterinarias, dirección y coordenadas |
| `foro` y `foro_respuestas` | Publicaciones y respuestas del foro |
| `recordatorios_enviados` | Control para no repetir correos de aviso |

---

## 🗂️ Estructura del proyecto

```
app/
  Auth/                    Proveedor de usuarios sobre Firebase
  Console/Commands/        petcare:enviar-recordatorios
  Http/Controllers/        Controladores de la web (Mascota, Turno, Historial, Foro, ...)
    Admin/                 Panel de administración
    Api/                   API REST de la app móvil
  Http/Middleware/         rol:..., firebase.token, solo.vet, solo.admin
  Mail/                    Transporte de Brevo y correo genérico de avisos
  Services/                Recordatorios, PDF del historial, calendario
resources/views/           Vistas Blade (auth, mascotas, turnos, historial, foro, admin, ...)
routes/
  web.php                  Rutas de la web
  api.php                  Rutas de la API móvil
  console.php              Tarea programada de recordatorios
deploy/                    Configuración de Apache y arranque para Docker
Dockerfile · render.yaml   Despliegue en Render
```

---

## 🚀 Puesta en marcha local

### Requisitos
- PHP **8.3** o superior con las extensiones habituales de Laravel (`mbstring`, `intl`, `zip`, `bcmath`, `dom`)
- [Composer](https://getcomposer.org/) 2
- Node.js 20 o superior y npm
- Un proyecto de **Firebase** con Realtime Database y un archivo de credenciales de cuenta de servicio

### Pasos

```bash
# 1. Clonar el repositorio
git clone https://github.com/geroiba3/petcare.git
cd petcare

# 2. Instalar dependencias
composer install
npm install

# 3. Crear el archivo de entorno y la clave de la aplicación
cp .env.example .env
php artisan key:generate

# 4. Compilar los estilos y scripts
npm run build

# 5. Levantar el servidor
php artisan serve
```

Después abrí http://localhost:8000.

### Variables de entorno

Completalas en tu archivo `.env` (nunca lo subas a GitHub).

| Variable | Para qué sirve |
|---|---|
| `APP_URL` | Dirección pública de la aplicación |
| `FIREBASE_DATABASE_URL` | URL de la Realtime Database |
| `FIREBASE_CREDENTIALS` | Ruta al archivo JSON de credenciales de Firebase |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Inicio de sesión con Google |
| `MAIL_MAILER` | `log` (los correos se escriben en el log) o `brevo` (envío real) |
| `BREVO_API_KEY` | Clave de la API de Brevo |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Remitente (debe coincidir con el remitente verificado en Brevo) |
| `CRON_TOKEN` | Clave de la dirección que dispara los recordatorios |
| `DISQUS_SHORTNAME` | (Opcional) comentarios de Disqus en las publicaciones del foro |

> 🔒 **Seguridad:** el archivo de credenciales de Firebase, el `.env` y las claves de Brevo y Google **no deben subirse al repositorio**. En Render se cargan como variables de entorno y *Secret Files*.

---

## ☁️ Despliegue en Render

El servicio se define en `render.yaml` y se construye con el `Dockerfile`. Cada `git push` a la rama `main` dispara un nuevo despliegue automático.

En el panel de Render hay que cargar a mano las variables marcadas como secretas (`APP_KEY`, `APP_URL`, `FIREBASE_DATABASE_URL`, `BREVO_API_KEY`, `CRON_TOKEN`, las de Google) y subir el archivo de credenciales de Firebase como *Secret File* en `/etc/secrets/firebase-credentials.json`. Para enviar correos reales, cambiá `MAIL_MAILER` a `brevo`.

---

## ✉️ Correos y recordatorios

PetCare envía correos a la dirección registrada del dueño:

1. **Turno agendado**: confirmación inmediata.
2. **Recordatorio de turno**: el día anterior.
3. **Vacunas y desparasitaciones**: avisos a los 30 y a los 7 días del vencimiento (no se envían si ya se registró una renovación).

La tarea corre todos los días a las 9:00 (hora de Buenos Aires):

- **Con scheduler propio:** `php artisan petcare:enviar-recordatorios`, programado en `routes/console.php`.
- **En Render (plan gratuito, sin scheduler):** un servicio externo como [cron-job.org](https://cron-job.org) llama una vez por día a `GET /tareas/recordatorios?token=<CRON_TOKEN>`.

Brevo se usa por su API HTTP porque el plan gratuito de Render bloquea el correo SMTP.

---

## 📱 API para la app móvil

La app móvil usa esta misma aplicación como servidor. Las rutas están en `routes/api.php` (prefijo `/api`):

- **Públicas:** `GET /api/ping`, `POST /api/login`, `POST /api/register`.
- **Con sesión** (`Authorization: Bearer <token de Firebase>`): perfil, mascotas e historial, turnos y disponibilidad, veterinarias y foro.
- **`/api/vet/*`:** agenda, pacientes, horario (solo veterinarios).
- **`/api/admin/*`:** usuarios y veterinarias (solo administradores).

El inicio de sesión devuelve un *custom token* de Firebase con el que la app abre sesión; luego envía el token de identidad en cada pedido.

---

## 🧪 Pruebas

La documentación del proyecto incluye los casos de prueba funcionales (planilla *Casos de prueba*), ejecutados manualmente sobre la web publicada. Los roles se prueban con un usuario de cada tipo: dueño, veterinario y administrador.

---

## 📚 Documentación

Propuesta de proyecto, requerimientos, casos de uso y de prueba, DER, diagrama de clases, arquitectura, componentes, Gantt y manual de usuario se entregan junto con el proyecto.

---

## 📄 Licencia

Proyecto educativo. Se construyó sobre [Laravel](https://laravel.com), publicado bajo la [licencia MIT](https://opensource.org/licenses/MIT).
