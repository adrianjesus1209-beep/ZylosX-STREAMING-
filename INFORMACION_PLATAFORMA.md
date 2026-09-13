# ZylosX — Información General de la Plataforma

## Presentación

ZylosX es una plataforma de streaming de anime y multimedia desarrollada en PHP nativo, diseñada para ofrecer a los fanáticos del entretenimiento una experiencia completa en un solo lugar. La plataforma integra un catálogo amplio y filtrable, un reproductor de video con múltiples servidores, listas personales de seguimiento, un sistema de comunidad con comentarios enriquecidos y notificaciones, así como un panel administrativo robusto para la gestión de todo el contenido.

El proyecto se construye con un enfoque de desarrollo orientado a la comunidad: toda la experiencia gira en torno a la facilidad de uso, la personalización visual y la administración centralizada del contenido audiovisual.

## Información del Repositorio

- **Nombre del proyecto:** ZylosX-STREAMING
- **Enlace del repositorio:** https://github.com/adrianjesus1209-beep/ZylosX-STREAMING-
- **Rama principal:** `main`
- **Tecnologías principales:** PHP 8.x, MySQL/MariaDB, JavaScript vanilla, CSS3

El repositorio contiene todo el código fuente de la plataforma, incluido el panel administrativo, los servicios de consulta, las vistas del frontend y el esquema de base de datos necesario para su despliegue.

## Planteamiento General

La plataforma nace con la intención de convertirse en el punto de encuentro definitivo para los aficionados del anime y la multimedia. Su planteamiento se sustenta en cinco pilares fundamentales:

1. **Catálogo centralizado:** Un extenso acervo de contenido clasificado por tipo (anime, película, serie, manga, cómic y libro), con filtros avanzados por género, estado, temporada, año y día de emisión, además de un buscador inteligente que prioriza los resultados según la relevancia del título.

2. **Reproductor integral:** Cada episodio puede ser visualizado a través de distintos servidores de video configurados por el equipo administrativo, garantizando redundancia y disponibilidad. El sistema registra además el progreso de visualización de cada usuario, permitiendo continuar donde se quedó.

3. **Comunidad activa:** Los usuarios pueden comentar cada obra o episodio, responder a otros comentarios formando hilos de conversación, adjuntar imágenes, aplicar formato enriquecido y reaccionar con distintos emotes. Cada interacción genera notificaciones automáticas entre los participantes.

4. **Personalización y cuentas:** El sistema cuenta con registro y autenticación de usuarios, roles jerárquicos (Super Admin, Senior Admin, Staff y Miembro), listas personales de seguimiento y hasta ocho temas visuales personalizables que transforman por completo la experiencia.

5. **Administración profesional:** Un panel de control permite gestionar el contenido, los episodios y sus enlaces, el carrusel principal de la portada, los usuarios y sus permisos, los servidores de video, los temas visuales, los enlaces de redes sociales y la configuración general de la plataforma.

## Base de Datos

El sistema se sustenta sobre una base de datos relacional en MySQL/MariaDB compuesta por dieciséis tablas, organizadas en torno a tres grandes bloques: el catálogo de contenido, la comunidad de usuarios y la configuración del sistema. El siguiente diagrama representa gráficamente la estructura de datos y las relaciones entre las entidades.

> **Espacio para la captura del diagrama de la base de datos.**
> *(Insertar aquí la imagen del diagrama de la base de datos `zylosx`, donde se aprecian las dieciséis tablas y sus conexiones con sus llaves primarias y foráneas).*

![Diagrama de la base de datos](ruta-de-la-captura.png)

### Explicación del diagrama y sus conexiones

Observando el diagrama, el corazón de toda la plataforma es la tabla **content**, que representa el catálogo. En ella se almacena cada obra con su título, título alternativo, descripción, imágenes de portada y banner, tipo, categoría, estado, año de estreno, día y hora de emisión, calificación, duración, director y número total de episodios. De esta tabla parte la primera gran conexión: una relación de uno a muchos hacia la tabla **episodes**. Cada contenido puede tener muchos episodios, y cada episodio pertenece a un único contenido. Esta relación es de carácter integral, pues si una obra es eliminada del catálogo, todos sus episodios se eliminan automáticamente con ella.

