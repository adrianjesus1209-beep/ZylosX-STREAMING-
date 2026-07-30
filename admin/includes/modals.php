<!-- admin/includes/modals.php -->
<!-- Global Confirmation Modal -->
<div id="confirm-overlay" class="overlay-container">
    <div class="overlay-content confirm-modal-content">
        <div class="confirm-modal-body">
            <div id="confirm-icon-wrapper" class="confirm-icon-wrapper">
                <i id="confirm-action-icon" class="fas fa-question"></i>
            </div>
            <h2 id="confirm-modal-title" class="confirm-title">¿Estás seguro?</h2>
            <p id="confirm-modal-text" class="confirm-text">Esta acción no se puede deshacer.</p>
            <div class="confirm-btns">
                <button type="button" class="btn-admin btn-admin-secondary" onclick="closeConfirmModal()">Cancelar</button>
                <button type="button" id="btn-confirm-action" class="btn-admin btn-admin-primary">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<!-- Global Toast Notification -->
<div id="admin-toast" class="admin-toast">
    <i id="toast-icon" class="fas fa-check-circle"></i>
    <span id="toast-message">Cargando...</span>
</div>

<style>
/* Robustness overrides for the modal */
.overlay-content.confirm-modal-content {
    z-index: 10001;
    pointer-events: auto !important;
}
.confirm-btns button {
    pointer-events: auto !important;
    cursor: pointer !important;
}
</style>

<script>
let pendingConfirmCallback = null;

function showConfirmModal(options) {
    const overlay = document.getElementById('confirm-overlay');
    const iconWrapper = document.getElementById('confirm-icon-wrapper');
    const icon = document.getElementById('confirm-action-icon');
    const title = document.getElementById('confirm-modal-title');
    const text = document.getElementById('confirm-modal-text');
    const confirmBtn = document.getElementById('btn-confirm-action');

    // Reset classes
    iconWrapper.className = 'confirm-icon-wrapper ' + (options.typeClass || 'confirm-icon-info');
    icon.className = 'fas ' + (options.icon || 'fa-question');
    title.innerText = options.title || '¿Estás seguro?';
    text.innerHTML = options.text || 'Esta acción no se puede deshacer.';
    
    confirmBtn.innerText = options.confirmText || 'Confirmar';
    confirmBtn.className = 'btn-admin ' + (options.btnClass || 'btn-admin-primary');

    pendingConfirmCallback = options.onConfirm;
    const cancelBtn = overlay.querySelector('.btn-admin-secondary');

    // Use a fresh listener to avoid issues with onclick property overwrites
    const handleConfirm = (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (pendingConfirmCallback) pendingConfirmCallback();
        closeConfirmModal();
        confirmBtn.removeEventListener('click', handleConfirm);
    };

    const handleCancel = (e) => {
        e.preventDefault();
        e.stopPropagation();
        closeConfirmModal();
        cancelBtn.removeEventListener('click', handleCancel);
    };

    confirmBtn.removeEventListener('click', handleConfirm);
    confirmBtn.addEventListener('click', handleConfirm);

    cancelBtn.removeEventListener('click', handleCancel);
    cancelBtn.addEventListener('click', handleCancel);

    overlay.style.display = 'flex';
}

function closeConfirmModal() {
    const overlay = document.getElementById('confirm-overlay');
    if (!overlay) return;
    
    overlay.style.display = 'none';
    pendingConfirmCallback = null;
    
    window.dispatchEvent(new CustomEvent('confirmModalClosed', {
        detail: { timestamp: Date.now() }
    }));
}

function showToast(message, type = 'success') {
    const toast = document.getElementById('admin-toast');
    if (!toast) return;
    
    const icon = document.getElementById('toast-icon');
    const msg = document.getElementById('toast-message');

    toast.className = `admin-toast admin-toast-${type} show`;
    msg.innerText = message;
    icon.className = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle';

    setTimeout(() => {
        toast.classList.remove('show');
    }, 4000);
}

// Help Modal Functions
function showHelpModal() {
    const overlay = document.getElementById('help-overlay');
    if (overlay) overlay.style.display = 'flex';
}

function closeHelpModal() {
    const overlay = document.getElementById('help-overlay');
    if (overlay) overlay.style.display = 'none';
}

