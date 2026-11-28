<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MCS Network REST API — Swagger Documentation</title>
  <link rel="icon" type="image/png" href="/favicon.ico" />
  <!-- Google Font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <!-- Swagger UI CSS -->
  <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.18.2/swagger-ui.css" />
  <style>
    :root {
      --primary: #0d9488;
      --primary-hover: #0f766e;
      --navy: #0f172a;
      --bg-header: #1e293b;
    }
    body {
      margin: 0;
      padding: 0;
      background-color: #f8fafc;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      color: #0f172a;
    }
    .topbar {
      display: none !important;
    }
    .custom-header {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      color: #ffffff;
      padding: 18px 32px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 3px solid var(--primary);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    .custom-header .brand {
      display: flex;
      align-items: center;
      gap: 14px;
    }
    .custom-header .logo-badge {
      background: var(--primary);
      color: #fff;
      font-weight: 800;
      font-size: 16px;
      padding: 8px 12px;
      border-radius: 8px;
      letter-spacing: 0.5px;
    }
    .custom-header h1 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
      letter-spacing: -0.3px;
    }
    .custom-header .subtitle {
      margin: 2px 0 0 0;
      font-size: 12px;
      color: #94a3b8;
    }
    .custom-header .badges {
      display: flex;
      gap: 10px;
      align-items: center;
    }
    .badge-chip {
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.15);
      color: #e2e8f0;
      font-size: 12px;
      padding: 5px 12px;
      border-radius: 9999px;
      font-family: 'JetBrains Mono', monospace;
    }
    .badge-chip.accent {
      background: rgba(13, 148, 136, 0.2);
      border-color: #0d9488;
      color: #5eead4;
      font-weight: 600;
    }
    .header-link {
      color: #38bdf8;
      text-decoration: none;
      font-size: 13px;
      font-weight: 600;
      margin-left: 12px;
      transition: color 0.2s;
    }
    .header-link:hover {
      color: #7dd3fc;
      text-decoration: underline;
    }
    #swagger-ui {
      max-width: 1400px;
      margin: 0 auto;
      padding: 24px 20px 60px;
    }
    .swagger-ui .info {
      margin: 24px 0 32px;
    }
    .swagger-ui .info .title {
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-weight: 700;
      color: #0f172a;
    }
    .swagger-ui .btn.authorize {
      background: var(--primary) !important;
      border-color: var(--primary) !important;
      color: #fff !important;
      border-radius: 8px;
      font-weight: 600;
      padding: 8px 18px;
      transition: background 0.2s;
    }
    .swagger-ui .btn.authorize:hover {
      background: var(--primary-hover) !important;
    }
    .swagger-ui .btn.authorize svg {
      fill: #fff !important;
    }
    .swagger-ui .opblock {
      border-radius: 8px !important;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
      margin-bottom: 12px;
    }
    .swagger-ui .opblock .opblock-summary {
      padding: 10px 16px;
    }
    .swagger-ui .opblock-tag {
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 18px;
      font-weight: 700;
      border-bottom: 2px solid #e2e8f0;
      padding: 16px 0 8px;
      margin: 28px 0 12px;
    }
    .swagger-ui select, .swagger-ui input[type="text"] {
      border-radius: 6px !important;
    }
  </style>
</head>
<body>
  <div class="custom-header">
    <div class="brand">
      <div class="logo-badge">MCS</div>
      <div>
        <h1>MCS Network API Documentation</h1>
        <p class="subtitle">UK Mobile Caravan & Motorhome Servicing Marketplace — Interactive REST API Specification</p>
      </div>
    </div>
    <div class="badges">
      <span class="badge-chip accent">OpenAPI 3.0.3</span>
      <span class="badge-chip">Sanctum Bearer</span>
      <span class="badge-chip">v1.0.0</span>
      <a href="/admin" class="header-link" target="_blank">Admin Dashboard &rarr;</a>
    </div>
  </div>

  <div id="swagger-ui"></div>

  <!-- Swagger UI Scripts -->
  <script src="https://unpkg.com/swagger-ui-dist@5.18.2/swagger-ui-bundle.js"></script>
  <script src="https://unpkg.com/swagger-ui-dist@5.18.2/swagger-ui-standalone-preset.js"></script>
  <script>
    window.onload = function() {
      window.ui = SwaggerUIBundle({
        url: "{{ url('/docs/api-spec.json') }}",
        dom_id: '#swagger-ui',
        deepLinking: true,
        presets: [
          SwaggerUIBundle.presets.apis,
          SwaggerUIStandalonePreset
        ],
        plugins: [
          SwaggerUIBundle.plugins.DownloadUrl
        ],
        layout: "BaseLayout",
        displayRequestDuration: true,
        docExpansion: "list",
        filter: true,
        showExtensions: true,
        showCommonExtensions: true,
        persistAuthorization: true
      });
    };
  </script>
</body>
</html>
