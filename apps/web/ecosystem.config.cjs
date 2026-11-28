const fs = require("node:fs");
const path = require("node:path");

const localNextBin = path.resolve(__dirname, "node_modules/next/dist/bin/next");
const workspaceNextBin = path.resolve(__dirname, "../../node_modules/next/dist/bin/next");
const nextScript = fs.existsSync(localNextBin) ? localNextBin : workspaceNextBin;

module.exports = {
  apps: [
    {
      name: "mcs-network-frontend",
      script: nextScript,
      args: "start -p 3000",
      cwd: __dirname,
      instances: "max",
      exec_mode: "cluster",
      autorestart: true,
      watch: false,
      max_memory_restart: "1G",
      kill_timeout: 5000,
      listen_timeout: 8000,
      exp_backoff_restart_delay: 100,
      log_date_format: "YYYY-MM-DD HH:mm:ss Z",
      out_file: "./logs/pm2-out.log",
      error_file: "./logs/pm2-error.log",
      merge_logs: true,
      env: {
        NODE_ENV: "production",
        PORT: 3000,
      },
      env_production: {
        NODE_ENV: "production",
        PORT: 3000,
      },
    },
  ],
};