// Admin Guides (Professional Soft UI)
const adminGuides = {
    dashboard: {
        title: 'Panel Analítico Principal',
        subtitle: 'Resumen de métricas y actividad en tiempo real',
        icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>`,
        body: `
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg> Accesos Rápidos (Métricas)</h3>
                <p>Las tarjetas superiores muestran variables clave y actúan como accesos rápidos:</p>
                <ul style="margin: 8px 0 0 15px; font-size: 0.85rem; color: var(--admin-text-muted);">
                    <li style="margin-bottom: 5px;"><strong>Tráfico:</strong> Espectadores activos navegando por el sitio en este instante.</li>
                    <li style="margin-bottom: 5px;"><strong>Nuevos Registros:</strong> Muestra altas recientes de las últimas 24h. Clic para ir a <em>Usuarios</em>.</li>
                    <li style="margin-bottom: 5px;"><strong>Nuevos Títulos (24h):</strong> Contador exacto de obras introducidas hoy. Clic para ir a <em>Contenido</em>.</li>
                </ul>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg> Salud del Sistema</h3>
                <p style="margin-bottom: 5px;"><strong>Carga del Servidor:</strong> Refleja el porcentaje de consumo de hardware. Si supera el 80% continuamente, los usuarios experimentarán demoras o caídas.</p>
                <p><strong>Estado DDBB:</strong> Valida que hay conexión activa y saludable con las bases de datos de MySQL.</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20v-6M6 20V10M18 20V4"/></svg> Actividad Reciente del Staff</h3>
                <p>Muestra rotativamente los últimos 10 títulos subidos al sitio por orden cronológico. El listado tiene desplazamiento (scroll) vertical automático cuando sobrepasa su altura visual, desplazando títulos antiguos para dar paso visual a los más recientes.</p>
            </div>
        `
    },
    content: {
        title: 'Gestión de Catálogo y Nomenclatura',
        subtitle: 'Administración de librerías relacionales y metadatos estructurales',
        icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/></svg>`,
        body: `
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg> Barra Superior y Filtros</h3>
                <p style="margin-bottom: 5px;"><strong>Buscador:</strong> Escribe para encontrar obras al instante.</p>
                <p style="margin-bottom: 5px;"><strong>Desplegables:</strong> Filtra la tabla visible por Temporada, Tipo o Estado.</p>
                <p style="margin-bottom: 5px;"><strong>Icono Ajustes (Filtros):</strong> Menú extendido de filtros secundarios.</p>
                <p><strong>Botón [+ Nuevo Título]:</strong> Abre el formulario para registrar una obra desde cero (se guardará inicialmente siempre como Borrador).</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Pestañas Centrales</h3>
                <p style="margin-bottom: 5px;"><strong>Publicados:</strong> Listado del contenido que los usuarios SÍ ven en la web.</p>
                <p><strong>Borradores:</strong> Obras en preparación, ocultas o retenidas.</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg> Acciones de la Tabla</h3>
                <p style="margin-bottom: 5px;"><strong>Ojo / Cohete:</strong> Manda un título a Borradores (ocultar) o al listado Público.</p>
                <p style="margin-bottom: 5px;"><strong>Icono Lista (Episodios):</strong> Administrar videos y links del título en cuestión.</p>
                <p style="margin-bottom: 5px;"><strong>Icono Lápiz (Editar):</strong> Permite corregir posters, sinopsis o fechas de la obra.</p>
                <p><strong>Icono Basura (Borradores):</strong> Eliminará la obra y sus episodios para siempre.</p>
            </div>
        `
    },
    episodes: {
        title: 'Módulo de Secuencialidad y Emisión',
        subtitle: 'Control estricto de fuentes asíncronas y numeración',
        icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>`,
        body: `
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg> Nomenclatura Estricta (Gestión de Series)</h3>
                <p>Al agregar sub-componentes (Episodios), mantenga coherencia binaria. La inserción de valores alfanuméricos en un campo "Número" provocará fallos fatales en iteraciones tipo "Próximo Episodio".</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg> Infraestructura Multilink (Redundancia de Nodos)</h3>
                <p>Configure tolerancia a fallos. Se requiere la asignación de mínimo dos (2) URI (Iframes) por registro, mapeados a hosts globales pre-autorizados (DoodStream, Filemoon). Identificadores huérfanos causarán pantalla negra en el frontend del cliente.</p>
            </div>
        `
    },
    users: {
        title: 'Control Perimetral y Taxonomía Humana',
        subtitle: 'Administración de privilegios, escalamiento de roles y bloqueos',
        icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>`,
        body: `
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg> Jerarquía Estricta de Niveles Operativos</h3>
                <p>La mutación de roles exige autorización superior (Principio de Mínimo Privilegio). Considere: Super Admin (Acceso Total + DDBB), Senior Admin (Edición de Contenido Completo), Staff (Solo Inserción Limitada y Subida Asíncrona).</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Acceso y Supervisión de Sesiones (Membresías)</h3>
                <p>Audite marcadores temporales "Último Acceso". Cuentas zombis (>120 días inactivas sin suscripción) corren script de purga automatizado. Indicador VIP otorga desvío condicional de scripts publicitarios en fachada pre-rendering.</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg> Protocolo de Aislamiento (Lista Negra)</h3>
                <p>Herramienta absoluta. Destierra identificadores al panel de bloqueos. Activar sólo ante violaciones de Términos de Servicio (Ataque DDoS, scraping). Una cuenta baneada arrojará Código HTTP 403 (Forbidden).</p>
            </div>
        `
    },
    hero: {
        title: 'Sistema de Impacto Frontal (Carrusel Central)',
        subtitle: 'Optimización neuromarketing y jerarquización de portada',
        icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>`,
        body: `
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Algoritmo de Rotación Finitio</h3>
                <p>La sobrecarga visual incrementa latencia y "Bounce Rate". Mantenga el slot Límite Máximo Técnico (5 unidades). Requiere inyección gráfica en aspecto cinemático (16:9 ultra wide, bajo peso).</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="5" width="22" height="14" rx="7" ry="7"/><circle cx="16" cy="12" r="3"/></svg> Alternancia Fluida Activo/Inactivo</h3>
                <p>Operación de conmutación instantánea. No elimine componentes hero inyectados; utilice el interruptor logarítmico para deshabilitación temporal (Ej. Cambios estacionales). Los identificadores numéricos alteran la posición de array (Z-index temporal).</p>
            </div>
        `
    },
    themes: {
        title: 'Módulo de Componentes Estéticos (Themes)',
        subtitle: 'Manipulación de estilos CSS dinámicos en DOM global',
        icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="M2 2l5 5"/></svg>`,
        body: `
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg> Transmutación de Entorno Colorimétrico</h3>
                <p>Inyección global de variables relacionales Hexadecimales vía sistema de base de datos a un archivo CSS transducido cacheado. Evite colores brillantes (R>200, G>200, B>200) como color principal de fondo (Quema pantallas e interfiere lectura continuada).</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg> Ajustes de Radio Tipográfico e Interfaz</h3>
                <p>Modificación del CSS global estructural. El deslizador de "redondez" (Border-Radius variable real) define desde estético Metro (Agresivo Cuadrado) hasta Modern Glass (Bordes limados altos - recomendado 16/20px). Selección estricta y funcional de tipografías web seguras (ej. Inter o Roboto).</p>
            </div>
        `
    },
    settings: {
        title: 'Configuración Paramétrica del Núcleo (Core Settings)',
        subtitle: 'Asignación de variables estáticas y control externo',
        icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1-2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>`,
        body: `
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="2" y1="14" x2="6" y2="14"/><line x1="10" y1="12" x2="14" y2="12"/><line x1="18" y1="16" x2="22" y2="16"/></svg> Variables del Sistema Base y Enlaces Redes</h3>
                <p>Las configuraciones maestras requieren verificación cruzada pre-confirmación. Servidores de vídeo eliminados ocasionan truncado de arrays en subida. Mantenga la nomenclatura estricta en el registro de Social Links o provocará errores 404 (Not Found).</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Restricciones Generales</h3>
                <p>Alteraciones en los nombres de sitio web tienen impacto indirecto y global en etiquetas SEO Titles e indexación SERP dinámica. Úselo estricamente en migraciones corporativas.</p>
            </div>
        `
    },
    media_help: {
        title: 'Guía de Obtención de Enlaces Multimedia',
        subtitle: 'Instrucciones precisas para portadas, banners y tráilers',
        icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>`,
        body: `
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg> 1. URL del Poster Oficial</h3>
                <p>Ve a sitios como <strong>MyAnimeList.net</strong> o AniList. Busca el anime que vas a subir, haz clic derecho sobre la imagen principal de portada y selecciona la opción <em>"Copiar dirección de la imagen"</em>.</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/></svg> 2. URL del Banner (Fondo)</h3>
                <p>El banner es el gran fondo decorativo horizontal. Puedes subir la imagen a sitios como <strong>imgbb.com</strong> y extraer su enlace directo. <br><br><strong style="color:var(--admin-accent);">Consejo automatizado:</strong> Si no tienes uno, simplemente deja el campo de texto vacío. El sistema inteligente usará la URL de tu póster oficial y lo expandirá desenfocadado para crear un fondo genial sin que tengas que hacer nada.</p>
            </div>
            <div class="guide-step">
                <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg> 3. Tráiler (YouTube o WebM)</h3>
                <p>Si buscas profesionalismo y servidores limpios sin anuncios, ve a <strong>AnimeThemes.moe</strong>, busca el nombre del proyecto, haz clic derecho sobre el Opening en su reproductor y pon <em>"Copiar dirección del video"</em>. El sistema reproducirá el archivo .webm o .mp4 nativamente.</p>
            </div>
        `
    }
};

