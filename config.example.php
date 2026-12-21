<?php
/*
 * Copiá este archivo como cotizaciones-config.php y dejalo FUERA de public_html,
 * en la carpeta del dominio (domains/np-websolutions.com/). Así ningún despliegue de Git lo borra.
 * NO se sube a GitHub. Una entrada por subdominio; todos apuntan a la misma carpeta de la app.
 *
 * - db_*:          datos de la base MySQL que creás en hPanel > Bases de datos.
 * - clave_inicial: la clave del primer ingreso. Después se cambia desde Configuración
 *                  y queda guardada encriptada en la base (8 caracteres o más).
 * - archivos:      carpeta donde se guardan los PDF y fotos. Dejala FUERA de public_html.
 *                  Con el config en domains/np-websolutions.com/, __DIR__ . '/datos-cotizaciones/...' queda afuera.
 */
return [
    'empresas' => [
        'gea-coti.np-websolutions.com' => [
            'nombre'        => 'Nombre de la empresa',
            'db_host'       => 'localhost',
            'db_name'       => 'u000000000_gea',
            'db_user'       => 'u000000000_gea',
            'db_pass'       => 'CAMBIAR',
            'clave_inicial' => 'CAMBIAR-por-una-clave-larga',
            'archivos'      => __DIR__ . '/datos-cotizaciones/gea',
        ],
        // Versión de prueba para mostrar a clientes: muestra la clave en pantalla,
        // se carga sola con datos de ejemplo y tiene un botón para restablecerla.
        'demo-coti.np-websolutions.com' => [
            'nombre'        => 'Metalúrgica Demo',
            'db_host'       => 'localhost',
            'db_name'       => 'u000000000_demo',
            'db_user'       => 'u000000000_demo',
            'db_pass'       => 'CAMBIAR',
            'clave_inicial' => 'demo2027',
            'archivos'      => __DIR__ . '/datos-cotizaciones/demo',
            'demo'          => true,
        ],
        // 'otro-coti.np-websolutions.com' => [ ... ],
    ],
];