A su vez, la tabla **episodes** se conecta en dos direcciones. La primera, hacia la tabla **episode_links**, que almacena los distintos enlaces de reproducción de cada episodio agrupados por servidor e idioma. Esta conexión es también de uno a muchos: un episodio puede tener múltiples enlaces de video, de modo que si el episodio desaparece, sus enlaces lo acompañan. La segunda conexión de los episodios apunta hacia la tabla **episode_seen**, una tabla de relación entre episodios y usuarios que registra qué episodios ha visto cada usuario y cuándo. Esta conexión es de muchos a muchos: un usuario puede tener varios episodios vistos y cada episodio puede ser visto por muchos usuarios, conectando así el catálogo con el perfil de cada miembro.

El segundo bloque del diagrama corresponde a la comunidad y se articula alrededor de la tabla **users**, el registro de todos los miembros de la plataforma. De ella parten varias ramas. La más visible es la conexión hacia **comments**: cada usuario puede publicar muchos comentarios y cada comentario pertenece a un único usuario. La tabla de comentarios se relaciona además con el contenido y los episodios, permitiendo que un comentario se asocie a una obra completa o a un episodio concreto. Pero su característica más interesante es su conexión consigo misma: el campo de comentario padre hace referencia a otro comentario, formando así los hilos de respuestas que se observan en el diagrama como una relación autoreferenciada.

Sobre los comentarios se apoyan tres tablas más. La tabla **comment_media** guarda las imágenes que acompañan a cada comentario, con una relación de uno a muchos. La tabla **comment_reactions** registra las reacciones de los usuarios a los comentarios, siendo una conexión que une a usuarios y comentarios, con la particularidad de que un usuario solo puede reaccionar una vez por comentario, tal como se aprecia en la restricción única del diagrama. Junto a ellas convive la tabla **comment_likes**, que cumple la misma función para los "me gusta" clásicos y se conserva como registro del sistema anterior de reacciones.

Completando el bloque comunitario, el diagrama muestra la tabla **notifications** como un puente central. Esta tabla se conecta con los usuarios en dos ocasiones: una como destinatario de la notificación y otra como remitente, indicando quién generó la interacción. Además se enlaza con los comentarios, el contenido y los episodios, de manera que una notificación siempre apunta al contexto exacto de la acción que la originó, ya sea una respuesta, una reacción o un aviso del sistema.

El tercer bloque del diagrama conecta a los usuarios con el catálogo a través de la tabla **user_lists**. Esta es otra relación de muchos a muchos: un usuario puede agregar muchas obras a sus listas y una obra puede estar presente en las listas de muchos usuarios. La tabla intermedia guarda el estado de seguimiento (viendo, por ver, completado, en pausa o descartado), el episodio actual, la calificación personal y las notas del usuario, uniendo de forma práctica los dos grandes bloques anteriores.

Finalmente, el diagrama muestra un conjunto de tablas de configuración que no dependen del resto y se representan de forma aislada: **settings**, que almacena la configuración general de la plataforma; **themes**, con los temas visuales disponibles y sus imágenes de vista previa; **video_servers**, que define los servidores de reproducción habilitados; **social_links**, con los enlaces a las redes sociales de la plataforma; y **hero_banners**, que gestiona el carrusel principal de la página de inicio, vinculado de forma indirecta al catálogo mediante la dirección de enlace de cada banner.

En conjunto, el diagrama refleja un diseño de datos coherente y centralizado, donde el contenido y los usuarios son los dos ejes principales y todo lo demás —episodios, comentarios, listas, notificaciones y configuración— se conecta a ellos mediante llaves foráneas que garantizan la integridad de la información.

## Cierre

ZylosX se plantea como una plataforma en constante crecimiento, concebida por una sola persona para la comunidad de fans. Su arquitectura modular, su catálogo gestionable y su enfoque en la experiencia del usuario la posicionan como una alternativa sólida dentro del ecosistema de streaming de anime.

---

&copy; 2026 ZylosX. Desarrollado por una sola persona para fans.