function openAdminGuide(sectionId) {
    const guide = adminGuides[sectionId];
    if (!guide) return;
    
    document.getElementById('guide-section-icon').innerHTML = guide.icon;
    document.getElementById('guide-title').innerText = guide.title;
    document.getElementById('guide-subtitle').innerText = guide.subtitle;
    document.getElementById('guide-content-body').innerHTML = guide.body;
    
    const overlay = document.getElementById('admin-guide-overlay');
    overlay.classList.add('active');
}

function closeAdminGuide() {
    document.getElementById('admin-guide-overlay').classList.remove('active');
}
</script>

<!-- Admin Guide Off-canvas Structure -->
<div id="admin-guide-overlay" class="guide-overlay" onclick="if(event.target == this) closeAdminGuide()">
    <div class="guide-panel">
        <div class="guide-header">
            <div class="guide-icon-box" id="guide-section-icon"></div>
            <div class="guide-header-text">
                <h2 id="guide-title">Módulo de Ayuda</h2>
                <p id="guide-subtitle">Documentación técnica oficial.</p>
            </div>
            <button class="guide-close" onclick="closeAdminGuide()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="guide-content" id="guide-content-body"></div>
        <div class="guide-footer">
            <button class="btn-guide-close" onclick="closeAdminGuide()">Finalizar Consulta</button>
        </div>
    </div>
