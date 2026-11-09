-- =====================================================================
-- Café Huasteca · Esquema y datos iniciales (MySQL 8 / MariaDB 10.4+)
-- Importar:  C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\cafe_huasteca.sql
--            o phpMyAdmin > Importar.
-- ATENCIÓN: vuelve a crear las tablas (borra los datos existentes).
-- Los precios, cupones y costos de envío son DEMOSTRATIVOS y se editan desde /admin/.
-- =====================================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS cafe_huasteca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafe_huasteca;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS comentarios, opiniones_sitio, pagos, pedido_detalle, pedido_historial, pedidos, presentaciones, resenas, productos,
  password_resets, intentos_login, usuarios, cupones, metodos_envio, blog_posts, suscriptores,
  ticket_mensajes, ticket_historial, tickets, mejoras, metricas_rum;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- Catálogo
CREATE TABLE productos (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  slug              VARCHAR(120) NOT NULL UNIQUE,
  nombre            VARCHAR(120) NOT NULL,
  descripcion       VARCHAR(300) NOT NULL,
  descripcion_larga TEXT NULL,
  notas             VARCHAR(200) NOT NULL DEFAULT '',
  tueste            ENUM('Claro','Medio','Oscuro','Variado') NOT NULL DEFAULT 'Medio',
  categoria         VARCHAR(60) NOT NULL DEFAULT 'Café en grano o molido',
  imagen            VARCHAR(160) NOT NULL DEFAULT '',
  galeria           TEXT NULL,                      -- JSON: ["images/x.webp", ...]
  meta_title        VARCHAR(70) NULL,
  meta_description  VARCHAR(160) NULL,
  ventas            INT NOT NULL DEFAULT 0,         -- unidades vendidas (popularidad real)
  destacado         TINYINT(1) NOT NULL DEFAULT 0,
  activo            TINYINT(1) NOT NULL DEFAULT 1,
  orden             INT NOT NULL DEFAULT 0,
  creado            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE presentaciones (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  etiqueta    VARCHAR(30) NOT NULL,                 -- "250 g"
  gramos      INT NOT NULL,
  precio      DECIMAL(10,2) NOT NULL,
  stock       INT NOT NULL DEFAULT 0,
  orden       INT NOT NULL DEFAULT 0,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
  CHECK (precio >= 0), CHECK (stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Usuarios
CREATE TABLE usuarios (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(120) NOT NULL,
  correo         VARCHAR(190) NOT NULL UNIQUE,
  telefono       VARCHAR(20) NOT NULL DEFAULT '',
  direccion      VARCHAR(255) NOT NULL DEFAULT '',
  cp             VARCHAR(5) NOT NULL DEFAULT '',
  ciudad         VARCHAR(80) NOT NULL DEFAULT '',
  estado         VARCHAR(60) NOT NULL DEFAULT '',
  contrasena     VARCHAR(255) NOT NULL,             -- password_hash() (bcrypt)
  rol            ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  creado         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ultimo_acceso  DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id  INT NOT NULL,
  token_hash  CHAR(64) NOT NULL UNIQUE,             -- SHA-256 del token; el token real solo viaja por correo
  expira      DATETIME NOT NULL,
  usado       TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE intentos_login (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  ip      VARCHAR(45) NOT NULL,
  correo  VARCHAR(190) NOT NULL,
  creado  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, creado), INDEX (correo, creado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Ventas
CREATE TABLE cupones (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  codigo         VARCHAR(30) NOT NULL UNIQUE,
  descripcion    VARCHAR(160) NOT NULL DEFAULT '',
  tipo           ENUM('porcentaje','monto') NOT NULL DEFAULT 'porcentaje',
  valor          DECIMAL(10,2) NOT NULL,
  minimo         DECIMAL(10,2) NOT NULL DEFAULT 0,
  usos_max       INT NULL,
  usos           INT NOT NULL DEFAULT 0,
  vigente_hasta  DATE NULL,
  activo         TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metodos_envio (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  clave         VARCHAR(30) NOT NULL UNIQUE,
  nombre        VARCHAR(80) NOT NULL,
  descripcion   VARCHAR(160) NOT NULL DEFAULT '',
  costo         DECIMAL(10,2) NOT NULL DEFAULT 0,
  gratis_desde  DECIMAL(10,2) NULL,
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  orden         INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pedidos (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  folio          VARCHAR(20) NULL UNIQUE,
  usuario_id     INT NULL,
  nombre         VARCHAR(120) NOT NULL,
  correo         VARCHAR(190) NOT NULL,
  telefono       VARCHAR(20) NOT NULL,
  direccion      VARCHAR(255) NOT NULL,
  cp             VARCHAR(5) NOT NULL,
  ciudad         VARCHAR(80) NOT NULL,
  estado_dir     VARCHAR(60) NOT NULL,
  envio_clave    VARCHAR(30) NOT NULL,
  envio_nombre   VARCHAR(80) NOT NULL,
  envio_costo    DECIMAL(10,2) NOT NULL DEFAULT 0,
  metodo_pago    ENUM('mercadopago','paypal','tarjeta','transferencia','contra_entrega') NOT NULL,
  pago_proveedor VARCHAR(20) NULL,                   -- mercadopago | paypal | stripe | simulado-*
  pago_referencia VARCHAR(100) NULL,                 -- id del pago en la pasarela
  pagado_en      DATETIME NULL,
  subtotal       DECIMAL(10,2) NOT NULL,
  descuento      DECIMAL(10,2) NOT NULL DEFAULT 0,
  cupon_codigo   VARCHAR(30) NULL,
  total          DECIMAL(10,2) NOT NULL,
  estado         ENUM('pendiente_pago','pagado','preparando','enviado','entregado','cancelado') NOT NULL DEFAULT 'pendiente_pago',
  guia           VARCHAR(80) NULL,                   -- número de guía de paquetería
  paqueteria     VARCHAR(30) NULL,                   -- clave de PAQUETERIAS (bootstrap.php)
  notas          VARCHAR(500) NOT NULL DEFAULT '',
  creado         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX (correo), INDEX (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pedido_detalle (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id        INT NOT NULL,
  producto_id      INT NULL,
  presentacion_id  INT NULL,
  nombre           VARCHAR(120) NOT NULL,
  presentacion     VARCHAR(30) NOT NULL,
  cantidad         INT NOT NULL,
  precio_unit      DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL,
  FOREIGN KEY (presentacion_id) REFERENCES presentaciones(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada intento de pago en línea (auditoría). Nunca se guardan datos de tarjeta: solo ids de la pasarela.
CREATE TABLE pagos (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id   INT NOT NULL,
  proveedor   VARCHAR(20) NOT NULL,
  referencia  VARCHAR(100) NULL,                     -- preferencia / orden / sesión / pago en la pasarela
  estado      VARCHAR(30) NOT NULL DEFAULT 'creado', -- creado | aprobado | pendiente | rechazado | cancelado | error
  monto       DECIMAL(10,2) NULL,
  moneda      CHAR(3) NOT NULL DEFAULT 'MXN',
  detalle     VARCHAR(255) NOT NULL DEFAULT '',
  creado      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  INDEX (referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pedido_historial (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id  INT NOT NULL,
  estado     VARCHAR(30) NOT NULL,
  nota       VARCHAR(255) NOT NULL DEFAULT '',
  creado     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE resenas (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  producto_id   INT NOT NULL,
  usuario_id    INT NULL,
  nombre        VARCHAR(120) NOT NULL,
  calificacion  TINYINT NOT NULL,
  comentario    TEXT NOT NULL,
  aprobada      TINYINT(1) NOT NULL DEFAULT 1,
  creado        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  UNIQUE KEY una_por_usuario (producto_id, usuario_id),
  CHECK (calificacion BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Contenido y marketing
CREATE TABLE blog_posts (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  slug              VARCHAR(140) NOT NULL UNIQUE,
  titulo            VARCHAR(160) NOT NULL,
  extracto          VARCHAR(300) NOT NULL,
  contenido         MEDIUMTEXT NOT NULL,             -- HTML limitado (h2, h3, p, ul, ol, li, strong, em, a)
  categoria         VARCHAR(60) NOT NULL,
  autor             VARCHAR(80) NOT NULL DEFAULT 'Equipo Café Huasteca',
  imagen            VARCHAR(160) NOT NULL DEFAULT '',
  imagen_alt        VARCHAR(160) NOT NULL DEFAULT '',
  meta_title        VARCHAR(70) NULL,
  meta_description  VARCHAR(160) NULL,
  productos_rel     VARCHAR(100) NOT NULL DEFAULT '', -- ids separados por coma
  publicado         TINYINT(1) NOT NULL DEFAULT 1,
  fecha             DATE NOT NULL,
  actualizado       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE suscriptores (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  correo        VARCHAR(190) NOT NULL UNIQUE,
  estado        ENUM('activo','baja') NOT NULL DEFAULT 'activo',
  origen        VARCHAR(60) NOT NULL DEFAULT 'sitio',
  sincronizado  TINYINT(1) NOT NULL DEFAULT 0,       -- 1 = enviado a la plataforma de email marketing
  creado        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE opiniones_sitio (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  calificacion  TINYINT NOT NULL,
  texto         TEXT NOT NULL,
  pagina        VARCHAR(120) NOT NULL DEFAULT '/',
  creado        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- ITIL: mesa de ayuda
CREATE TABLE tickets (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  folio         VARCHAR(20) NULL UNIQUE,
  usuario_id    INT NULL,
  nombre        VARCHAR(120) NOT NULL,
  correo        VARCHAR(190) NOT NULL,
  tipo          ENUM('incidente','solicitud') NOT NULL,
  categoria     ENUM('pedidos','pagos','productos','acceso','devoluciones','general','tecnico') NOT NULL,
  prioridad     ENUM('baja','media','alta','critica') NOT NULL DEFAULT 'media',
  estado        ENUM('abierto','en_proceso','pendiente','resuelto','cerrado') NOT NULL DEFAULT 'abierto',
  asunto        VARCHAR(160) NOT NULL,
  descripcion   TEXT NOT NULL,
  pedido_folio  VARCHAR(20) NULL,
  asignado_a    VARCHAR(120) NULL,
  diagnostico   TEXT NULL,
  solucion      TEXT NULL,
  codigo_hash   CHAR(64) NOT NULL,                  -- SHA-256 del código de acceso que recibe el cliente
  creado        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  resuelto_en   DATETIME NULL,
  cerrado_en    DATETIME NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX (estado), INDEX (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ticket_mensajes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id  INT NOT NULL,
  autor      ENUM('cliente','agente') NOT NULL,
  nombre     VARCHAR(120) NOT NULL,
  mensaje    TEXT NOT NULL,
  creado     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ticket_historial (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id  INT NOT NULL,
  etapa      VARCHAR(30) NOT NULL,                   -- registro, clasificacion, priorizacion, asignacion, diagnostico, resolucion, cierre
  detalle    VARCHAR(255) NOT NULL,
  por        VARCHAR(120) NOT NULL,
  creado     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Mejora continua y monitoreo
CREATE TABLE mejoras (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  problema     VARCHAR(255) NOT NULL,
  fuente       VARCHAR(60) NOT NULL,                 -- Analytics, Search Console, tickets, opiniones, monitoreo…
  propuesta    VARCHAR(255) NOT NULL,
  responsable  VARCHAR(120) NOT NULL,
  fecha        DATE NOT NULL,
  accion       VARCHAR(255) NOT NULL DEFAULT '',
  resultado    VARCHAR(255) NOT NULL DEFAULT '',
  fase         ENUM('planificar','hacer','verificar','actuar') NOT NULL DEFAULT 'planificar',
  creado       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metricas_rum (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  ruta        VARCHAR(160) NOT NULL,
  ttfb_ms     INT NOT NULL,
  carga_ms    INT NOT NULL,
  dispositivo ENUM('movil','escritorio') NOT NULL,
  creado      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (creado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATOS INICIALES (demostrativos)
-- =====================================================================
INSERT INTO productos (id, slug, nombre, descripcion, descripcion_larga, notas, tueste, categoria, imagen, galeria, destacado, orden) VALUES
(1,'pluma-hidalgo-tostado','Pluma Hidalgo tostado','Dulce, con notas de panela y nuez. Tueste medio para todos los días.',
 'Un café de tueste medio pensado para la taza diaria: dulzor de panela, notas de nuez y cuerpo equilibrado. Funciona igual de bien en cafetera de filtro que en prensa francesa o en moka.',
 'Panela, nuez','Medio','Café en grano o molido','images/pluma-hidalgo-tostado.webp','["images/pluma-hidalgo-tostado.webp","images/pluma-hidalgo-tostado-detalle.webp"]',1,1),
(2,'mezcla-huasteca','Mezcla Huasteca','Cuerpo redondo con chocolate y un final suave. La mezcla de la casa.',
 'La mezcla de la casa: cuerpo redondo, notas de chocolate y un final suave que no amarga. Es la opción más versátil del catálogo y combina bien con leche.',
 'Chocolate, final suave','Medio','Café en grano o molido','images/mezcla-huasteca.webp','["images/mezcla-huasteca.webp","images/mezcla-huasteca-detalle.webp"]',1,2),
(3,'cafe-claro-lavado','Claro lavado','Acidez suave y notas frutales. Ideal para cafetera de filtro.',
 'Tueste claro que conserva la acidez brillante y las notas frutales del grano. Recomendado para métodos de filtro como V60, Chemex o cafetera eléctrica de goteo.',
 'Frutal, acidez suave','Claro','Café en grano o molido','images/cafe-claro-lavado.webp','["images/cafe-claro-lavado.webp","images/cafe-claro-lavado-detalle.webp"]',0,3),
(4,'cafe-oscuro-de-montana','Tueste oscuro de montaña','Intenso y de sabor tostado. Va muy bien con leche o en espresso.',
 'Para quien busca una taza intensa: sabor tostado, cuerpo pleno y baja acidez. Ideal para espresso, moka y bebidas con leche.',
 'Tostado, intenso','Oscuro','Café en grano o molido','images/cafe-oscuro-de-montana.webp','["images/cafe-oscuro-de-montana.webp","images/cafe-oscuro-de-montana-detalle.webp"]',0,4),
(5,'cafe-de-temporada','Café de temporada','Lote de temporada en presentación limitada. Pregunta por el perfil de la cosecha actual.',
 'Una presentación especial que cambia según la temporada. El perfil de sabor depende del lote disponible; consulta la descripción vigente o escríbenos antes de comprar.',
 'Perfil según el lote','Variado','Café en grano o molido','images/cafe-de-temporada.webp','["images/cafe-de-temporada.webp","images/cafe-de-temporada-detalle.webp"]',1,5),
(6,'paquete-degustacion','Paquete degustación','Selección de cafés de la casa para probar diferentes tuestes. 750 g en total.',
 'Tres bolsas de 250 g con una selección de cafés de la casa para comparar tuestes y encontrar tu favorito. Un buen regalo para quien empieza a explorar el café.',
 'Selección de cafés','Variado','Paquetes y regalos','images/paquete-degustacion.webp','["images/paquete-degustacion.webp","images/paquete-degustacion-detalle.webp"]',1,6),
(7,'cafe-de-olla-huasteco','Café de olla','Molido grueso para preparar con piloncillo y canela en jarro de barro.',
 'Molido grueso pensado para la preparación tradicional en olla o jarro de barro con piloncillo y canela.',
 'Para piloncillo y canela','Oscuro','Café en grano o molido','images/cafe-de-olla-huasteco.webp','["images/cafe-de-olla-huasteco.webp","images/cafe-de-olla-huasteco-detalle.webp"]',0,7),
(8,'cafe-descafeinado-natural','Descafeinado natural','Sabor limpio y amable para tomar en la noche.',
 'Una taza de sabor limpio y amable para disfrutar en la tarde o en la noche.',
 'Limpio, amable','Claro','Café en grano o molido','images/cafe-descafeinado-natural.webp','["images/cafe-descafeinado-natural.webp","images/cafe-descafeinado-natural-detalle.webp"]',0,8);

INSERT INTO presentaciones (producto_id, etiqueta, gramos, precio, stock, orden) VALUES
(1,'250 g',250,150,25,1),(1,'500 g',500,278,15,2),(1,'1 kg',1000,525,8,3),
(2,'250 g',250,140,30,1),(2,'500 g',500,259,15,2),(2,'1 kg',1000,490,10,3),
(3,'250 g',250,155,20,1),(3,'500 g',500,287,10,2),(3,'1 kg',1000,543,5,3),
(4,'250 g',250,140,20,1),(4,'500 g',500,259,12,2),(4,'1 kg',1000,490,6,3),
(5,'250 g',250,165,12,1),
(6,'750 g (3 × 250 g)',750,390,10,1),
(7,'250 g',250,120,18,1),(7,'500 g',500,222,10,2),(7,'1 kg',1000,420,0,3),
(8,'250 g',250,165,10,1),(8,'500 g',500,305,0,2),(8,'1 kg',1000,578,0,3);

-- Administrador inicial: admin@cafehuasteca.mx / Huasteca#2026  (CÁMBIALA al publicar)
INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES
('Administrador','admin@cafehuasteca.mx','$2y$10$4q.kQzGrt1/UIbKg4glwHeqWEM5XAkHswxlWy9u0jF3///3OjGRAC','admin');

INSERT INTO cupones (codigo, descripcion, tipo, valor, minimo, usos_max, vigente_hasta) VALUES
('BIENVENIDA10','Demostrativo: 10% en tu primera compra','porcentaje',10,0,NULL,NULL),
('DEGUSTA50','Demostrativo: $50 de descuento en compras desde $500','monto',50,500,100,NULL);

INSERT INTO metodos_envio (clave, nombre, descripcion, costo, gratis_desde, orden) VALUES
('estandar','Envío estándar nacional','3 a 6 días hábiles (valor demostrativo)',120,900,1),
('express','Envío express','1 a 3 días hábiles (valor demostrativo)',220,NULL,2),
('recoger','Recoger en Huejutla','Sin costo. Te avisamos cuando esté listo',0,NULL,3);

INSERT INTO blog_posts (slug, titulo, extracto, contenido, categoria, imagen, imagen_alt, meta_title, meta_description, productos_rel, fecha) VALUES
('como-preparar-un-buen-cafe-en-casa','Cómo preparar un buen café en casa',
 'Proporción, molienda, temperatura del agua y frescura: los cuatro ajustes que más cambian tu taza.',
 '<p>Preparar un buen café en casa no requiere equipo caro. Depende sobre todo de cuatro variables que puedes controlar con una cuchara, un termómetro o simplemente con práctica.</p>
<h2>1. La proporción café-agua</h2><p>Un punto de partida muy usado es <strong>1 gramo de café por cada 15 a 17 gramos de agua</strong>. Para una taza de 250 ml son entre 15 y 17 g de café, unas dos cucharadas soperas copeteadas. Si la taza sabe aguada, sube la cantidad de café; si sabe muy fuerte, bájala.</p>
<h2>2. La molienda</h2><p>Cada método necesita un grosor distinto: grueso para prensa francesa y café de olla, medio para cafetera de filtro, fino para moka y muy fino para espresso. Moler justo antes de preparar conserva mejor los aromas.</p>
<h2>3. La temperatura del agua</h2><p>El agua recién hervida quema el café y resalta el amargor. Lo recomendable es usarla entre <strong>90 y 96 °C</strong>: deja reposar el agua unos 30 segundos después de que hierva.</p>
<h2>4. Agua y frescura</h2><p>El café es casi todo agua, así que usa agua filtrada o de garrafón. Y consume tu café en las semanas siguientes a abrir la bolsa.</p>
<h3>Lista rápida</h3><ul><li>Pesa o mide siempre igual.</li><li>Calienta la taza antes de servir.</li><li>Ajusta una sola variable a la vez.</li></ul>',
 'Preparación','images/ilustraciones/metodo-filtro.svg','Ilustración de una cafetera de filtro preparando café artesanal',
 'Cómo preparar un buen café en casa | Café Huasteca','Guía práctica para preparar buen café en casa: proporción, molienda, temperatura del agua y frescura del café artesanal.','1,2','2026-10-06'),
('diferencias-entre-tueste-claro-medio-y-oscuro','Diferencias entre tueste claro, medio y oscuro',
 'El nivel de tueste cambia la acidez, el cuerpo y el dulzor del café. Te explicamos cómo elegir el tuyo.',
 '<p>El tueste es el proceso que transforma el grano verde en el café aromático que conocemos. El tiempo y la temperatura de tueste definen buena parte del sabor final.</p>
<h2>Tueste claro</h2><p>Conserva más la acidez y las notas frutales o florales del grano. El cuerpo es ligero. Se luce en métodos de filtro como V60, Chemex o cafetera de goteo.</p>
<h2>Tueste medio</h2><p>Equilibra acidez, dulzor y cuerpo. Aparecen notas de caramelo, panela, nuez o chocolate. Es el más versátil: funciona en filtro, prensa francesa y moka.</p>
<h2>Tueste oscuro</h2><p>Predominan los sabores tostados y amargos agradables, con cuerpo pleno y baja acidez. Es una buena elección para espresso y bebidas con leche.</p>
<h3>¿Cuál tiene más cafeína?</h3><p>La diferencia de cafeína entre tuestes es pequeña. Influye más la cantidad de café que uses y el método de preparación que el color del grano.</p>',
 'Conocimiento del café','images/ilustraciones/etapa-tostado.svg','Ilustración de granos de café en tueste claro, medio y oscuro',
 'Tueste claro, medio y oscuro: diferencias | Café Huasteca','Conoce las diferencias entre café de tueste claro, medio y oscuro: acidez, cuerpo, sabor y el mejor método para cada uno.','3,1,4','2026-10-13'),
('el-proceso-del-tostado-artesanal','El proceso del tostado artesanal',
 'Del grano verde a la bolsa: secado, caramelización, primer crack y reposo.',
 '<p>Tostar en lotes pequeños permite vigilar cada etapa y ajustar el perfil de cada café. Estas son las fases principales del tostado.</p>
<h2>1. Secado</h2><p>El grano verde contiene humedad. En los primeros minutos el calor la evapora y el grano pasa de verde a amarillo, con olor parecido al pan o al heno.</p>
<h2>2. Reacciones de Maillard y caramelización</h2><p>Los azúcares y aminoácidos reaccionan y aparecen los colores cafés y muchos de los aromas. Aquí empieza a definirse el dulzor.</p>
<h2>3. Primer crack</h2><p>El vapor acumulado rompe la estructura del grano y se escucha un chasquido, parecido a las palomitas. A partir de este punto el tostador decide cuánto desarrollar el tueste: poco para un tueste claro, más para medio u oscuro.</p>
<h2>4. Enfriado y reposo</h2><p>El grano se enfría rápido para detener el tueste. Después conviene dejarlo reposar unos días, porque libera dióxido de carbono; por eso las bolsas de café suelen tener válvula.</p>',
 'Tostado','images/ilustraciones/etapa-tostado.svg','Ilustración del tostado artesanal de café en lotes pequeños',
 'El proceso del tostado artesanal de café | Café Huasteca','Así se tuesta el café artesanal: secado, Maillard, primer crack, enfriado y reposo. Conoce cada etapa del tostado en lotes pequeños.','2,4','2026-10-20'),
('como-conservar-correctamente-el-cafe','Cómo conservar correctamente el café',
 'Aire, luz, calor y humedad son los enemigos del café. Así lo mantienes fresco por más tiempo.',
 '<p>Una vez tostado, el café empieza a perder aromas poco a poco. Guardarlo bien hace una gran diferencia en la taza.</p>
<h2>Los cuatro enemigos</h2><ul><li><strong>Aire:</strong> oxida los aceites del café. Cierra bien la bolsa o usa un frasco hermético.</li><li><strong>Luz:</strong> guárdalo en un recipiente opaco.</li><li><strong>Calor:</strong> lejos de la estufa y de ventanas soleadas.</li><li><strong>Humedad:</strong> nunca uses cucharas mojadas.</li></ul>
<h2>¿Refrigerador? Mejor no</h2><p>Sacar y meter el café del refrigerador provoca condensación y el café absorbe olores de otros alimentos. Una alacena fresca y seca es suficiente.</p>
<h2>Grano entero o molido</h2><p>El grano entero conserva su frescura por más tiempo que el café molido. Si puedes, muélelo justo antes de preparar. Una vez abierta la bolsa, lo ideal es consumir el café en las siguientes semanas.</p>',
 'Consejos','images/ilustraciones/etapa-seleccion.svg','Ilustración de granos de café guardados en un frasco hermético',
 'Cómo conservar el café fresco en casa | Café Huasteca','Consejos para conservar correctamente el café: protege tu café artesanal del aire, la luz, el calor y la humedad.','2,6','2026-10-27'),
('metodos-de-preparacion-de-cafe','Métodos de preparación de café',
 'Filtro, prensa francesa, moka, espresso y café de olla: molienda, tiempo y resultado de cada uno.',
 '<p>El mismo café puede saber muy distinto según el método de preparación. Esta tabla rápida te ayuda a elegir.</p>
<h2>Cafetera de filtro</h2><p>Molienda media. Taza limpia y aromática. Tiempo aproximado: 3 a 5 minutos.</p>
<h2>Prensa francesa</h2><p>Molienda gruesa. Infusión de unos 4 minutos y después se presiona el émbolo. Taza con más cuerpo.</p>
<h2>Moka o cafetera italiana</h2><p>Molienda fina, sin compactar. Café concentrado e intenso en unos 5 minutos.</p>
<h2>Espresso</h2><p>Molienda muy fina y máquina con presión. Extracción de 25 a 30 segundos. Base de capuchinos y lattes.</p>
<h2>Café de olla</h2><p>Molienda gruesa. Se hierve el agua con piloncillo y canela, se agrega el café, se apaga el fuego y se deja reposar unos minutos antes de colar.</p>',
 'Preparación','images/ilustraciones/metodo-prensa.svg','Ilustración de una prensa francesa con café recién preparado',
 'Métodos de preparación de café en casa | Café Huasteca','Compara los métodos de preparación de café: filtro, prensa francesa, moka, espresso y café de olla. Molienda y tiempos.','3,4,7','2026-11-02'),
('la-cultura-del-cafe-en-la-huasteca','La cultura del café en la Huasteca',
 'El café como pretexto para reunirse: jarritos de barro, piloncillo, canela y sobremesa.',
 '<p>En la Huasteca hidalguense el café acompaña la vida cotidiana: el desayuno, la visita de la familia, la tarde de lluvia y la sobremesa larga.</p>
<h2>El jarrito de barro</h2><p>El barro conserva el calor y le da un carácter especial a la bebida. Por eso el café de olla, con piloncillo y canela, sigue preparándose en muchas casas como se hacía antes.</p>
<h2>Compartir la taza</h2><p>Ofrecer café es una forma de recibir a quien llega. Más que una bebida, es un pretexto para platicar.</p>
<h2>Nuestro compromiso</h2><p>En Café Huasteca queremos compartir ese sabor con quienes están lejos de la región y con quienes lo descubren por primera vez, tostando en lotes pequeños y cuidando cada bolsa.</p>',
 'Cultura','images/ilustraciones/metodo-jarrito.svg','Ilustración de un jarrito de barro con café de olla huasteco',
 'La cultura del café en la Huasteca hidalguense | Café Huasteca','El café en la Huasteca hidalguense: jarrito de barro, café de olla con piloncillo y canela, y la tradición de compartir la taza.','7,2','2026-11-09');

INSERT INTO mejoras (problema, fuente, propuesta, responsable, fecha, accion, resultado, fase) VALUES
('El catálogo, las cuentas y los pedidos solo se guardaban en el navegador de cada visitante','Revisión técnica',
 'Migrar los datos a MySQL con una API en PHP','Equipo de desarrollo','2026-11-09',
 'Se creó la base cafe_huasteca y la API (productos, cuentas, pedidos, tickets)','Datos centralizados; pendiente medir conversiones con GA4','verificar'),
('Los pedidos por WhatsApp no dejaban folio ni historial para dar seguimiento','Revisión de proceso de venta',
 'Checkout con folio, historial de estados y seguimiento del pedido','Equipo de desarrollo','2026-11-09',
 'Checkout y página de seguimiento implementados','Pendiente: medir tasa de pedidos completados','hacer'),
('No había un canal formal para reportar problemas de compra','Gestión de servicios (ITIL)',
 'Mesa de ayuda con tickets, prioridad, estados e historial','Atención al cliente','2026-11-09',
 'Mesa de ayuda publicada en /mesa-de-ayuda/','Pendiente: medir tiempo promedio de resolución','hacer'),
('El código CSRF 419 se convertía en error 500 en Apache','Pruebas de integración',
 'Responder 403 cuando el token CSRF no es válido','Equipo de desarrollo','2026-11-09',
 'Corregido en includes/bootstrap.php','Pruebas de integración correctas','actuar'),
('Al registrarse con un correo se vinculaban todos los pedidos de invitado con ese correo (el correo no se verifica)','Auditoría de seguridad',
 'Vincular solo los pedidos y tickets creados en la misma sesión; limitar intentos por IP en seguimiento y tickets','Equipo de desarrollo','2026-11-09',
 'Corregido en api/auth.php, seguimiento.php y api/tickets.php','Pruebas de privacidad 65/65 correctas','actuar');
