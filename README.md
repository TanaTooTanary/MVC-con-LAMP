# URL Shortener LAMP (sin frameworks)

Implementacion del sistema de acortado y monitoreo de URLs usando:
- Apache (configuracion por defecto)
- PHP puro
- MySQL
- HTML + CSS + JavaScript + AJAX

## 1. Crear base de datos

Ejecute el script SQL:

```bash
mysql -u root -p < /home/opc/proyecto-lamp/database/schema.sql
```

Si desea otro usuario/password o nombre de base de datos, use variables de entorno:
- DB_HOST
- DB_PORT
- DB_NAME
- DB_USER
- DB_PASS

## 2. Colocar proyecto en Apache

Con Apache por defecto en Linux:
1. Copie la carpeta proyecto-lamp dentro de /var/www/html
2. Verifique permisos de lectura para Apache

La interfaz quedara en:
- http://TU_HOST/proyecto-lamp/public/index.php

## 3. Configuracion opcional de URL base

Para forzar la URL base de los links cortos, defina:
- BASE_URL

Ejemplo:
- BASE_URL=http://TU_HOST/proyecto-lamp/public

Si no se define, se detecta automaticamente.

## 4. Endpoints

- GET /proyecto-lamp/api/urls.php
  - Lista todas las URLs con accesos
- POST /proyecto-lamp/api/urls.php
  - Body JSON: {"originalUrl":"https://ejemplo.com"}
  - Crea URL corta
- GET /proyecto-lamp/public/r.php?c=CODIGO
  - Registra acceso (ip + pais + fecha)
  - Redirige a la URL original

Todas las respuestas del API usan JSON.

## 5. Funcionalidad incluida

- Crear URL corta
- Listar URLs creadas
- Ver detalle de una URL
- Contar total de clics y accesos
- Registrar historial de accesos con:
  - IP
  - Pais (si se puede resolver)
  - Fecha/hora
- Mostrar accesos por pais
- Mostrar tendencia de accesos por dia
- Experiencia SPA sin recarga completa

## 6. Archivos principales

- api/config.php
- api/db.php
- api/helpers.php
- api/urls.php
- public/r.php
- public/index.php
- public/js/app.js
- public/css/styles.css
- database/schema.sql
