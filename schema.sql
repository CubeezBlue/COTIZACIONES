-- Referencia: api.php crea estas tablas solo la primera vez que se abre la app.
-- Solo hace falta importarlo a mano si preferís crearlas desde phpMyAdmin.
CREATE TABLE IF NOT EXISTS cotizaciones (
  numero VARCHAR(100) NOT NULL PRIMARY KEY,
  data LONGTEXT NOT NULL,
  actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ajustes (
  k VARCHAR(50) NOT NULL PRIMARY KEY,
  v TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_intentos (
  ip VARCHAR(45) NOT NULL PRIMARY KEY,
  n INT NOT NULL,
  desde INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