</div>

<!-- Help Modal Structure (Legacy/Roles) -->
<div id="help-overlay" class="overlay-container" onclick="if(event.target == this) closeHelpModal()">
    <div class="overlay-content help-modal-content">
        <button type="button" class="help-modal-close" onclick="closeHelpModal()">&times;</button>
        <div class="help-modal-header">
            <i class="fas fa-info-circle" style="display:none"></i>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:48px; height:48px; color:#2e86de; margin-bottom:1rem;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <h2>Guía de Roles Administrativos</h2>
            <p>Conoce las capacidades y responsabilidades de cada rango.</p>
        </div>
        <div class="help-modal-grid">
            <div class="help-card role-super">
                <div class="role-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:24px; height:24px;"><path d="M2 20s3-3 3-5V7l7-4 7 4v8s0 2 3 5v0H2z"/></svg>
                </div>
                <div class="role-desc">
                    <h3>Super Admin</h3>
                    <p>Control total del sistema. Gestiona configuraciones críticas, temas de la web y control total sobre todos los usuarios y rangos.</p>
                </div>
            </div>
            <div class="help-card role-senior">
                <div class="role-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:24px; height:24px;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div class="role-desc">
                    <h3>Senior Admin</h3>
                    <p>Administración avanzada. Puede gestionar todo el contenido (series, películas, episodios) y moderar usuarios con limitaciones de jerarquía.</p>
                </div>
            </div>
            <div class="help-card role-staff">
                <div class="role-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:24px; height:24px;"><path d="M16 21v-2a4 4 0 0 0-3-3.87M11 15v5m-4-5l1-4m0 0l-5-5m5 5l5-5"/></svg>
                </div>
                <div class="role-desc">
                    <h3>Staff / Subidor</h3>
                    <p>Gestor de contenido. Encargado de subir nuevos animes, editar información de películas/series y añadir episodios.</p>
                </div>
            </div>
            <div class="help-card role-member">
                <div class="role-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:24px; height:24px;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <div class="role-desc">
                    <h3>Miembro</h3>
                    <p>Usuario estándar de la plataforma con acceso a las funciones básicas y visualización de contenido.</p>
                </div>
            </div>
        </div>
    </div>
</div>

