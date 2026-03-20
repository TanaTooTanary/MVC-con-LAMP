<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Acortador de URLs - LAMP</title>
  <link rel="stylesheet" href="./css/styles.css">
</head>
<body>
  <div class="background-orb orb-a"></div>
  <div class="background-orb orb-b"></div>

  <main class="page">
    <section class="hero">
      <h1>Acortador y Monitoreo de URLs</h1>
      <p>Cree enlaces cortos, rastree accesos por país y visualice actividad diaria sin recargar la página.</p>
    </section>

    <section class="panel create-panel">
      <form id="create-form" autocomplete="off">
        <label for="originalUrl">URL a acortar</label>
        <div class="input-row">
          <input id="originalUrl" name="originalUrl" type="url" placeholder="https://ejemplo.com" required>
          <button type="submit">Acortar</button>
        </div>
      </form>
      <p id="feedback" class="feedback" aria-live="polite"></p>
    </section>

    <section class="workspace" id="workspace">
      <div class="panel list-panel">
        <div class="panel-title-row">
          <h2>URLs generadas</h2>
          <button id="refresh-btn" class="small-btn" type="button">Actualizar</button>
        </div>
        <div id="url-list" class="url-list"></div>
      </div>

      <aside class="panel detail-panel" id="detail-panel">
        <h2>Detalle</h2>
        <div id="detail-empty" class="empty-state">Seleccione una URL para ver estadísticas.</div>
        <div id="detail-content" class="detail-content hidden">
          <p><strong>URL original:</strong> <span id="d-original"></span></p>
          <p><strong>URL corta:</strong> <a id="d-short" href="#" target="_blank" rel="noopener noreferrer"></a></p>
          <p><strong>Creada:</strong> <span id="d-created"></span></p>
          <p><strong>Total accesos:</strong> <span id="d-total"></span></p>

          <h3>Accesos por país</h3>
          <ul id="country-list" class="country-list"></ul>

          <h3>Accesos por día</h3>
          <div id="chart" class="chart"></div>
        </div>
      </aside>
    </section>
  </main>

  <script src="./js/app.js"></script>
</body>
</html>
