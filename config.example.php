<?php
/*
 * Copiá este archivo como config.php en el servidor (config.php NO se sube a GitHub).
 * Una entrada por subdominio. Todos los subdominios apuntan a la misma carpeta de la app.
 *
 * - db_*:          datos de la base MySQL que creás en hPanel > Bases de datos.
 * - clave_inicial: la clave del primer ingreso. Después se cambia desde Configuración
 *                  y queda guardada encriptada en la base (8 caracteres o más).
 * - archivos:      carpeta donde se guardan los PDF y fotos. Dejala FUERA de public_html.
 *                  Con la app en public_html/cotizaciones, __DIR__ . '/../../...' queda afuera.
 */
return [
    'empresas' => [
        'cliente1.np-websolutions.com' => [
            'nombre'        => 'Nombre de la empresa',
            'db_host'       => 'localhost',
            'db_name'       => 'u000000000_cliente1',
            'db_user'       => 'u000000000_cliente1',
            'db_pass'       => 'CAMBIAR',
            'clave_inicial' => 'CAMBIAR-por-una-clave-larga',
            'archivos'      => __DIR__ . '/../../datos-cotizaciones/cliente1',
        ],
        // 'cliente2.np-websolutions.com' => [ ... ],
    ],
];
