# ZylosX-STREAMING

Sistema de streaming de anime y multimedia desarrollado en PHP nativo.

## Tecnologías

- **Backend:** PHP 8.x, MySQL/MariaDB
- **Frontend:** JavaScript vanilla, CSS3 con variables (8 temas)
- **APIs:** Jikan (MyAnimeList), Iconify

## Funcionalidades

- Catálogo con filtros por tipo, género, estado, temporada y año
- Reproductor de video con selección de servidores
- Sistema de comentarios con editor enriquecido y reacciones
- Panel administrativo con CRUD completo
- Autenticación por roles (Super Admin, Senior Admin, Staff, Miembro)
- Integración con MyAnimeList para metadatos
- Tema personalizable (8 modos de color)

## Instalación

1. Clonar el repositorio en `htdocs`
2. Importar `database/zylosx.sql` a MySQL
3. Configurar credenciales en `config/db.php`
4. Acceder vía `http://localhost/ZylosX`

## Estructura

```
├── admin/          # Panel administrativo
├── ajax/           # Endpoints AJAX públicos
├── assets/         # CSS, JS, imágenes
├── config/         # Configuración de BD
├── includes/       # Funciones compartidas
├── views/          # Vistas del frontend
└── database/       # Esquema SQL
```

---

&copy; 2026 ZylosX. Desarrollado por una sola persona para fans.
